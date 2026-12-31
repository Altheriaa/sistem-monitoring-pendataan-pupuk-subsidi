<?php

namespace App\Policies;

use App\Models\Alokasi;
use App\Models\User;

class AlokasiPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('admin_kios') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->petani_id !== null;
    }

    public function view(User $user, Alokasi $alokasi): bool
    {
        return $user->petani_id !== null
            && $alokasi->rdkk->keanggotaan->petani_id === $user->petani_id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Alokasi $alokasi): bool
    {
        return false;
    }

    public function delete(User $user, Alokasi $alokasi): bool
    {
        return false;
    }
}
