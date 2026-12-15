<?php

namespace App\Http\Requests;

use App\Models\PengumpulanTugas;
use Illuminate\Foundation\Http\FormRequest;

class GradePengumpulanRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var PengumpulanTugas|null $pengumpulan */
        $pengumpulan = $this->route('pengumpulan');

        return $pengumpulan !== null && $this->user()?->can('grade', $pengumpulan);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nilai' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
