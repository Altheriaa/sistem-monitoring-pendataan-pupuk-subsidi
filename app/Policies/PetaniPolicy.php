<?php

namespace App\Policies;

use App\Models\Petani;
use App\Models\User;

class PetaniPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('admin_kios') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Petani $petani): bool
    {
        return $user->petani_id === $petani->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Petani $petani): bool
    {
        return false;
    }

    public function delete(User $user, Petani $petani): bool
    {
        return false;
    }
}
