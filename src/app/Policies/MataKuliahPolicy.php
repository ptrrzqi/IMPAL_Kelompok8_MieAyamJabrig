<?php

namespace App\Policies;

use App\Models\MataKuliah;
use App\Models\User;

class MataKuliahPolicy
{
    public function view(User $user, MataKuliah $mataKuliah): bool
    {
        return $mataKuliah->canBeAccessedBy($user);
    }

    public function manage(User $user, MataKuliah $mataKuliah): bool
    {
        return $mataKuliah->canBeManagedBy($user);
    }
}
