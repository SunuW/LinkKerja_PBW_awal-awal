<?php

namespace App\Policies;

use App\Models\Dokumen;
use App\Models\Lamaran;
use App\Models\User;

class DokumenPolicy
{
    // Pemilik dokumen, atau perekrut yang menerima lamaran berisi dokumen tersebut.
    public function view(User $user, Dokumen $dokumen): bool
    {
        if ($user->isPencariKerja()) {
            return $user->profilPencariKerja !== null
                && $dokumen->id_profil === $user->profilPencariKerja->id_profil;
        }

        if ($user->isPerekrut() && $user->perusahaan !== null) {
            return Lamaran::where('id_dokumen', $dokumen->id_dokumen)
                ->whereHas('lowongan', fn ($q) => $q->where('id_perusahaan', $user->perusahaan->id_perusahaan))
                ->exists();
        }

        return false;
    }
}
