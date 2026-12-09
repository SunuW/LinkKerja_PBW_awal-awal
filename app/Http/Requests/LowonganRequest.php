<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

// Dipakai bersama oleh controller web dan API agar aturan validasi tidak ditulis dua kali.
class LowonganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('kelola-lowongan');
    }

    public function rules(): array
    {
        return [
            'judul_posisi' => ['required', 'string', 'max:150'],
            'bidang' => ['required', 'string', 'max:100'],
            'lokasi' => ['required', 'string', 'max:150'],
            'tipe_kerja' => ['required', 'in:full_time,part_time,magang,kontrak'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'kriteria' => ['required', 'string', 'max:5000'],
        ];
    }
}
