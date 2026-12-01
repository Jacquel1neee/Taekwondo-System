<?php

namespace App\Services;

use App\Models\Ring;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class ChefAccess
{
    public function isChef(?Authenticatable $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasRole(Role::CHEF)) {
            return true;
        }

        $emails = array_map('strtolower', (array) config('chef.emails', []));

        return in_array(strtolower((string) $user->email), $emails, true);
    }

    public function canManageRing(?Authenticatable $user, Ring $ring): bool
    {
        return $this->isChef($user)
            && $ring->chef_user_id !== null
            && (int) $ring->chef_user_id === (int) $user->getAuthIdentifier();
    }
}
