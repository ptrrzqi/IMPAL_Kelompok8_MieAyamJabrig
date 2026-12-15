<?php

namespace App\Http\Requests;

use App\Models\MataKuliah;
use Illuminate\Foundation\Http\FormRequest;

class StoreTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var MataKuliah|null $mataKuliah */
        $mataKuliah = $this->route('mataKuliah');

        return $mataKuliah !== null && $this->user()?->can('manage', $mataKuliah);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'minggu_ke' => ['required', 'integer', 'min:1', 'max:16'],
            'judul_tugas' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'waktu_buka' => ['required', 'date'],
            'deadline' => ['required', 'date', 'after:waktu_buka'],
            'lampiran' => ['nullable', 'file', 'max:51200', 'mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,zip,rar,txt,png,jpg,jpeg'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'deadline.after' => __('lms.messages.deadline_after'),
            'lampiran.max' => __('lms.messages.attachment_max'),
            'lampiran.mimes' => __('lms.messages.attachment_mimes'),
        ];
    }
}
