<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Lamaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** Fungsi 6: pemeriksaan kewenangan lewat middleware role, Gate, dan Policy. */
class OtorisasiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_peran_dipisahkan_oleh_middleware_role(): void
    {
        $pencari = $this->pencari();
        $perekrut = $this->perekrut();

        $this->actingAs($pencari)->get('/perekrut/lowongan')->assertForbidden();
        $this->actingAs($pencari)->get('/perekrut/kandidat')->assertForbidden();
        $this->actingAs($perekrut)->get('/pencari/beranda')->assertForbidden();
        $this->actingAs($perekrut)->get('/pencari/profil')->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/pencari/beranda')->assertRedirect(route('login'));
        $this->get('/perekrut/lowongan')->assertRedirect(route('login'));
        $this->get('/dokumen/1')->assertRedirect(route('login'));
    }

    public function test_lowongan_hanya_bisa_diubah_perekrut_pemiliknya(): void
    {
        $pemilik = $this->perekrut();
        $lain = $this->perekrut();
        $lowongan = $this->lowongan($pemilik);

        $this->actingAs($lain)->get("/perekrut/lowongan/{$lowongan->id_lowongan}/edit")->assertForbidden();
        $this->actingAs($lain)->patch("/perekrut/lowongan/{$lowongan->id_lowongan}/toggle-status")->assertForbidden();
        $this->actingAs($lain)->delete("/perekrut/lowongan/{$lowongan->id_lowongan}")->assertForbidden();
        $this->assertDatabaseHas('lowongan', ['id_lowongan' => $lowongan->id_lowongan, 'status' => 'aktif']);

        $this->actingAs($pemilik)->get("/perekrut/lowongan/{$lowongan->id_lowongan}/edit")->assertOk();
        $this->actingAs($pemilik)->patch("/perekrut/lowongan/{$lowongan->id_lowongan}/toggle-status")->assertRedirect();
        $this->assertDatabaseHas('lowongan', ['id_lowongan' => $lowongan->id_lowongan, 'status' => 'nonaktif']);
    }

    public function test_perekrut_bisa_membuat_lowongan_dan_validasi_berjalan(): void
    {
        $perekrut = $this->perekrut();

        $this->actingAs($perekrut)->post('/perekrut/lowongan', ['judul_posisi' => ''])->assertSessionHasErrors();

        $this->actingAs($perekrut)->post('/perekrut/lowongan', [
            'judul_posisi' => 'Backend Developer', 'bidang' => 'Teknologi Informasi', 'lokasi' => 'Madiun',
            'tipe_kerja' => 'full_time', 'deskripsi' => 'Membangun API.', 'kriteria' => 'Menguasai PHP.',
        ])->assertRedirect(route('perekrut.lowongan.index'));

        $this->assertDatabaseHas('lowongan', [
            'judul_posisi' => 'Backend Developer', 'id_perusahaan' => $perekrut->perusahaan->id_perusahaan,
        ]);
    }

    public function test_pencari_tidak_bisa_melihat_lowongan_nonaktif(): void
    {
        $lowongan = $this->lowongan($this->perekrut(), ['status' => 'nonaktif']);

        $this->actingAs($this->pencari())->get("/pencari/lowongan/{$lowongan->id_lowongan}")->assertForbidden();
    }

    public function test_pencari_hanya_bisa_melamar_lowongan_aktif_dan_tidak_dua_kali(): void
    {
        Storage::fake('local');
        $pencari = $this->pencari();
        $aktif = $this->lowongan($this->perekrut());
        $nonaktif = $this->lowongan($this->perekrut(), ['status' => 'nonaktif']);

        $berkas = fn () => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf');

        $this->actingAs($pencari)->post("/pencari/lowongan/{$nonaktif->id_lowongan}/lamar", ['dokumen' => $berkas()])
            ->assertForbidden();

        $this->actingAs($pencari)->post("/pencari/lowongan/{$aktif->id_lowongan}/lamar", ['dokumen' => $berkas()])
            ->assertRedirect(route('pencari.lamaran.index'));
        $this->assertDatabaseCount('lamaran', 1);

        $this->actingAs($pencari)->post("/pencari/lowongan/{$aktif->id_lowongan}/lamar", ['dokumen' => $berkas()])
            ->assertSessionHas('gagal');
        $this->assertDatabaseCount('lamaran', 1);
    }

    public function test_perekrut_tidak_bisa_melamar(): void
    {
        $aktif = $this->lowongan($this->perekrut());

        $this->actingAs($this->perekrut())
            ->post("/pencari/lowongan/{$aktif->id_lowongan}/lamar", [])->assertForbidden();
    }

    public function test_hanya_perekrut_pemilik_yang_bisa_mengubah_status_lamaran(): void
    {
        Storage::fake('local');
        $pemilik = $this->perekrut();
        $lain = $this->perekrut();
        $lowongan = $this->lowongan($pemilik);
        $pencari = $this->pencari();

        $this->actingAs($pencari)->post("/pencari/lowongan/{$lowongan->id_lowongan}/lamar", [
            'dokumen' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ]);
        $lamaran = Lamaran::firstOrFail();

        $this->actingAs($lain)->patch("/perekrut/kandidat/{$lamaran->id_lamaran}/status", ['status' => 'diterima'])->assertForbidden();
        $this->assertSame('terkirim', $lamaran->fresh()->status);

        $this->actingAs($pemilik)->patch("/perekrut/kandidat/{$lamaran->id_lamaran}/status", ['status' => 'diterima'])->assertRedirect();
        $this->assertSame('diterima', $lamaran->fresh()->status);

        $this->actingAs($pemilik)->patch("/perekrut/kandidat/{$lamaran->id_lamaran}/status", ['status' => 'bebas'])->assertSessionHasErrors('status');
    }

    public function test_dokumen_privat_hanya_bisa_dibuka_yang_berhak(): void
    {
        Storage::fake('local');
        $pemilikLowongan = $this->perekrut();
        $perekrutLain = $this->perekrut();
        $lowongan = $this->lowongan($pemilikLowongan);
        $pelamar = $this->pencari();
        $pencariLain = $this->pencari();

        $this->actingAs($pelamar)->post("/pencari/lowongan/{$lowongan->id_lowongan}/lamar", [
            'dokumen' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ]);
        $dokumen = Dokumen::firstOrFail();

        // Tersimpan di disk privat, bukan di folder publik
        Storage::disk('local')->assertExists($dokumen->path_file);
        $this->assertFalse(str_starts_with($dokumen->path_file, 'public'));

        $this->actingAs($pelamar)->get("/dokumen/{$dokumen->id_dokumen}")->assertOk();
        $this->actingAs($pemilikLowongan)->get("/dokumen/{$dokumen->id_dokumen}")->assertOk();
        $this->actingAs($pencariLain)->get("/dokumen/{$dokumen->id_dokumen}")->assertForbidden();
        $this->actingAs($perekrutLain)->get("/dokumen/{$dokumen->id_dokumen}")->assertForbidden();
    }

    public function test_unggah_dokumen_profil_menolak_file_berbahaya(): void
    {
        Storage::fake('local');
        $pencari = $this->pencari();

        foreach (['shell.php', 'skrip.pdf.php', 'halaman.html'] as $nama) {
            $this->actingAs($pencari)->post('/pencari/profil/dokumen', [
                'jenis' => 'cv', 'dokumen' => UploadedFile::fake()->create($nama, 10, 'application/x-php'),
            ])->assertSessionHasErrors('dokumen');
        }

        $this->actingAs($pencari)->post('/pencari/profil/dokumen', [
            'jenis' => 'jenis-ngawur', 'dokumen' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('jenis');

        $this->assertDatabaseCount('dokumen', 0);

        $this->actingAs($pencari)->post('/pencari/profil/dokumen', [
            'jenis' => 'sertifikat', 'dokumen' => UploadedFile::fake()->create('sertifikat.pdf', 10, 'application/pdf'),
        ])->assertRedirect();
        $this->assertDatabaseHas('dokumen', ['jenis' => 'sertifikat']);
    }
}
