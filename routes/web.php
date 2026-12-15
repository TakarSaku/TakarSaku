<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PendapatanBulananController;
use App\Http\Controllers\PosUangSakuController;
use App\Http\Controllers\ReportPdfController;
use App\Http\Controllers\ThemePreferenceController;
use App\Http\Controllers\TransaksiPosController;
use Illuminate\Support\Facades\Route;

// Endpoint sinkronisasi tema (guest maupun authenticated)
Route::patch('/preferences/theme', [ThemePreferenceController::class, 'update'])
    ->name('preferences.theme');

// Rute khusus tamu (belum login)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

// Rute khusus pengguna terautentikasi
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Dashboard 2 Tab (Ringkasan & Rincian) + Filter Tahun/Bulan
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Export Laporan PDF Sesuai Filter Aktif
    Route::get('/laporan/pdf', [ReportPdfController::class, 'export'])->name('laporan.pdf');

    // Plafon Pendapatan Bulanan per User
    Route::prefix('pendapatan')->name('pendapatan.')->group(function (): void {
        Route::post('/', [PendapatanBulananController::class, 'upsert'])->name('upsert');
        Route::delete('/{pendapatan}', [PendapatanBulananController::class, 'destroy'])
            ->whereNumber('pendapatan')
            ->name('destroy');
    });

    // CRUD Pos Pengeluaran per User & Salin Bulan Lalu
    Route::prefix('pos')->name('pos.')->group(function (): void {
        Route::post('/copy-previous', [PosUangSakuController::class, 'copyPrevious'])->name('copy-previous');
        Route::get('/create', [PosUangSakuController::class, 'create'])->name('create');
        Route::post('/', [PosUangSakuController::class, 'store'])->name('store');
        Route::get('/{pos}/edit', [PosUangSakuController::class, 'edit'])
            ->whereNumber('pos')
            ->name('edit');
        Route::match(['put', 'patch'], '/{pos}', [PosUangSakuController::class, 'update'])
            ->whereNumber('pos')
            ->name('update');
        Route::delete('/{pos}', [PosUangSakuController::class, 'destroy'])
            ->whereNumber('pos')
            ->name('destroy');
    });

    // Catat Pengeluaran Cepat & Riwayat Transaksi
    Route::prefix('transaksi')->name('transaksi.')->group(function (): void {
        Route::get('/', [TransaksiPosController::class, 'index'])->name('index');
        Route::post('/', [TransaksiPosController::class, 'store'])->name('store');
        Route::delete('/{transaksi}', [TransaksiPosController::class, 'destroy'])
            ->whereNumber('transaksi')
            ->name('destroy');
    });
});