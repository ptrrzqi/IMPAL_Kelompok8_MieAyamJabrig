<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Entity: Kalender / Event (DPPL #3 FR-03).
 *
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 */
class Kalender extends Model
{
    protected $table = 'kalender';

    public const JENIS = [
        'ujian' => 'Ujian / Kuis',
        'zoom' => 'Zoom Meeting',
        'event_global' => 'Event Global',
        'lainnya' => 'Lainnya',
    ];

    public const WARNA = [
        'ujian' => '#d97706',
        'zoom' => '#2d8cff',
        'event_global' => '#0f766e',
        'lainnya' => '#475569',
    ];

    protected $fillable = [
        'user_id', 'matakuliah_id', 'judul_event', 'deskripsi',
        'tanggal_mulai', 'tanggal_selesai', 'jenis_kegiatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'datetime',
            'tanggal_selesai' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'matakuliah_id');
    }

    public function isGlobal(): bool
    {
        return $this->matakuliah_id === null;
    }

    public function canBeManagedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isDosen()
            && ! $this->isGlobal()
            && $this->mataKuliah !== null
            && $this->mataKuliah->canBeManagedBy($user);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis_kegiatan] ?? ucfirst($this->jenis_kegiatan);
    }

    public function getWarnaAttribute(): string
    {
        return self::WARNA[$this->jenis_kegiatan] ?? '#475569';
    }
}
