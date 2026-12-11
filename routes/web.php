<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\QuotaController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SimulatorController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman toko untuk pembeli (tanpa login)
|--------------------------------------------------------------------------
*/

Route::get('/', [StoreController::class, 'index'])->name('store');
Route::redirect('/toko', '/');

/*
|--------------------------------------------------------------------------
| Login (hanya untuk yang belum masuk)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');

    // Maksimal 5 percobaan login per menit dari satu alamat
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');
});

/*
|--------------------------------------------------------------------------
| Dashboard pemilik toko (wajib login)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Beranda dan persetujuan
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::match(['post', 'patch'], '/approvals/{approval}/approve', [DashboardController::class, 'approve'])
        ->name('approvals.approve');
    Route::match(['post', 'patch'], '/approvals/{approval}/reject', [DashboardController::class, 'reject'])
        ->name('approvals.reject');

    // Pesanan
    Route::get('/orders', [DashboardController::class, 'orders'])->name('orders.index');
    Route::patch('/orders/{order}/status', [DashboardController::class, 'updateStatus'])->name('orders.status');

    // Log aktivitas agen
    Route::get('/logs', [DashboardController::class, 'logs'])->name('logs.index');

    // Jadwal produksi
    Route::get('/production', [ProductionController::class, 'index'])->name('production.index');

    // Menu
    Route::match(['post', 'patch'], '/menus/{menu}/toggle', [MenuController::class, 'toggle'])
        ->name('menus.toggle');
    Route::resource('menus', MenuController::class)->except(['show']);

    // Kuota harian
    Route::get('/quotas', [QuotaController::class, 'index'])->name('quotas.index');
    Route::post('/quotas/generate', [QuotaController::class, 'generate'])->name('quotas.generate');
    Route::put('/quotas/{date}', [QuotaController::class, 'update'])->name('quotas.update');

    // Pengaturan toko
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::match(['post', 'put'], '/settings', [SettingController::class, 'update'])->name('settings.update');

    // Simulasi chat WhatsApp
    Route::get('/simulator', [SimulatorController::class, 'index'])->name('simulator');
    Route::get('/simulator/messages', [SimulatorController::class, 'messages'])->name('simulator.messages');
    Route::post('/simulator/send', [SimulatorController::class, 'send'])->name('simulator.send');
    Route::post('/simulator/reset', [SimulatorController::class, 'reset'])->name('simulator.reset');
});