<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Aturan kata sandi standar di seluruh aplikasi (registrasi dan atur ulang)
        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        // Gate: pemeriksaan kewenangan sederhana berdasarkan peran
        Gate::define('kelola-lowongan', fn (User $user) => $user->isPerekrut() && $user->perusahaan !== null);
        Gate::define('melamar', fn (User $user) => $user->isPencariKerja());

        // Policy (LowonganPolicy, LamaranPolicy, DokumenPolicy) ditemukan otomatis
        // karena namanya mengikuti konvensi App\Policies\<Model>Policy.

        // Email berbahasa Indonesia
        VerifyEmail::toMailUsing(function ($notifiable, string $url) {
            return (new MailMessage)
                ->subject('Verifikasi alamat email LinkKerja')
                ->greeting('Halo ' . $notifiable->name . '!')
                ->line('Klik tombol di bawah untuk memastikan alamat email ini benar-benar milik Anda.')
                ->action('Verifikasi Email', $url)
                ->line('Jika Anda tidak merasa membuat akun LinkKerja, abaikan email ini.');
        });

        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
            $menit = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

            return (new MailMessage)
                ->subject('Atur ulang kata sandi LinkKerja')
                ->greeting('Halo ' . $notifiable->name . '!')
                ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.')
                ->action('Atur Ulang Kata Sandi', $url)
                ->line("Tautan ini berlaku selama {$menit} menit.")
                ->line('Jika bukan Anda yang meminta, abaikan email ini; kata sandi Anda tidak berubah.');
        });
    }
}
