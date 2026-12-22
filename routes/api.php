<?php

use App\Http\Controllers\Api\DatabaseSyncController;
use App\Http\Controllers\Api\SiskohatSyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Read-only Database Sync (Hosting -> Lokal) diproteksi API Key di header X-Sync-Api-Key + HTTPS
Route::prefix('system/db-sync')
    ->middleware('throttle:6,1')
    ->group(function () {
        Route::get('/ping', [DatabaseSyncController::class, 'ping']);
        Route::get('/dump', [DatabaseSyncController::class, 'dump']);
    });

// Sinkronisasi Otomatis dari Ekstensi Chrome SISKOHAT -> Mitigasi (default hanya localhost)
Route::prefix('siskohat-sync')
    ->middleware('throttle:60,1')
    ->group(function () {
        Route::get('/status', [SiskohatSyncController::class, 'status']);
        Route::post('/import-rows', [SiskohatSyncController::class, 'importRows']);
        Route::post('/import-file', [SiskohatSyncController::class, 'importFile']);
        Route::post('/run-mitigation', [SiskohatSyncController::class, 'runMitigation']);
    });
