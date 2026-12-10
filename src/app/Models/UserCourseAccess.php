<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracks when a user (Mahasiswa, Dosen, or Admin) last accessed a course.
 */
class UserCourseAccess extends Model
{
    protected $table = 'user_course_accesses';

    protected $fillable = [
        'user_id',
        'matakuliah_id',
        'last_accessed_at',
    ];

    protected function casts(): array
    {
        return [
            'last_accessed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'matakuliah_id');
    }

    /**
     * Record or update the user's most recent access timestamp for a course.
     */
    public static function touchAccess(User $user, MataKuliah $mataKuliah): self
    {
        return self::updateOrCreate(
            ['user_id' => $user->id, 'matakuliah_id' => $mataKuliah->id],
            ['last_accessed_at' => now()]
        );
    }
}
