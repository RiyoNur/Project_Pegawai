<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\ArsipController;
use Illuminate\Support\Facades\Route;

// API Routes (Session-based, under 'web' middleware group by default)
Route::prefix('api')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::apiResource('pegawai', PegawaiController::class);
    
    Route::get('/arsip', [ArsipController::class, 'index']);
    Route::post('/arsip/store', [ArsipController::class, 'store']);
    Route::post('/arsip/move-to-pengajuan', [ArsipController::class, 'moveToPengajuan']);
    Route::post('/arsip/move-to-tps', [ArsipController::class, 'moveToTPS']);
    Route::post('/arsip/move-to-pencacahan', [ArsipController::class, 'moveToPencacahan']);
    Route::post('/arsip/process-pencacahan', [ArsipController::class, 'processPencacahan']);
    Route::post('/arsip/update-status-pengajuan', [ArsipController::class, 'updateStatusPengajuan']);
    Route::post('/arsip/return', [ArsipController::class, 'returnArsip']);
});

// Wildcard fallback route to serve the React SPA for any client routes
Route::get('/{any?}', function () {
    return view('app');
})->where('any', '.*');
