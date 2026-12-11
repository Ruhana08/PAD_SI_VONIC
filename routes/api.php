<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PollingController;
use App\Http\Controllers\Api\NotifikasiController;

Route::post('/login', [AuthController::class, 'loginUser']);

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');
    
// Route publik
Route::get('/polling', [PollingController::class, 'index']);
Route::get('/polling/{id}/pilihan', [PollingController::class, 'pilihan']);
Route::get('/polling/{id}/hasil', [PollingController::class, 'hasil']);
Route::get('/polling/{id}', [PollingController::class, 'show']);

// Route yang membutuhkan autentikasi
Route::middleware(['auth:sanctum', \App\Http\Middleware\EnsureUserAktif::class])->group(function () {

    // User
    Route::post('/polling/{id}/vote', [PollingController::class, 'vote']);
    Route::get('/riwayat-voting', [PollingController::class, 'riwayat']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);

    // Notifikasi (User & Admin)
    Route::get('/notifikasi', [NotifikasiController::class, 'index']);
    Route::post('/notifikasi/read-all', [NotifikasiController::class, 'markReadAll']);
    Route::post('/notifikasi/bulk-delete', [NotifikasiController::class, 'bulkDelete']);
    Route::delete('/notifikasi', [NotifikasiController::class, 'destroyAll']);
    Route::post('/notifikasi/{id}/read', [NotifikasiController::class, 'markRead']);
    Route::delete('/notifikasi/{id}', [NotifikasiController::class, 'destroy']);
});
