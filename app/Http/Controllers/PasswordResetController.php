<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

// Fungsi 3: atur ulang kata sandi lewat tautan berbatas waktu yang dikirim ke email
class PasswordResetController extends Controller
{
    public function formPermintaan()
    {
        return view('auth.forgot-password');
    }

    public function kirimTautan(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        // Respons selalu sama, terdaftar atau tidak, agar penyerang tidak bisa menebak email yang terdaftar
        return back()->with('sukses', 'Jika email terdaftar, tautan atur ulang kata sandi sudah dikirim. Periksa kotak masuk Anda.');
    }

    public function formReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.'])
                ->onlyInput('email');
        }

        return redirect()->route('login')->with('sukses', 'Kata sandi berhasil diubah. Silakan masuk.');
    }
}
