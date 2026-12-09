<?php

namespace App\Http\Controllers;

use App\Models\Perusahaan;
use App\Models\ProfilPencariKerja;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const MAKS_PERCOBAAN = 5;      // gagal masuk sebelum dikunci
    private const DURASI_KUNCI_DETIK = 60; // lama penguncian

    public function showLogin()
    {
        return view('auth.login');
    }

    // Fungsi 2: proses masuk, dengan Fungsi 5: pembatasan percobaan
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Kunci pembatas: gabungan email dan IP agar satu akun tidak bisa ditebak terus-menerus
        $kunci = Str::transliterate(Str::lower($credentials['email']) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            event(new Lockout($request));
            $detik = RateLimiter::availableIn($kunci);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik."])
                ->onlyInput('email');
        }

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($kunci, self::DURASI_KUNCI_DETIK);

            // Pesan sengaja umum agar tidak membocorkan apakah email terdaftar
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate(); // mencegah session fixation

        return $this->halamanUtama();
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    // Fungsi 1: registrasi pengguna (validasi + hashing kata sandi)
    public function register(Request $request)
    {
        $data = $request->validate([
            'role' => ['required', 'in:pencari_kerja,perekrut'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'nama_perusahaan' => ['required_if:role,perekrut', 'nullable', 'string', 'max:150'],
            'kode_perekrut' => ['nullable', 'string', 'max:100'],
        ]);

        // Perekrut tidak boleh mendaftar bebas: wajib kode undangan dari pengelola LinkKerja
        if ($data['role'] === 'perekrut') {
            $kode = (string) config('linkkerja.kode_perekrut');

            if ($kode === '' || ! hash_equals($kode, (string) $request->input('kode_perekrut'))) {
                return back()
                    ->withErrors(['kode_perekrut' => 'Kode perekrut tidak valid.'])
                    ->withInput($request->except('password'));
            }
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
        ]);

        if ($user->role === 'perekrut') {
            Perusahaan::create(['id_user' => $user->id, 'nama_perusahaan' => $data['nama_perusahaan']]);
        } else {
            ProfilPencariKerja::create(['id_user' => $user->id]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->halamanUtama();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function halamanUtama()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        return $user->isPerekrut()
            ? redirect()->route('perekrut.dashboard')
            : redirect()->route('pencari.beranda');
    }
}