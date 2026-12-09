# LinkKerja

Platform yang menghubungkan **pencari kerja** dengan **perekrut**, dibangun dengan **Laravel 13** untuk mata kuliah Pemrograman Berbasis Web (Politeknik Negeri Madiun, TRPL 2B). Dirancang dari dokumen SKPL dan DPPL kelompok MacOS.

| Peran dalam tim | Nama |
|---|---|
| Project Manager | Nabil Sunu Widyadhana |
| Frontend | Lathifah Widya Zahra |
| Backend | Sandya Yudha |

## Fitur

**Pencari kerja:** cari lowongan dengan filter, rekomendasi di beranda, melamar dengan unggah dokumen (PDF/JPG), memantau status lamaran, mengelola profil, riwayat pendidikan, dan dokumen.

**Perekrut:** profil perusahaan, CRUD lowongan (publikasi, ubah, nonaktifkan, hapus), melihat kandidat dengan filter, menerima/menolak lamaran, membuka dokumen pelamar.

**REST API (JSON, token Sanctum):** lihat bagian [REST API](#rest-api).

### Paket autentikasi (enam fungsi)

| # | Fungsi | Implementasi |
|---|---|---|
| 1 | Registrasi pengguna | `AuthController@register`: validasi, kata sandi di-hash (bcrypt), aturan kata sandi kuat (min. 10 karakter, huruf besar-kecil, angka); pendaftaran perekrut butuh kode undangan (`KODE_PEREKRUT`) |
| 2 | Masuk dan keluar | `AuthController@login/logout`: session diregenerasi saat masuk, dihapus saat keluar, pesan galat tidak membocorkan email terdaftar |
| 3 | Atur ulang kata sandi | `PasswordResetController`: tautan ke email, berlaku 30 menit, sekali pakai, respons seragam agar email tidak bisa ditebak |
| 4 | Verifikasi email | `EmailVerificationController` + middleware `verified`: akses penuh baru diberikan setelah tautan bertanda tangan di email dibuka |
| 5 | Pembatasan percobaan | 5 kali gagal masuk per kombinasi email dan IP mengunci akun 60 detik; `throttle` pada login, registrasi, atur ulang, kirim ulang verifikasi, dan login API |
| 6 | Pemeriksaan kewenangan | Middleware `role`, Gate (`kelola-lowongan`, `melamar`), dan Policy (`LowonganPolicy`, `LamaranPolicy`, `DokumenPolicy`) |

## Akun uji (hasil seeder, sudah terverifikasi)

| Peran | Email | Kata sandi |
|---|---|---|
| Perekrut (admin) | `admin@linkkerja.test` | `password123` |
| Pencari kerja (user) | `user@linkkerja.test` | `password123` |

## Menjalankan di komputer sendiri

Kebutuhan: PHP 8.4.1 atau lebih baru (disyaratkan `composer.lock`), Composer, MySQL/MariaDB.

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
# isi DB_* dan KODE_PEREKRUT di .env, lalu:
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Email (verifikasi dan atur ulang kata sandi) memakai `MAIL_MAILER=log` secara bawaan: isi email, termasuk tautannya, ditulis ke `storage/logs/laravel.log`. Untuk server publik, isi pengaturan SMTP di `.env`.

Akun lama di database yang belum terverifikasi: jalankan `php artisan db:seed` (akun seeder otomatis terverifikasi).

## Pengujian otomatis

```bash
php artisan test
```

47 tes (231 asersi) mencakup keenam fungsi autentikasi, otorisasi, REST API, dan pengamanan. Tes memakai SQLite di memori sehingga tidak menyentuh database `.env` Anda.

## REST API

Basis URL: `/api`. Format respons JSON.

| Metode | Endpoint | Akses | Keterangan |
|---|---|---|---|
| GET | `/api/status` | publik | cek API |
| POST | `/api/login` | publik, 5/menit | mengembalikan token Sanctum |
| GET | `/api/lowongan` | publik | daftar lowongan aktif, paginasi, filter `kata_kunci`, `lokasi`, `bidang` |
| GET | `/api/lowongan/{id}` | publik | detail lowongan aktif |
| GET | `/api/me` | token | profil pengguna |
| POST | `/api/logout` | token | mencabut token |
| POST | `/api/lowongan` | token perekrut | buat lowongan (201) |
| PUT | `/api/lowongan/{id}` | token perekrut pemilik | ubah lowongan |
| DELETE | `/api/lowongan/{id}` | token perekrut pemilik | hapus lowongan |

```bash
curl -X POST http://localhost:8000/api/login -H "Accept: application/json" \
  -d "email=admin@linkkerja.test" -d "password=password123"

curl http://localhost:8000/api/lowongan?lokasi=Madiun -H "Accept: application/json"

curl -X POST http://localhost:8000/api/lowongan -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d "judul_posisi=Data Analyst" -d "bidang=Teknologi Informasi" -d "lokasi=Madiun" \
  -d "tipe_kerja=magang" -d "deskripsi=Mengolah data" -d "kriteria=Paham SQL"
```

Kesalahan validasi menghasilkan `422` dengan daftar galat per kolom; tanpa token `401`; bukan pemilik `403`.

## Keamanan

- Header: `Content-Security-Policy` (tanpa JavaScript inline), `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cache-Control: no-store` pada halaman setelah login (`SecurityHeaders`).
- Dokumen unggahan disimpan di disk privat (`storage/app/private`) dan hanya dibuka lewat `DokumenController` setelah lolos `DokumenPolicy`.
- Unggahan dibatasi PDF/JPG maksimal 2 MB, divalidasi dari isi file dan ekstensinya.
- Query lewat Eloquent (parameter terikat), keluaran Blade di-escape, semua formulir memakai token CSRF.
- Rincian dan pemetaan OWASP ada di dokumen Analisa Keamanan.

## Struktur singkat

```
app/Http/Controllers      Auth, PasswordReset, EmailVerification, Dashboard, Lowongan, Lamaran, Profil, Dokumen, Api/*
app/Http/Middleware       EnsureUserHasRole, SecurityHeaders
app/Http/Requests         LowonganRequest (dipakai web dan API)
app/Http/Resources        LowonganResource (format JSON)
app/Policies              LowonganPolicy, LamaranPolicy, DokumenPolicy
app/Models                User, Lowongan, Lamaran, Perusahaan, ProfilPencariKerja, Dokumen, ...
routes/web.php, api.php   route aplikasi dan REST API
resources/views           Blade: auth, perekrut, pencari, emails
tests/Feature             Autentikasi, Otorisasi, Api, Keamanan
```
