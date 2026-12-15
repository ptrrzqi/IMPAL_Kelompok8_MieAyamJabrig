<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Entity: Course / Database Course (DPPL #4, #5).
 */
class MataKuliah extends Model
{
    protected $table = 'mata_kuliah';

    protected $fillable = [
        'kode_mk', 'nama_mk', 'dosen_id', 'semester', 'deskripsi', 'status_aktif', 'warna',
    ];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function mahasiswa(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'main_course', 'matakuliah_id', 'user_id')
            ->withPivot(['status_course', 'progress'])
            ->withTimestamps();
    }

    /** @return HasMany<Materi, $this> */
    public function materi(): HasMany
    {
        return $this->hasMany(Materi::class, 'matakuliah_id');
    }

    /** @return HasMany<Tugas, $this> */
    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'matakuliah_id');
    }

    /** @return HasMany<IntegrasiEksternal, $this> */
    public function zoomMeetings(): HasMany
    {
        return $this->hasMany(IntegrasiEksternal::class, 'matakuliah_id');
    }

    /** @return HasMany<ForumDiskusi, $this> */
    public function forumDiskusi(): HasMany
    {
        return $this->hasMany(ForumDiskusi::class, 'matakuliah_id');
    }

    /** @return HasMany<Notifikasi, $this> */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'matakuliah_id');
    }

    /** Apakah user boleh membuka mata kuliah ini (EnrollmentStatus controller). */
    public function canBeAccessedBy(User $user): bool
    {
        if ($user->isAdmin() || (int) $this->dosen_id === (int) $user->id) {
            return true;
        }

        return $this->mahasiswa()->whereKey($user->id)->exists();
    }

    /** Apakah user boleh mengelola materi/tugas/nilai (dosen pengampu atau admin). */
    public function canBeManagedBy(User $user): bool
    {
        return $user->isAdmin() || ($user->isDosen() && (int) $this->dosen_id === (int) $user->id);
    }

    /** Hitung ulang progress mahasiswa = tugas terkumpul / total tugas. */
    public function recalculateProgress(User $mahasiswa): int
    {
        $total = $this->tugas()->count();
        $done = $total === 0 ? 0 : PengumpulanTugas::where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('tugas_id', $this->tugas()->pluck('id'))
            ->count();
        $progress = $total === 0 ? 0 : (int) round($done / $total * 100);

        $this->mahasiswa()->updateExistingPivot($mahasiswa->id, ['progress' => $progress]);

        return $progress;
    }

    /**
     * Batch-recalculate progress for all enrolled students in this course (eliminates N+1 queries).
     */
    public function recalculateAllProgress(): void
    {
        $total = $this->tugas()->count();
        $now = now();

        DB::transaction(function () use ($total, $now) {
            if ($total === 0) {
                DB::table('main_course')
                    ->where('matakuliah_id', $this->id)
                    ->update(['progress' => 0, 'updated_at' => $now]);

                return;
            }

            $counts = PengumpulanTugas::query()
                ->join('tugas', 'tugas.id', '=', 'pengumpulan_tugas.tugas_id')
                ->where('tugas.matakuliah_id', $this->id)
                ->selectRaw('pengumpulan_tugas.mahasiswa_id, COUNT(*) as done_count')
                ->groupBy('pengumpulan_tugas.mahasiswa_id')
                ->pluck('done_count', 'mahasiswa_id');

            // Reset students with zero submissions in one query
            DB::table('main_course')
                ->where('matakuliah_id', $this->id)
                ->whereNotIn('user_id', $counts->keys()->all())
                ->update(['progress' => 0, 'updated_at' => $now]);

            // Group updates by computed percentage to minimize UPDATE statements
            $byProgress = [];
            foreach ($counts as $userId => $done) {
                $pct = (int) round(((int) $done / $total) * 100);
                $byProgress[$pct][] = (int) $userId;
            }

            foreach ($byProgress as $pct => $userIds) {
                DB::table('main_course')
                    ->where('matakuliah_id', $this->id)
                    ->whereIn('user_id', $userIds)
                    ->update(['progress' => $pct, 'updated_at' => $now]);
            }
        });
    }

    /**
     * Build a role-aware course query with search, status filter, and last-accessed sorting.
     */
    public static function queryForUser(User $user, string $q = '', string $status = 'semua', string $sort = 'terakhir_diakses'): Builder
    {
        $query = self::query()
            ->with('dosen')
            ->leftJoin('user_course_accesses', function ($join) use ($user) {
                $join->on('user_course_accesses.matakuliah_id', '=', 'mata_kuliah.id')
                    ->where('user_course_accesses.user_id', '=', $user->id);
            });

        if ($user->isMahasiswa()) {
            $query->join('main_course', 'main_course.matakuliah_id', '=', 'mata_kuliah.id')
                ->where('main_course.user_id', $user->id)
                ->select(
                    'mata_kuliah.*',
                    'main_course.status_course',
                    'main_course.progress',
                    'user_course_accesses.last_accessed_at'
                );

            if (in_array($status, ['aktif', 'selesai'], true)) {
                $query->where('main_course.status_course', $status);
            }
        } else {
            $query->select('mata_kuliah.*', 'user_course_accesses.last_accessed_at');

            if ($user->isDosen()) {
                $query->where('mata_kuliah.dosen_id', $user->id);
            }
            if (in_array($status, ['aktif', 'selesai'], true)) {
                $query->where('mata_kuliah.status_aktif', $status === 'aktif');
            }
        }

        if ($q !== '') {
            $query->where(fn ($w) => $w->where('mata_kuliah.nama_mk', 'like', "%{$q}%")->orWhere('mata_kuliah.kode_mk', 'like', "%{$q}%"));
        }

        match ($sort) {
            'nama_asc' => $query->orderBy('mata_kuliah.nama_mk'),
            'nama_desc' => $query->orderByDesc('mata_kuliah.nama_mk'),
            'kode' => $query->orderBy('mata_kuliah.kode_mk'),
            default => $query
                ->orderByRaw('CASE WHEN user_course_accesses.last_accessed_at IS NULL THEN 1 ELSE 0 END ASC')
                ->orderByDesc('user_course_accesses.last_accessed_at')
                ->orderBy('mata_kuliah.nama_mk'),
        };

        return $query->withCount(['materi', 'tugas', 'mahasiswa', 'forumDiskusi']);
    }

    /** Total courses accessible to the user (ignoring search/status filters). */
    public static function totalForUser(User $user): int
    {
        return match (true) {
            $user->isMahasiswa() => $user->mataKuliahDiikuti()->count(),
            $user->isDosen() => $user->mataKuliahDiampu()->count(),
            default => self::count(),
        };
    }
}
