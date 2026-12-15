<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entity: Bab pada Materi OpenCourseWare (DPPL #8 FR-08).
 */
class OcwBab extends Model
{
    protected $table = 'ocw_bab';

    protected $fillable = [
        'ocw_id',
        'urutan',
        'judul_bab',
        'deskripsi_bab',
        'file_path',
        'nama_file',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /** @return BelongsTo<OpenCourseWare, $this> */
    public function ocw(): BelongsTo
    {
        return $this->belongsTo(OpenCourseWare::class, 'ocw_id');
    }
}
