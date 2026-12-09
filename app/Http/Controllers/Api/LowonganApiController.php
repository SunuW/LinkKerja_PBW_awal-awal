<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LowonganRequest;
use App\Http\Resources\LowonganResource;
use App\Models\Lowongan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LowonganApiController extends Controller
{
    // GET /api/lowongan?kata_kunci=&lokasi=&bidang=  (publik, dengan paginasi)
    public function index(Request $request)
    {
        $lowongan = Lowongan::where('status', 'aktif')
            ->filter($request->only('kata_kunci', 'lokasi', 'bidang'))
            ->with('perusahaan')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return LowonganResource::collection($lowongan);
    }

    // GET /api/lowongan/{id}  (publik, hanya lowongan aktif)
    public function show(Lowongan $lowongan): LowonganResource
    {
        abort_unless($lowongan->status === 'aktif', 404);

        return new LowonganResource($lowongan->load('perusahaan'));
    }

    // POST /api/lowongan  (perekrut)
    public function store(LowonganRequest $request): JsonResponse
    {
        $lowongan = Lowongan::create($request->validated() + [
            'id_perusahaan' => $request->user()->perusahaan->id_perusahaan,
            'status' => 'aktif',
        ]);

        return (new LowonganResource($lowongan->load('perusahaan')))
            ->response()
            ->setStatusCode(201);
    }

    // PUT /api/lowongan/{id}  (perekrut pemilik)
    public function update(LowonganRequest $request, Lowongan $lowongan): LowonganResource
    {
        Gate::authorize('update', $lowongan);
        $lowongan->update($request->validated());

        return new LowonganResource($lowongan->load('perusahaan'));
    }

    // DELETE /api/lowongan/{id}  (perekrut pemilik)
    public function destroy(Lowongan $lowongan): JsonResponse
    {
        Gate::authorize('delete', $lowongan);
        $lowongan->delete();

        return response()->json(['message' => 'Lowongan dihapus.']);
    }
}
