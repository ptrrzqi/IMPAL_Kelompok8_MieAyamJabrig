<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Entity: Forum Entity / Discussion Thread di dalam Mata Kuliah (DPPL #7).
 */
class ForumDiskusi extends Model
{
    protected $table = 'forum_diskusi';

    protected $fillable = [
        'matakuliah_id',
        'user_id',
        'minggu_ke',
        'topik',
        'deskripsi',
        'is_pinned',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'minggu_ke' => 'integer',
            'is_pinned' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'matakuliah_id');
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<ForumPost, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'forum_id');
    }

    /** @return HasOne<ForumPost, $this> */
    public function latestPost(): HasOne
    {
        return $this->hasOne(ForumPost::class, 'forum_id')->latestOfMany('waktu_post');
    }

    /** Apakah user boleh memoderasi topik (pin/lock): dosen pengampu atau admin. */
    public function canBeModeratedBy(User $user): bool
    {
        return $this->mataKuliah->canBeManagedBy($user);
    }

    /** Apakah user boleh menghapus topik: hanya dosen pengampu atau admin. */
    public function canBeDeletedBy(User $user): bool
    {
        return $this->canBeModeratedBy($user);
    }

    /** Label minggu pada tampilan forum mata kuliah. */
    public function getMingguLabelAttribute(): string
    {
        return $this->minggu_ke ? "Minggu {$this->minggu_ke}" : 'Minggu 1';
    }
}
