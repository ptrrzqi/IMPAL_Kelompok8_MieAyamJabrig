<?php

namespace Tests\Feature;

use App\Models\IntegrasiEksternal;
use App\Models\Kalender;
use App\Models\MataKuliah;
use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * FR-06: Integrasi Eksternal (Zoom Meeting via Server-to-Server OAuth API).
 */
class ZoomMeetingTest extends TestCase
{
    use RefreshDatabase;

    private User $mhs;

    private User $dosen;

    private User $otherDosen;

    private MataKuliah $impal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            PreventRequestForgery::class,
            ValidateCsrfToken::class,
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->mhs = User::where('username', '103012400346')->firstOrFail();
        $this->dosen = User::where('username', '19850101201012')->firstOrFail();
        $this->otherDosen = User::where('username', '19900215201503')->firstOrFail();
        $this->impal = MataKuliah::where('kode_mk', 'CSG3H3')->firstOrFail();

        Cache::forget('zoom_s2s_access_token');
        config([
            'services.zoom.account_id' => 'test-account-id',
            'services.zoom.client_id' => 'test-client-id',
            'services.zoom.client_secret' => 'test-client-secret',
            'services.zoom.base_url' => 'https://api.zoom.us/v2',
            'services.zoom.oauth_url' => 'https://zoom.us/oauth/token',
            'services.zoom.host_user' => 'me',
        ]);
    }

    public function test_dosen_can_create_zoom_meeting_syncing_calendar_and_notifications(): void
    {
        Http::fake([
            'https://zoom.us/oauth/token' => Http::response([
                'access_token' => 'fake-s2s-token',
                'expires_in' => 3600,
            ], 200),
            'https://api.zoom.us/v2/users/me/meetings' => Http::response([
                'id' => 98765432101,
                'join_url' => 'https://zoom.us/j/98765432101?pwd=abc',
                'start_url' => 'https://zoom.us/s/98765432101?zak=secret',
                'password' => 'abc123',
            ], 201),
        ]);

        $response = $this->actingAs($this->dosen)->post(route('zoom.store', $this->impal), [
            'judul_meeting' => 'Kuliah Minggu 5 - Integrasi API',
            'deskripsi' => 'Membahas Zoom Server-to-Server OAuth',
            'minggu_ke' => 5,
            'waktu_mulai' => now()->addDay()->format('Y-m-d\TH:i'),
            'durasi' => 90,
            'passcode' => 'abc123',
        ]);

        $response->assertRedirect(route('zoom.index', $this->impal))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('integrasi_eksternal', [
            'matakuliah_id' => $this->impal->id,
            'judul_meeting' => 'Kuliah Minggu 5 - Integrasi API',
            'zoom_meeting_id' => '98765432101',
            'tautan_zoom' => 'https://zoom.us/j/98765432101?pwd=abc',
            'passcode' => 'abc123',
        ]);

        // Calendar synced
        $this->assertDatabaseHas('kalender', [
            'matakuliah_id' => $this->impal->id,
            'judul_event' => 'Zoom: Kuliah Minggu 5 - Integrasi API',
            'jenis_kegiatan' => 'zoom',
        ]);

        // Enrolled student notified
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->mhs->id,
            'matakuliah_id' => $this->impal->id,
            'kategori' => Notifikasi::KATEGORI_ZOOM,
        ]);

        // Enrolled student sees Join button but NOT Start as Host
        $this->actingAs($this->mhs)->get(route('zoom.index', $this->impal))
            ->assertOk()
            ->assertSee('Kuliah Minggu 5 - Integrasi API')
            ->assertSee('https://zoom.us/j/98765432101?pwd=abc')
            ->assertDontSee('Mulai sebagai Host');
    }

    public function test_dosen_can_update_start_as_host_and_delete_zoom_meeting(): void
    {
        Http::fake([
            'https://zoom.us/oauth/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600], 200),
            'https://api.zoom.us/v2/meetings/555444333' => Http::sequence()
                ->push([], 204) // PATCH update
                ->push(['start_url' => 'https://zoom.us/s/555444333?zak=fresh-token'], 200) // GET fresh start_url
                ->push([], 204), // DELETE
        ]);

        $kalender = Kalender::create([
            'user_id' => $this->dosen->id,
            'matakuliah_id' => $this->impal->id,
            'judul_event' => 'Zoom: Awal',
            'tanggal_mulai' => now()->addDay(),
            'tanggal_selesai' => now()->addDay()->addHour(),
            'jenis_kegiatan' => 'zoom',
        ]);

        $meeting = IntegrasiEksternal::create([
            'matakuliah_id' => $this->impal->id,
            'created_by' => $this->dosen->id,
            'kalender_id' => $kalender->id,
            'judul_meeting' => 'Awal',
            'waktu_mulai' => now()->addDay(),
            'durasi' => 60,
            'provider' => 'zoom',
            'zoom_meeting_id' => '555444333',
            'tautan_zoom' => 'https://zoom.us/j/555444333',
            'start_url' => 'https://zoom.us/s/555444333?zak=old',
            'passcode' => '1234',
        ]);

        // Update
        $this->actingAs($this->dosen)->patch(route('zoom.update', [$this->impal, $meeting]), [
            'judul_meeting' => 'Revisi Jadwal Zoom',
            'waktu_mulai' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'durasi' => 120,
            'passcode' => '5678',
        ])->assertRedirect(route('zoom.index', $this->impal))->assertSessionHas('success');

        $this->assertDatabaseHas('integrasi_eksternal', ['id' => $meeting->id, 'judul_meeting' => 'Revisi Jadwal Zoom', 'durasi' => 120]);
        $this->assertDatabaseHas('kalender', ['id' => $kalender->id, 'judul_event' => 'Zoom: Revisi Jadwal Zoom']);

        // Start as host fetches fresh start_url
        $this->actingAs($this->dosen)->get(route('zoom.start', [$this->impal, $meeting]))
            ->assertRedirect('https://zoom.us/s/555444333?zak=fresh-token');

        // Delete removes both meeting and synced calendar event
        $this->actingAs($this->dosen)->delete(route('zoom.destroy', [$this->impal, $meeting]))
            ->assertRedirect(route('zoom.index', $this->impal))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('integrasi_eksternal', ['id' => $meeting->id]);
        $this->assertDatabaseMissing('kalender', ['id' => $kalender->id]);
    }

    public function test_student_and_other_dosen_cannot_manage_zoom_meetings(): void
    {
        $meeting = IntegrasiEksternal::create([
            'matakuliah_id' => $this->impal->id,
            'created_by' => $this->dosen->id,
            'judul_meeting' => 'Protected Zoom',
            'waktu_mulai' => now()->addDay(),
            'durasi' => 60,
            'provider' => 'zoom',
            'zoom_meeting_id' => '111222333',
            'tautan_zoom' => 'https://zoom.us/j/111222333',
        ]);

        $payload = [
            'judul_meeting' => 'Illegal',
            'waktu_mulai' => now()->addDay()->format('Y-m-d\TH:i'),
            'durasi' => 60,
        ];

        $this->actingAs($this->mhs)->post(route('zoom.store', $this->impal), $payload)->assertForbidden();
        $this->actingAs($this->mhs)->get(route('zoom.start', [$this->impal, $meeting]))->assertForbidden();
        $this->actingAs($this->mhs)->delete(route('zoom.destroy', [$this->impal, $meeting]))->assertForbidden();
        $this->actingAs($this->otherDosen)->post(route('zoom.store', $this->impal), $payload)->assertForbidden();
    }

    public function test_graceful_error_when_zoom_api_fails_or_unconfigured(): void
    {
        config(['services.zoom.account_id' => null]);

        $this->actingAs($this->dosen)->from(route('zoom.index', $this->impal))
            ->post(route('zoom.store', $this->impal), [
                'judul_meeting' => 'No Creds',
                'waktu_mulai' => now()->addDay()->format('Y-m-d\TH:i'),
                'durasi' => 60,
            ])
            ->assertRedirect(route('zoom.index', $this->impal))
            ->assertSessionHasErrors('zoom');

        $this->assertDatabaseMissing('integrasi_eksternal', ['judul_meeting' => 'No Creds']);
    }
}
