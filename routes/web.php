<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SimulatorController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

// Login pemilik toko
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Dashboard pemilik toko (wajib login)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/approvals/{approval}/approve', [DashboardController::class, 'approve'])->name('approvals.approve');
    Route::post('/approvals/{approval}/reject', [DashboardController::class, 'reject'])->name('approvals.reject');
    Route::get('/orders', [DashboardController::class, 'orders'])->name('orders.index');
    Route::get('/logs', [DashboardController::class, 'logs'])->name('logs.index');

    // Simulasi chat WhatsApp untuk demo
    Route::get('/simulator', [SimulatorController::class, 'index'])->name('simulator');
    Route::get('/simulator/messages', [SimulatorController::class, 'messages'])->name('simulator.messages');
    Route::post('/simulator/send', [SimulatorController::class, 'send'])->name('simulator.send');
    Route::post('/simulator/reset', [SimulatorController::class, 'reset'])->name('simulator.reset');
});