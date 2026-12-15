<?php

namespace App\Http\Requests;

use App\Models\IntegrasiEksternal;
use Illuminate\Foundation\Http\FormRequest;

class UpdateZoomMeetingRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var IntegrasiEksternal|null $zoomMeeting */
        $zoomMeeting = $this->route('zoomMeeting');

        return $zoomMeeting !== null && $this->user()?->can('manage', $zoomMeeting);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul_meeting' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:16'],
            'waktu_mulai' => ['required', 'date'],
            'durasi' => ['required', 'integer', 'min:15', 'max:300'],
            'passcode' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9@\-_*]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'passcode.regex' => __('lms.zoom.err_passcode_format'),
        ];
    }
}
