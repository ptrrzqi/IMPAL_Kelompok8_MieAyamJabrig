<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Entity: Materi/Tugas/Quiz Item (DPPL #5).
 *
 * @property Carbon $waktu_buka
 * @property Carbon $deadline
 */
class Tugas extends Model
{
    protected $table = 'tugas';

    protected $fillable = [
        'matakuliah_id', 'minggu_ke', 'judul_tugas', 'deskripsi', 'waktu_buka', 'deadline',
        'file_lampiran', 'nama_lampiran',
    ];

    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'deadline' => 'datetime',
        ];
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'matakuliah_id');
    }

    /** @return HasMany<PengumpulanTugas, $this> */
    public function pengumpulan(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class, 'tugas_id');
    }

    /** @return HasMany<Notifikasi, $this> */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'tugas_id');
    }

    public function isBelumDibuka(): bool
    {
        return now()->lt($this->waktu_buka);
    }

    public function isLewatDeadline(): bool
    {
        return now()->gt($this->deadline);
    }

    /** Label status: Belum Dibuka / Dibuka / Ditutup. */
    public function getStatusLabelAttribute(): string
    {
        return match (true) {
            $this->isBelumDibuka() => __('lms.task.status_unopened'),
            $this->isLewatDeadline() => __('lms.task.status_closed'),
            default => __('lms.task.status_open'),
        };
    }
}
