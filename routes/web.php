<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TradeController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

// Sudah login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/', 'home')->name('dashboard');

    // Semua role
    Route::get('/data', [TradeController::class, 'index'])->name('data.index');

    // Riwayat hanya untuk pengelola
    Route::get('/data/{record}/riwayat', [TradeController::class, 'history'])
        ->middleware(EnsureRole::class.':operator,verifikator')->name('data.history');

    // Khusus Operator
    Route::middleware(EnsureRole::class.':operator')->group(function () {
        Route::get('/operator/input', [TradeController::class, 'create'])->name('operator.input');
        Route::post('/operator/input', [TradeController::class, 'store'])->name('operator.store');
        Route::get('/operator/revisi/{record}', [TradeController::class, 'edit'])->name('operator.edit');
        Route::post('/operator/revisi/{record}', [TradeController::class, 'update'])->name('operator.update');
        Route::get('/operator/ajuan', [TradeController::class, 'submissions'])->name('operator.submissions');
    });

    // Khusus Verifikator
    Route::middleware(EnsureRole::class.':verifikator')->group(function () {
        Route::get('/verifikator/antrian', [TradeController::class, 'queue'])->name('verifikator.queue');
        Route::post('/verifikator/{version}/setujui', [TradeController::class, 'approve'])->name('verifikator.approve');
        Route::post('/verifikator/{version}/tolak', [TradeController::class, 'reject'])->name('verifikator.reject');
    });
});
