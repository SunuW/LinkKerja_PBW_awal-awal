<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LowonganResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_lowongan,
            'judul_posisi' => $this->judul_posisi,
            'bidang' => $this->bidang,
            'lokasi' => $this->lokasi,
            'tipe_kerja' => $this->tipe_kerja,
            'deskripsi' => $this->deskripsi,
            'kriteria' => $this->kriteria,
            'status' => $this->status,
            'perusahaan' => $this->whenLoaded('perusahaan', fn () => [
                'nama' => $this->perusahaan->nama_perusahaan,
                'lokasi' => $this->perusahaan->lokasi,
            ]),
            'dibuat_pada' => $this->created_at?->toIso8601String(),
        ];
    }
}
