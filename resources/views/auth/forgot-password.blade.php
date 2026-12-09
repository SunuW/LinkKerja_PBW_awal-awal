@extends('layouts.guest')

@section('judul', 'Lupa Kata Sandi')

@section('hero')
    <h2>Lupa kata sandi?</h2>
    <p>Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
@endsection

@section('konten')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Kirim Tautan Atur Ulang</button>
        <p style="font-size:0.85rem; margin-top:12px;"><a href="{{ route('login') }}">← Kembali ke halaman masuk</a></p>
    </form>
@endsection
