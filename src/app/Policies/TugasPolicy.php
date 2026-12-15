<?php

namespace App\Policies;

use App\Models\Tugas;
use App\Models\User;

class TugasPolicy
{
    public function view(User $user, Tugas $tugas): bool
    {
        return $tugas->mataKuliah->canBeAccessedBy($user);
    }

    public function delete(User $user, Tugas $tugas): bool
    {
        return $tugas->mataKuliah->canBeManagedBy($user);
    }

    public function submit(User $user, Tugas $tugas): bool
    {
        return $user->isMahasiswa() && $tugas->mataKuliah->canBeAccessedBy($user);
    }
}
