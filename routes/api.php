<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\LowonganApiController;
use Illuminate\Support\Facades\Route;

// Cek status API
Route::get('/status', [AuthApiController::class, 'status']);

// Autentikasi token (Sanctum), dibatasi 5 percobaan per menit per IP
Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:5,1');

// Lowongan: baca (publik)
Route::get('/lowongan', [LowonganApiController::class, 'index']);
Route::get('/lowongan/{lowongan}', [LowonganApiController::class, 'show']);

// Butuh token Sanctum
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/me', [AuthApiController::class, 'me']);
    Route::post('/logout', [AuthApiController::class, 'logout']);

    // Lowongan: tulis (hanya perekrut pemilik; dicek LowonganRequest dan LowonganPolicy)
    Route::post('/lowongan', [LowonganApiController::class, 'store']);
    Route::put('/lowongan/{lowongan}', [LowonganApiController::class, 'update']);
    Route::delete('/lowongan/{lowongan}', [LowonganApiController::class, 'destroy']);
});