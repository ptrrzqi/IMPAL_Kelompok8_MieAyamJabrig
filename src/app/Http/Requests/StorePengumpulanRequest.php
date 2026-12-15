<?php

namespace App\Http\Requests;

use App\Models\Tugas;
use Illuminate\Foundation\Http\FormRequest;

class StorePengumpulanRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Tugas|null $tugas */
        $tugas = $this->route('tugas');

        return $tugas !== null && $this->user()?->can('submit', $tugas);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:51200', 'mimes:pdf,doc,docx,zip,rar,ppt,pptx,xls,xlsx,txt,png,jpg,jpeg'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => __('lms.messages.file_submission_required'),
            'file.max' => __('lms.messages.file_max'),
            'file.mimes' => __('lms.messages.file_mimes'),
        ];
    }
}
