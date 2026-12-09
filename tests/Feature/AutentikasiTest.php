<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/**
 * Enam fungsi paket autentikasi: registrasi, masuk/keluar, atur ulang kata sandi,
 * verifikasi email, pembatasan percobaan, dan pemeriksaan kewenangan.
 */
class AutentikasiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    // ---------- 1. Registrasi ----------

    public function test_registrasi_pencari_kerja_berhasil_dan_kata_sandi_di_hash(): void
    {
        Notification::fake();

        $this->post('/register', [
            'role' => 'pencari_kerja',
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.com',
            'password' => 'KataSandi123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'budi@contoh.com')->firstOrFail();
        $this->assertNotSame('KataSandi123', $user->password);
        $this->assertTrue(Hash::check('KataSandi123', $user->password));
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registrasi_menolak_kata_sandi_lemah(): void
    {
        $this->post('/register', [
            'role' => 'pencari_kerja', 'name' => 'Budi', 'email' => 'budi@contoh.com', 'password' => 'abcdefgh',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'budi@contoh.com']);
    }

    public function test_registrasi_menolak_email_ganda(): void
    {
        $ada = $this->pencari();

        $this->post('/register', [
            'role' => 'pencari_kerja', 'name' => 'Lain', 'email' => $ada->email, 'password' => 'KataSandi123',
        ])->assertSessionHasErrors('email');
    }

    public function test_registrasi_perekrut_wajib_kode_undangan(): void
    {
        config(['linkkerja.kode_perekrut' => 'KODE-RAHASIA']);

        $data = ['role' => 'perekrut', 'name' => 'HRD', 'email' => 'hrd@contoh.com',
            'password' => 'KataSandi123', 'nama_perusahaan' => 'PT Contoh'];

        $this->post('/register', $data + ['kode_perekrut' => 'salah'])->assertSessionHasErrors('kode_perekrut');
        $this->assertDatabaseMissing('users', ['email' => 'hrd@contoh.com']);

        $this->post('/register', $data + ['kode_perekrut' => 'KODE-RAHASIA'])->assertRedirect(route('verification.notice'));
        $this->assertDatabaseHas('perusahaan', ['nama_perusahaan' => 'PT Contoh']);
    }

    public function test_registrasi_perekrut_ditolak_bila_kode_belum_diatur_di_server(): void
    {
        config(['linkkerja.kode_perekrut' => null]);

        $this->post('/register', [
            'role' => 'perekrut', 'name' => 'HRD', 'email' => 'hrd@contoh.com',
            'password' => 'KataSandi123', 'nama_perusahaan' => 'PT Contoh', 'kode_perekrut' => '',
        ])->assertSessionHasErrors('kode_perekrut');
    }

    // ---------- 2. Masuk dan keluar ----------

    public function test_masuk_dan_keluar(): void
    {
        $user = $this->pencari();

        $this->post('/login', ['email' => $user->email, 'password' => 'KataSandi123'])
            ->assertRedirect(route('pencari.beranda'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_masuk_gagal_memakai_pesan_umum(): void
    {
        $user = $this->pencari();

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->post('/login', ['email' => 'tidak-ada@contoh.com', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->assertGuest();
    }

    // ---------- 5. Pembatasan percobaan ----------

    public function test_akun_dikunci_setelah_lima_kali_gagal_masuk(): void
    {
        $user = $this->pencari();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        // Percobaan ke-6 dikunci, bahkan dengan kata sandi yang benar
        $r = $this->post('/login', ['email' => $user->email, 'password' => 'KataSandi123']);
        $r->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_pembatas_per_akun_tidak_mengunci_akun_lain(): void
    {
        $a = $this->pencari();
        $b = $this->pencari();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $a->email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => $b->email, 'password' => 'KataSandi123'])
            ->assertRedirect(route('pencari.beranda'));
    }

    // ---------- 4. Verifikasi email ----------

    public function test_akun_belum_terverifikasi_diarahkan_ke_halaman_verifikasi(): void
    {
        $user = $this->pencari(terverifikasi: false);

        $this->actingAs($user)->get('/pencari/beranda')->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get('/email/verify')->assertOk();
    }

    public function test_tautan_verifikasi_valid_memverifikasi_email(): void
    {
        $user = $this->pencari(terverifikasi: false);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url)->assertRedirect(route('pencari.beranda'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_tautan_verifikasi_dengan_hash_salah_ditolak(): void
    {
        $user = $this->pencari(terverifikasi: false);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('orang-lain@contoh.com')]);

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_tautan_verifikasi_tanpa_tanda_tangan_ditolak(): void
    {
        $user = $this->pencari(terverifikasi: false);

        $this->actingAs($user)->get("/email/verify/{$user->id}/" . sha1($user->email))->assertForbidden();
    }

    public function test_kirim_ulang_email_verifikasi(): void
    {
        Notification::fake();
        $user = $this->pencari(terverifikasi: false);

        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHas('sukses');
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    // ---------- 3. Atur ulang kata sandi ----------

    public function test_permintaan_atur_ulang_mengirim_email_ke_akun_terdaftar(): void
    {
        Notification::fake();
        $user = $this->pencari();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('sukses');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_permintaan_atur_ulang_tidak_membocorkan_email_terdaftar(): void
    {
        Notification::fake();
        $ada = $this->pencari();

        $r1 = $this->post('/forgot-password', ['email' => $ada->email]);
        $r2 = $this->post('/forgot-password', ['email' => 'tidak-ada@contoh.com']);

        $this->assertSame(session('sukses'), $r2->getSession()->get('sukses'));
        $r2->assertSessionHas('sukses');
        Notification::assertNothingSentTo(new User(['email' => 'tidak-ada@contoh.com']));
    }

    public function test_atur_ulang_kata_sandi_dengan_token_valid(): void
    {
        $user = $this->pencari();
        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email=" . urlencode($user->email))->assertOk();

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'SandiBaru12345', 'password_confirmation' => 'SandiBaru12345',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('SandiBaru12345', $user->fresh()->password));

        // Token hanya sekali pakai
        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'SandiLain12345', 'password_confirmation' => 'SandiLain12345',
        ])->assertSessionHasErrors('email');
    }

    public function test_tautan_atur_ulang_kedaluwarsa(): void
    {
        $user = $this->pencari();
        $token = Password::createToken($user);

        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'SandiBaru12345', 'password_confirmation' => 'SandiBaru12345',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('KataSandi123', $user->fresh()->password));
    }

    public function test_atur_ulang_menolak_kata_sandi_lemah_dan_token_palsu(): void
    {
        $user = $this->pencari();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'lemah', 'password_confirmation' => 'lemah',
        ])->assertSessionHasErrors('password');

        $this->post('/reset-password', [
            'token' => 'token-palsu', 'email' => $user->email,
            'password' => 'SandiBaru12345', 'password_confirmation' => 'SandiBaru12345',
        ])->assertSessionHasErrors('email');
    }
}
