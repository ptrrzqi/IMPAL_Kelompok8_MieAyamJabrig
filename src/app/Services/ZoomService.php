<?php

namespace App\Services;

use App\Exceptions\ZoomApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Zoom REST API v2 Client using Server-to-Server OAuth (private Zoom account).
 */
class ZoomService
{
    private const TOKEN_CACHE_KEY = 'zoom_s2s_access_token';

    public function isConfigured(): bool
    {
        return filled(config('services.zoom.account_id'))
            && filled(config('services.zoom.client_id'))
            && filled(config('services.zoom.client_secret'));
    }

    /**
     * Fetch (and cache for 55 minutes) a Zoom Server-to-Server OAuth access token.
     *
     * @throws ZoomApiException
     */
    public function getAccessToken(bool $forceRefresh = false): string
    {
        if (! $this->isConfigured()) {
            throw new ZoomApiException(__('lms.zoom.err_not_configured'), 503);
        }

        if ($forceRefresh) {
            Cache::forget(self::TOKEN_CACHE_KEY);
        }

        /** @var string|null $cached */
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.zoom.timeout', 15))
                ->withBasicAuth(
                    (string) config('services.zoom.client_id'),
                    (string) config('services.zoom.client_secret')
                )
                ->post((string) config('services.zoom.oauth_url', 'https://zoom.us/oauth/token'), [
                    'grant_type' => 'account_credentials',
                    'account_id' => (string) config('services.zoom.account_id'),
                ]);
        } catch (ConnectionException $e) {
            Log::error('Zoom OAuth connection failed', ['error' => $e->getMessage()]);
            throw new ZoomApiException(__('lms.zoom.err_connection'), 503);
        }

        if (! $response->successful()) {
            Log::warning('Zoom OAuth token request failed', [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);
            throw new ZoomApiException(__('lms.zoom.err_auth_failed'), $response->status());
        }

        $token = (string) $response->json('access_token', '');
        if ($token === '') {
            throw new ZoomApiException(__('lms.zoom.err_auth_failed'), 502);
        }

        $expiresIn = max(60, ((int) $response->json('expires_in', 3600)) - 300);
        Cache::put(self::TOKEN_CACHE_KEY, $token, now()->addSeconds($expiresIn));

        return $token;
    }

    /**
     * Create a scheduled Zoom meeting (type = 2) on the configured host account.
     *
     * @param  array{topic: string, agenda?: ?string, start_time: Carbon, duration: int, password?: ?string}  $params
     * @return array{zoom_meeting_id: string, join_url: string, start_url: ?string, passcode: ?string}
     *
     * @throws ZoomApiException
     */
    public function createMeeting(array $params): array
    {
        $hostUser = rawurlencode((string) config('services.zoom.host_user', 'me'));
        $payload = $this->buildMeetingPayload($params);

        $response = $this->request('post', "/users/{$hostUser}/meetings", $payload);

        if (! $response->successful()) {
            $this->throwApiError('createMeeting', $response);
        }

        $meetingId = (string) $response->json('id', '');
        $joinUrl = (string) $response->json('join_url', '');

        if ($meetingId === '' || $joinUrl === '') {
            throw new ZoomApiException(__('lms.zoom.err_invalid_response'), 502);
        }

        return [
            'zoom_meeting_id' => $meetingId,
            'join_url' => $joinUrl,
            'start_url' => $response->json('start_url') ? (string) $response->json('start_url') : null,
            'passcode' => $response->json('password') ? (string) $response->json('password') : null,
        ];
    }

    /**
     * Update an existing Zoom meeting.
     *
     * @param  array{topic: string, agenda?: ?string, start_time: Carbon, duration: int, password?: ?string}  $params
     *
     * @throws ZoomApiException
     */
    public function updateMeeting(string $zoomMeetingId, array $params): void
    {
        $payload = $this->buildMeetingPayload($params);
        $response = $this->request('patch', '/meetings/'.rawurlencode($zoomMeetingId), $payload);

        if (! $response->successful()) {
            $this->throwApiError('updateMeeting', $response);
        }
    }

    /**
     * Delete a Zoom meeting. A 404 is treated as already deleted.
     *
     * @throws ZoomApiException
     */
    public function deleteMeeting(string $zoomMeetingId): void
    {
        $response = $this->request('delete', '/meetings/'.rawurlencode($zoomMeetingId));

        if (! $response->successful() && $response->status() !== 404) {
            $this->throwApiError('deleteMeeting', $response);
        }
    }

    /**
     * Fetch a fresh host start_url directly from Zoom so host launch links never expire.
     *
     * @throws ZoomApiException
     */
    public function getFreshStartUrl(string $zoomMeetingId): string
    {
        $response = $this->request('get', '/meetings/'.rawurlencode($zoomMeetingId));

        if (! $response->successful()) {
            $this->throwApiError('getFreshStartUrl', $response);
        }

        $startUrl = (string) $response->json('start_url', '');
        if ($startUrl === '') {
            throw new ZoomApiException(__('lms.zoom.err_invalid_response'), 502);
        }

        return $startUrl;
    }

    /**
     * @param  array{topic: string, agenda?: ?string, start_time: Carbon, duration: int, password?: ?string}  $params
     * @return array<string, mixed>
     */
    private function buildMeetingPayload(array $params): array
    {
        $startLocal = $params['start_time']->copy()->setTimezone('Asia/Jakarta');

        $payload = [
            'topic' => $params['topic'],
            'type' => 2, // Scheduled meeting
            'start_time' => $startLocal->format('Y-m-d\TH:i:s'),
            'duration' => $params['duration'],
            'timezone' => 'Asia/Jakarta',
            'agenda' => $params['agenda'] ?? '',
            'settings' => [
                'host_video' => true,
                'participant_video' => false,
                'join_before_host' => true,
                'mute_upon_entry' => true,
                'waiting_room' => false,
            ],
        ];

        if (! empty($params['password'])) {
            $payload['password'] = $params['password'];
        }

        return $payload;
    }

    /**
     * Send an authenticated request to Zoom REST API v2, retrying once on HTTP 401.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ZoomApiException
     */
    private function request(string $method, string $path, array $data = []): Response
    {
        $baseUrl = rtrim((string) config('services.zoom.base_url', 'https://api.zoom.us/v2'), '/');
        $url = $baseUrl.$path;

        $response = $this->sendWithToken($method, $url, $data, $this->getAccessToken());

        if ($response->status() === 401) {
            $response = $this->sendWithToken($method, $url, $data, $this->getAccessToken(true));
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ZoomApiException
     */
    private function sendWithToken(string $method, string $url, array $data, string $token): Response
    {
        try {
            $pending = Http::acceptJson()
                ->timeout((int) config('services.zoom.timeout', 15))
                ->withToken($token);

            return match ($method) {
                'post' => $pending->post($url, $data),
                'patch' => $pending->patch($url, $data),
                'delete' => $pending->delete($url),
                default => $pending->get($url, $data),
            };
        } catch (ConnectionException $e) {
            Log::error('Zoom API connection failed', ['url' => $url, 'error' => $e->getMessage()]);
            throw new ZoomApiException(__('lms.zoom.err_connection'), 503);
        }
    }

    /** @throws ZoomApiException */
    private function throwApiError(string $operation, Response $response): never
    {
        $zoomMessage = (string) ($response->json('message') ?? '');
        Log::warning("Zoom API {$operation} failed", [
            'status' => $response->status(),
            'message' => $zoomMessage,
            'body' => $response->json() ?? $response->body(),
        ]);

        $message = $zoomMessage !== ''
            ? __('lms.zoom.err_api_detail', ['message' => $zoomMessage])
            : __('lms.zoom.err_api_generic');

        throw new ZoomApiException($message, $response->status());
    }
}
