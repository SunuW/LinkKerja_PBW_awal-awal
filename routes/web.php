<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\LamaranController;
use App\Http\Controllers\LowonganController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// ---------- Tamu: registrasi, masuk, atur ulang kata sandi ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1'); // batas per IP; batas per akun ada di controller
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'formPermintaan'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'kirimTautan'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'formReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

// ---------- Sudah masuk ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dokumen privat: pemeriksaan hak akses dilakukan DokumenPolicy
    Route::get('/dokumen/{dokumen}', [DokumenController::class, 'unduh'])->name('dokumen.unduh');

    // ----- Sisi Perekrut -----
    Route::middleware('role:perekrut')->prefix('perekrut')->name('perekrut.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'perekrut'])->name('dashboard');

        Route::get('/lowongan', [LowonganController::class, 'index'])->name('lowongan.index');
        Route::get('/lowongan/buat', [LowonganController::class, 'create'])->name('lowongan.create');
        Route::post('/lowongan', [LowonganController::class, 'store'])->name('lowongan.store');
        Route::get('/lowongan/{lowongan}/edit', [LowonganController::class, 'edit'])->name('lowongan.edit');
        Route::put('/lowongan/{lowongan}', [LowonganController::class, 'update'])->name('lowongan.update');
        Route::patch('/lowongan/{lowongan}/toggle-status', [LowonganController::class, 'toggleStatus'])->name('lowongan.toggleStatus');
        Route::delete('/lowongan/{lowongan}', [LowonganController::class, 'destroy'])->name('lowongan.destroy');

        Route::get('/kandidat', [LamaranController::class, 'kandidat'])->name('kandidat.index');
        Route::patch('/kandidat/{lamaran}/status', [LamaranController::class, 'updateStatus'])->name('kandidat.updateStatus');

        Route::get('/profil', [ProfilController::class, 'perusahaan'])->name('profil');
        Route::put('/profil', [ProfilController::class, 'updatePerusahaan'])->name('profil.update');
    });

    // ----- Sisi Pencari Kerja -----
    Route::middleware('role:pencari_kerja')->prefix('pencari')->name('pencari.')->group(function () {
        Route::get('/beranda', [DashboardController::class, 'pencari'])->name('beranda');

        Route::get('/cari', [LowonganController::class, 'cari'])->name('cari');
        Route::get('/lowongan/{lowongan}', [LowonganController::class, 'show'])->name('detail');
        Route::post('/lowongan/{lowongan}/lamar', [LamaranController::class, 'store'])->name('lamar');

        Route::get('/lamaran-saya', [LamaranController::class, 'index'])->name('lamaran.index');

        Route::get('/profil', [ProfilController::class, 'pencariKerja'])->name('profil');
        Route::put('/profil', [ProfilController::class, 'updatePencariKerja'])->name('profil.update');
        Route::post('/profil/riwayat', [ProfilController::class, 'tambahRiwayat'])->name('profil.riwayat.store');
        Route::delete('/profil/riwayat/{riwayat}', [ProfilController::class, 'hapusRiwayat'])->name('profil.riwayat.destroy');
        Route::post('/profil/dokumen', [ProfilController::class, 'unggahDokumen'])->name('profil.dokumen.store');
    });
});