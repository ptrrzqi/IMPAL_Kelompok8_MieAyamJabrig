<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['username', 'name', 'email', 'role', 'prodi', 'phone', 'avatar', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Role constants matching LMS specification
     */
    public const ROLE_MAHASISWA = 'mahasiswa';

    public const ROLE_DOSEN = 'dosen';

    public const ROLE_ADMIN = 'admin';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Mata kuliah yang diikuti mahasiswa (tabel main_course). */
    public function mataKuliahDiikuti(): BelongsToMany
    {
        return $this->belongsToMany(MataKuliah::class, 'main_course', 'user_id', 'matakuliah_id')
            ->withPivot(['status_course', 'progress'])
            ->withTimestamps();
    }

    /** Mata kuliah yang diampu dosen. */
    public function mataKuliahDiampu(): HasMany
    {
        return $this->hasMany(MataKuliah::class, 'dosen_id');
    }

    public function pengumpulanTugas(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class, 'mahasiswa_id');
    }

    public function forumDiskusi(): HasMany
    {
        return $this->hasMany(ForumDiskusi::class, 'user_id');
    }

    public function forumPosts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'pengirim_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    /**
     * Check if user is a student (Mahasiswa)
     */
    public function isMahasiswa(): bool
    {
        return $this->role === self::ROLE_MAHASISWA;
    }

    /**
     * Check if user is a lecturer (Dosen)
     */
    public function isDosen(): bool
    {
        return $this->role === self::ROLE_DOSEN;
    }

    /**
     * Check if user is an administrator
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Formatted label for user's role
     */
    public function getRoleBadgeAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_MAHASISWA => __('lms.roles.mahasiswa'),
            self::ROLE_DOSEN => __('lms.roles.dosen'),
            self::ROLE_ADMIN => __('lms.roles.administrator'),
            default => ucfirst($this->role),
        };
    }

    /**
     * Label for the identifier (NIM / NIP / Username)
     */
    public function getIdentifierLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_MAHASISWA => 'NIM',
            self::ROLE_DOSEN => 'NIP',
            default => 'Username',
        };
    }

    /**
     * Get user academic data array (matching DPPL class E-01 User: + getUserData())
     *
     * @return array<string, mixed>
     */
    public function getUserData(): array
    {
        return [
            'userId' => $this->username,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'prodi' => $this->prodi,
            'phone' => $this->phone,
        ];
    }
}
