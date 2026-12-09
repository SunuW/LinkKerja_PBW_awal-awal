@extends('layouts.guest')

@section('judul', 'Verifikasi Email')

@section('hero')
    <h2>Satu langkah lagi.</h2>
    <p>Kami perlu memastikan alamat email Anda benar-benar milik Anda sebelum akun dapat dipakai sepenuhnya.</p>
@endsection

@section('konten')
    <p style="margin-top:0;">Kami sudah mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Klik tautan di email tersebut untuk melanjutkan.</p>

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Kirim Ulang Email Verifikasi</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" style="margin-top:10px;">
        @csrf
        <button type="submit" class="btn btn-outline" style="width:100%; justify-content:center;">Keluar</button>
    </form>
@endsection
