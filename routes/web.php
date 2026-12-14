<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// ---- Publik: siswa / orang tua ----
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/ajukan', [PublicController::class, 'create'])->name('public.create');
Route::post('/ajukan', [PublicController::class, 'store'])->name('public.store')->middleware('throttle:10,1');
Route::get('/status', [PublicController::class, 'statusForm'])->name('public.status');
Route::post('/status', [PublicController::class, 'statusCheck'])->name('public.status.check')->middleware('throttle:20,1');
Route::get('/status/{kode}', [PublicController::class, 'statusShow'])->name('public.status.show');
Route::get('/status/{kode}/perbaiki', [PublicController::class, 'edit'])->name('public.edit');
Route::put('/status/{kode}/perbaiki', [PublicController::class, 'update'])->name('public.update');

// ---- Autentikasi petugas ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ---- Petugas (operator & asesor) ----
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/pengajuan', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/pengajuan/export', [ApplicationController::class, 'export'])->name('applications.export');

    Route::middleware('role:operator')->group(function () {
        Route::get('/pengajuan/baru', [ApplicationController::class, 'create'])->name('applications.create');
        Route::post('/pengajuan', [ApplicationController::class, 'store'])->name('applications.store');
        Route::get('/pengajuan/{application}/edit', [ApplicationController::class, 'edit'])->name('applications.edit');
        Route::put('/pengajuan/{application}', [ApplicationController::class, 'update'])->name('applications.update');
        Route::post('/pengajuan/{application}/verifikasi', [ApplicationController::class, 'verify'])->name('applications.verify');

        Route::get('/import', [ImportController::class, 'create'])->name('import.create');
        Route::post('/import', [ImportController::class, 'store'])->name('import.store');
        Route::get('/import/template', [ImportController::class, 'template'])->name('import.template');
    });

    Route::middleware('role:asesor')->group(function () {
        Route::post('/pengajuan/{application}/penilaian', [ApplicationController::class, 'assess'])->name('applications.assess');
        Route::post('/pengajuan/{application}/survei', [ApplicationController::class, 'survey'])->name('applications.survey');
    });

    Route::get('/pengajuan/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::get('/pengajuan/{application}/dokumen/{jenis}', [ApplicationController::class, 'document'])->name('applications.document');
});
