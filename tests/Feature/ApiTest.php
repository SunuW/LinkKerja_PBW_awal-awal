<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** REST API dan format JSON (Sanctum). */
class ApiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function masuk(string $email, string $sandi = 'KataSandi123')
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => $sandi]);
    }

    private function token($user): string
    {
        return $this->masuk($user->email)->json('token');
    }

    private function denganToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_status_api(): void
    {
        $this->getJson('/api/status')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_daftar_lowongan_publik_berformat_json_dengan_paginasi_dan_filter(): void
    {
        $perekrut = $this->perekrut();
        $this->lowongan($perekrut, ['judul_posisi' => 'Frontend Developer', 'lokasi' => 'Madiun']);
        $this->lowongan($perekrut, ['judul_posisi' => 'Desainer', 'bidang' => 'Desain', 'lokasi' => 'Surabaya']);
        $this->lowongan($perekrut, ['judul_posisi' => 'Tersembunyi', 'status' => 'nonaktif']);

        $this->getJson('/api/lowongan')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'judul_posisi', 'bidang', 'lokasi', 'tipe_kerja', 'status', 'perusahaan' => ['nama']]], 'links', 'meta']);

        $this->getJson('/api/lowongan?lokasi=Surabaya')->assertJsonCount(1, 'data')->assertJsonPath('data.0.judul_posisi', 'Desainer');
        $this->getJson('/api/lowongan?bidang=Desain')->assertJsonCount(1, 'data');
    }

    public function test_detail_lowongan_dan_lowongan_nonaktif_tidak_terlihat(): void
    {
        $perekrut = $this->perekrut();
        $aktif = $this->lowongan($perekrut);
        $nonaktif = $this->lowongan($perekrut, ['status' => 'nonaktif']);

        $this->getJson("/api/lowongan/{$aktif->id_lowongan}")->assertOk()->assertJsonPath('data.id', $aktif->id_lowongan);
        $this->getJson("/api/lowongan/{$nonaktif->id_lowongan}")->assertNotFound();
        $this->getJson('/api/lowongan/99999')->assertNotFound();
    }

    public function test_login_logout_dan_me(): void
    {
        $user = $this->pencari();

        $this->masuk($user->email, 'salah')->assertUnauthorized();
        $this->getJson('/api/me')->assertUnauthorized();

        $token = $this->masuk($user->email)->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])->json('token');
        $this->assertDatabaseMissing('users', ['password' => 'KataSandi123']);

        $this->denganToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('email', $user->email);

        $this->denganToken($token)->postJson('/api/logout')->assertOk();
        $this->denganToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_login_api_ditolak_untuk_email_belum_terverifikasi(): void
    {
        $user = $this->pencari(terverifikasi: false);

        $this->masuk($user->email)->assertForbidden();
    }

    public function test_login_api_dibatasi_lima_kali_per_menit(): void
    {
        $user = $this->pencari();

        for ($i = 0; $i < 5; $i++) {
            $this->masuk($user->email, 'salah')->assertUnauthorized();
        }
        $this->masuk($user->email)->assertStatus(429);
    }

    public function test_crud_lowongan_oleh_perekrut(): void
    {
        $perekrut = $this->perekrut();
        $token = $this->token($perekrut);

        $data = ['judul_posisi' => 'Data Analyst', 'bidang' => 'Teknologi Informasi', 'lokasi' => 'Madiun',
            'tipe_kerja' => 'magang', 'deskripsi' => 'Mengolah data.', 'kriteria' => 'Paham SQL.'];

        $id = $this->denganToken($token)->postJson('/api/lowongan', $data)
            ->assertCreated()->assertJsonPath('data.judul_posisi', 'Data Analyst')->json('data.id');

        $this->denganToken($token)->putJson("/api/lowongan/{$id}", array_merge($data, ['lokasi' => 'Surabaya']))
            ->assertOk()->assertJsonPath('data.lokasi', 'Surabaya');

        $this->denganToken($token)->deleteJson("/api/lowongan/{$id}")->assertOk();
        $this->assertDatabaseMissing('lowongan', ['id_lowongan' => $id]);
    }

    public function test_validasi_api_mengembalikan_422_json(): void
    {
        $token = $this->token($this->perekrut());

        $this->denganToken($token)->postJson('/api/lowongan', ['judul_posisi' => '', 'tipe_kerja' => 'bebas'])
            ->assertStatus(422)->assertJsonValidationErrors(['judul_posisi', 'tipe_kerja', 'bidang']);
    }

    public function test_pencari_dan_perekrut_lain_tidak_boleh_menulis_lowongan(): void
    {
        $pemilik = $this->perekrut();
        $lowongan = $this->lowongan($pemilik);
        $data = ['judul_posisi' => 'X', 'bidang' => 'Y', 'lokasi' => 'Z', 'tipe_kerja' => 'magang', 'deskripsi' => 'a', 'kriteria' => 'b'];

        $tokenPencari = $this->token($this->pencari());
        $this->denganToken($tokenPencari)->postJson('/api/lowongan', $data)->assertForbidden();

        $tokenLain = $this->token($this->perekrut());
        $this->denganToken($tokenLain)->putJson("/api/lowongan/{$lowongan->id_lowongan}", $data)->assertForbidden();
        $this->denganToken($tokenLain)->deleteJson("/api/lowongan/{$lowongan->id_lowongan}")->assertForbidden();
        $this->assertDatabaseHas('lowongan', ['id_lowongan' => $lowongan->id_lowongan]);
    }

    public function test_tulis_lowongan_tanpa_token_ditolak(): void
    {
        $this->postJson('/api/lowongan', [])->assertUnauthorized();
    }
}
