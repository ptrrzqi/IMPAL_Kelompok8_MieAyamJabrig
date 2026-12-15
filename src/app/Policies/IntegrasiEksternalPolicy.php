<?php

namespace App\Policies;

use App\Models\IntegrasiEksternal;
use App\Models\User;

class IntegrasiEksternalPolicy
{
    public function view(User $user, IntegrasiEksternal $meeting): bool
    {
        return $meeting->mataKuliah->canBeAccessedBy($user);
    }

    public function manage(User $user, IntegrasiEksternal $meeting): bool
    {
        return $meeting->mataKuliah->canBeManagedBy($user);
    }
}
