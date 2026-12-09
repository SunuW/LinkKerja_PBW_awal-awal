<?php

namespace Tests\Concerns;

use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Models\ProfilPencariKerja;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

trait MembuatData
{
    protected function pencari(bool $terverifikasi = true): User
    {
        $user = User::create([
            'name' => 'Pencari ' . fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('KataSandi123'),
            'role' => 'pencari_kerja',
        ]);
        ProfilPencariKerja::create(['id_user' => $user->id]);

        if ($terverifikasi) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user->fresh();
    }

    protected function perekrut(bool $terverifikasi = true): User
    {
        $user = User::create([
            'name' => 'Perekrut ' . fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('KataSandi123'),
            'role' => 'perekrut',
        ]);
        Perusahaan::create(['id_user' => $user->id, 'nama_perusahaan' => 'PT ' . fake()->company()]);

        if ($terverifikasi) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user->fresh();
    }

    protected function lowongan(User $perekrut, array $atribut = []): Lowongan
    {
        return Lowongan::create(array_merge([
            'id_perusahaan' => $perekrut->perusahaan->id_perusahaan,
            'judul_posisi' => 'Frontend Developer',
            'bidang' => 'Teknologi Informasi',
            'lokasi' => 'Madiun',
            'tipe_kerja' => 'full_time',
            'deskripsi' => 'Membangun antarmuka web.',
            'kriteria' => 'Menguasai HTML dan CSS.',
            'status' => 'aktif',
        ], $atribut));
    }
}
