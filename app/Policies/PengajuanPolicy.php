<?php

namespace App\Policies;

use App\Models\Pengajuan;
use App\Models\User;

class PengajuanPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('admin_kios') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->petani_id !== null;
    }

    public function view(User $user, Pengajuan $pengajuan): bool
    {
        return $user->petani_id !== null
            && ($pengajuan->petani_id === $user->petani_id || $this->ketuaDari($user, $pengajuan));
    }

    public function create(User $user): bool
    {
        return $user->petani_id !== null;
    }

    public function update(User $user, Pengajuan $pengajuan): bool
    {
        return false;
    }

    public function delete(User $user, Pengajuan $pengajuan): bool
    {
        return false;
    }

    public function verifikasiKetua(User $user, Pengajuan $pengajuan): bool
    {
        return $this->ketuaDari($user, $pengajuan);
    }

    private function ketuaDari(User $user, Pengajuan $pengajuan): bool
    {
        return $user->hasRole('ketua_kelompok')
            && $pengajuan->kelompokTani?->ketua_id === $user->petani_id;
    }
}
