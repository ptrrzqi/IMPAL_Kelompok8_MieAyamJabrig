<?php

namespace App\Policies;

use App\Models\Materi;
use App\Models\User;

class MateriPolicy
{
    public function download(User $user, Materi $materi): bool
    {
        return $materi->mataKuliah->canBeAccessedBy($user);
    }

    public function delete(User $user, Materi $materi): bool
    {
        return $materi->mataKuliah->canBeManagedBy($user);
    }
}
