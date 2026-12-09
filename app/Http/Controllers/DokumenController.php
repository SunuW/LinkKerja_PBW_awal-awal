<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

// Dokumen disimpan di disk privat (storage/app/private), bukan di folder publik,
// sehingga hanya bisa dibuka lewat controller ini setelah lolos pemeriksaan Policy.
class DokumenController extends Controller
{
    public function unduh(Dokumen $dokumen)
    {
        Gate::authorize('view', $dokumen);

        abort_unless(Storage::disk('local')->exists($dokumen->path_file), 404);

        $ekstensi = pathinfo($dokumen->path_file, PATHINFO_EXTENSION);

        return Storage::disk('local')->response(
            $dokumen->path_file,
            'dokumen-' . $dokumen->id_dokumen . '.' . $ekstensi,
            ['X-Content-Type-Options' => 'nosniff']
        );
    }
}
