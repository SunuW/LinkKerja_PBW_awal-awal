<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

// Fungsi 4: verifikasi email sebelum akses penuh diberikan
class EmailVerificationController extends Controller
{
    public function notice(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->halamanUtama($request);
        }

        return view('auth.verify-email');
    }

    // Tautan bertanda tangan (signed URL) yang dikirim lewat email
    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return $this->halamanUtama($request)->with('sukses', 'Email berhasil diverifikasi.');
    }

    public function send(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->halamanUtama($request);
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('sukses', 'Tautan verifikasi baru sudah dikirim ke email Anda.');
    }

    private function halamanUtama(Request $request)
    {
        return $request->user()->isPerekrut()
            ? redirect()->route('perekrut.dashboard')
            : redirect()->route('pencari.beranda');
    }
}
