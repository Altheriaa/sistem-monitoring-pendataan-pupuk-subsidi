<?php

namespace App\Policies;

use App\Models\Penebusan;
use App\Models\User;

class PenebusanPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('admin_kios') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->petani_id !== null;
    }

    public function view(User $user, Penebusan $penebusan): bool
    {
        return $this->milikPetani($user, $penebusan);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Penebusan $penebusan): bool
    {
        return false;
    }

    public function delete(User $user, Penebusan $penebusan): bool
    {
        return false;
    }

    public function respond(User $user, Penebusan $penebusan): bool
    {
        return $this->milikPetani($user, $penebusan);
    }

    private function milikPetani(User $user, Penebusan $penebusan): bool
    {
        return $user->petani_id !== null
            && $penebusan->alokasi->rdkk->keanggotaan->petani_id === $user->petani_id;
    }
}
