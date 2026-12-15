<?php

namespace App\Policies;

use App\Models\PengumpulanTugas;
use App\Models\User;

class PengumpulanTugasPolicy
{
    public function download(User $user, PengumpulanTugas $pengumpulan): bool
    {
        return (int) $pengumpulan->mahasiswa_id === (int) $user->id
            || $pengumpulan->tugas->mataKuliah->canBeManagedBy($user);
    }

    public function grade(User $user, PengumpulanTugas $pengumpulan): bool
    {
        return $pengumpulan->tugas->mataKuliah->canBeManagedBy($user);
    }
}
