<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Entity: Post/Message pada Forum Diskusi Mata Kuliah (DPPL #7).
 *
 * @property Carbon $waktu_post
 */
class ForumPost extends Model
{
    protected $table = 'forum_post';

    protected $fillable = [
        'forum_id',
        'pengirim_id',
        'parent_id',
        'isi_pesan',
        'waktu_post',
    ];

    protected function casts(): array
    {
        return [
            'waktu_post' => 'datetime',
        ];
    }

    /** @return BelongsTo<ForumDiskusi, $this> */
    public function forum(): BelongsTo
    {
        return $this->belongsTo(ForumDiskusi::class, 'forum_id');
    }

    /** @return BelongsTo<User, $this> */
    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** Apakah user boleh menghapus pesan: admin, dosen pengampu mata kuliah, atau pengirim pesan. */
    public function canBeDeletedBy(User $user): bool
    {
        return $this->forum->mataKuliah->canBeManagedBy($user)
            || (int) $this->pengirim_id === (int) $user->id;
    }
}
