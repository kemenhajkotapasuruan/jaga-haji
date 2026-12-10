<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\PublicStatusController;
use App\Http\Controllers\ReportExportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');

// Portal Publik Cek Status Mandiri Jamaah (tanpa login, dilindungi rate limiter)
Route::get('/cek-status', [PublicStatusController::class, 'index'])->name('public.cek-status');
Route::post('/cek-status', [PublicStatusController::class, 'check'])
    ->middleware('throttle:20,1')
    ->name('public.cek-status.check');

Route::middleware('auth')->group(function () {
    Route::get('/reports/export/{type}/{format}', [ReportExportController::class, 'export'])
        ->name('reports.export');

    Route::get('/reports/kloter/{kloter}/{format}', [ReportExportController::class, 'kloterManifest'])
        ->name('reports.kloter.manifest');

    Route::get('/private/files/{file}', [PrivateFileController::class, 'show'])
        ->middleware('signed')
        ->name('private.files.show');
});
