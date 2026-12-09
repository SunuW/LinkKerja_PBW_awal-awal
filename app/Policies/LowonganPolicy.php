<?php

namespace App\Policies;

use App\Models\Lowongan;
use App\Models\User;

class LowonganPolicy
{
    // Pencari kerja hanya boleh melihat lowongan aktif; perekrut boleh melihat lowongan perusahaannya sendiri.
    public function view(User $user, Lowongan $lowongan): bool
    {
        return $lowongan->status === 'aktif' || $this->milikSaya($user, $lowongan);
    }

    public function create(User $user): bool
    {
        return $user->isPerekrut() && $user->perusahaan !== null;
    }

    public function update(User $user, Lowongan $lowongan): bool
    {
        return $this->milikSaya($user, $lowongan);
    }

    public function delete(User $user, Lowongan $lowongan): bool
    {
        return $this->milikSaya($user, $lowongan);
    }

    private function milikSaya(User $user, Lowongan $lowongan): bool
    {
        return $user->isPerekrut()
            && $user->perusahaan !== null
            && $user->perusahaan->id_perusahaan === $lowongan->id_perusahaan;
    }
}
