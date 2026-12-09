<?php

namespace App\Policies;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\User;

class LamaranPolicy
{
    // Hanya pencari kerja yang boleh melamar, dan hanya ke lowongan yang masih aktif.
    public function create(User $user, Lowongan $lowongan): bool
    {
        return $user->isPencariKerja()
            && $user->profilPencariKerja !== null
            && $lowongan->status === 'aktif';
    }

    // Hanya perekrut pemilik lowongan yang boleh mengubah status lamaran.
    public function updateStatus(User $user, Lamaran $lamaran): bool
    {
        return $user->isPerekrut()
            && $user->perusahaan !== null
            && $lamaran->lowongan->id_perusahaan === $user->perusahaan->id_perusahaan;
    }
}
