<?php

namespace App\Http\Controllers;

use App\Http\Requests\LowonganRequest;
use App\Models\Lowongan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class LowonganController extends Controller
{
    // ---------- Sisi Perekrut ----------

    // Manajemen Lowongan (KF-07)
    public function index()
    {
        $lowongan = Auth::user()->perusahaan->lowongan()->latest()->get();

        return view('perekrut.lowongan.index', compact('lowongan'));
    }

    // Form Publikasi Lowongan (UC-05)
    public function create()
    {
        Gate::authorize('create', Lowongan::class);

        return view('perekrut.lowongan.create');
    }

    public function store(LowonganRequest $request)
    {
        Gate::authorize('create', Lowongan::class);

        Lowongan::create($request->validated() + [
            'id_perusahaan' => Auth::user()->perusahaan->id_perusahaan,
        ]);

        return redirect()->route('perekrut.lowongan.index')->with('sukses', 'Lowongan berhasil dipublikasikan.');
    }

    public function edit(Lowongan $lowongan)
    {
        Gate::authorize('update', $lowongan);

        return view('perekrut.lowongan.edit', compact('lowongan'));
    }

    public function update(LowonganRequest $request, Lowongan $lowongan)
    {
        Gate::authorize('update', $lowongan);
        $lowongan->update($request->validated());

        return redirect()->route('perekrut.lowongan.index')->with('sukses', 'Lowongan berhasil diperbarui.');
    }

    public function toggleStatus(Lowongan $lowongan)
    {
        Gate::authorize('update', $lowongan);
        $lowongan->update(['status' => $lowongan->status === 'aktif' ? 'nonaktif' : 'aktif']);

        return back()->with('sukses', 'Status lowongan diperbarui.');
    }

    public function destroy(Lowongan $lowongan)
    {
        Gate::authorize('delete', $lowongan);
        $lowongan->delete();

        return back()->with('sukses', 'Lowongan dihapus.');
    }

    // ---------- Sisi Pencari Kerja ----------

    // Cari Lowongan dengan filter (KF-03, UC-03)
    public function cari(Request $request)
    {
        $lowongan = Lowongan::where('status', 'aktif')
            ->filter($request->only('kata_kunci', 'lokasi', 'bidang'))
            ->with('perusahaan')
            ->latest()
            ->get();

        return view('pencari.cari', compact('lowongan'));
    }

    // Detail Lowongan (UC-04)
    public function show(Lowongan $lowongan)
    {
        Gate::authorize('view', $lowongan);

        return view('pencari.detail', compact('lowongan'));
    }
}
