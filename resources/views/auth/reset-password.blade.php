@extends('layouts.guest')

@section('judul', 'Atur Ulang Kata Sandi')

@section('hero')
    <h2>Buat kata sandi baru.</h2>
    <p>Tautan dari email hanya berlaku sementara. Gunakan kata sandi yang kuat dan belum pernah dipakai di tempat lain.</p>
@endsection

@section('konten')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $email) }}" required>
        </div>
        <div class="field">
            <label>Kata sandi baru</label>
            <input type="password" name="password" placeholder="Minimal 10 karakter, huruf besar, huruf kecil, angka" required autofocus>
        </div>
        <div class="field">
            <label>Ulangi kata sandi baru</label>
            <input type="password" name="password_confirmation" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Simpan Kata Sandi Baru</button>
    </form>
@endsection
