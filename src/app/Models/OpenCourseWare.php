<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Entity: MateriOCW / OpenCourseWare (DPPL #8 FR-08).
 *
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class OpenCourseWare extends Model
{
    protected $table = 'open_course_ware';

    protected $fillable = [
        'user_id',
        'judul_materi',
        'judul_materi_en',
        'banner_img',
        'pengantar',
        'pengantar_en',
    ];

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<OcwBab, $this> */
    public function bab(): HasMany
    {
        return $this->hasMany(OcwBab::class, 'ocw_id')->orderBy('urutan')->orderBy('id');
    }

    /**
     * shortcut: Admin-only management for now; add lecturer request-to-admin approval workflow when needed.
     */
    public function canBeManagedBy(?User $user): bool
    {
        return $user !== null && $user->isAdmin();
    }

    public function getLocalizedJudulAttribute(): string
    {
        if (app()->getLocale() === 'en' && filled($this->judul_materi_en)) {
            return (string) $this->judul_materi_en;
        }

        return (string) $this->judul_materi;
    }

    public function getLocalizedPengantarAttribute(): string
    {
        if (app()->getLocale() === 'en' && filled($this->pengantar_en)) {
            return (string) $this->pengantar_en;
        }

        return (string) $this->pengantar;
    }
}
