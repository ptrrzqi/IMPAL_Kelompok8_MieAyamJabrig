<?php

namespace App\Policies;

use App\Models\User;

class OcwPolicy
{
    /**
     * shortcut: Admin-only management for now; extend with lecturer submission request when approval queue is needed.
     */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
