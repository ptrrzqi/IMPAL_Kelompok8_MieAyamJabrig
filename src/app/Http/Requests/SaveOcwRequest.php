<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveOcwRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul_materi' => ['required', 'string', 'max:255'],
            'judul_materi_en' => ['nullable', 'string', 'max:255'],
            'pengantar' => ['required', 'string', 'max:5000'],
            'pengantar_en' => ['nullable', 'string', 'max:5000'],
            'banner_img' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_banner' => ['nullable', 'boolean'],
            'bab' => ['required', 'array', 'min:1'],
            'bab.*.id' => ['nullable', 'integer'],
            'bab.*.judul_bab' => ['required', 'string', 'max:255'],
            'bab.*.judul_bab_en' => ['nullable', 'string', 'max:255'],
            'bab.*.deskripsi_bab' => ['nullable', 'string', 'max:5000'],
            'bab.*.deskripsi_bab_en' => ['nullable', 'string', 'max:5000'],
            'bab.*.file' => ['nullable', 'file', 'max:51200', 'mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,zip,rar,txt,png,jpg,jpeg,mp4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul_materi.required' => __('lms.ocw.val_title_required'),
            'pengantar.required' => __('lms.ocw.val_intro_required'),
            'banner_img.image' => __('lms.ocw.val_banner_image'),
            'banner_img.max' => __('lms.ocw.val_banner_max'),
            'bab.required' => __('lms.ocw.val_chapter_min'),
            'bab.min' => __('lms.ocw.val_chapter_min'),
            'bab.*.judul_bab.required' => __('lms.ocw.val_chapter_title_required'),
            'bab.*.file.max' => __('lms.messages.file_max'),
            'bab.*.file.mimes' => __('lms.messages.file_mimes'),
        ];
    }
}
