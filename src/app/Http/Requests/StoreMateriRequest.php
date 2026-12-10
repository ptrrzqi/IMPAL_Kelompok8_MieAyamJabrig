<?php

namespace App\Http\Requests;

use App\Models\MataKuliah;
use Illuminate\Foundation\Http\FormRequest;

class StoreMateriRequest extends FormRequest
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
            'judul_materi' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', 'file', 'max:51200', 'mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,zip,rar,txt,png,jpg,jpeg,mp4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => __('lms.messages.file_material_required'),
            'file.max' => __('lms.messages.file_max'),
            'file.mimes' => __('lms.messages.file_mimes'),
        ];
    }
}
