<?php

use App\Http\Controllers\Akun\PasswordController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Files\PrivateFileDownloadController;
use App\Http\Controllers\Pengurus\AccountController;
use App\Http\Controllers\Pengurus\AuditLogController;
use App\Http\Controllers\Pengurus\RoleController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'pengurus.idle'])->group(function (): void {
    Route::get('/akun/kata-sandi', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/akun/kata-sandi', [PasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'pengurus.idle', 'password.changed'])->group(function (): void {
    Route::redirect('/', '/dashboard')->name('home');
    Route::inertia('/dashboard', 'Dashboard')->name('dashboard');

    Route::get('/files/{module}/{publicId}', PrivateFileDownloadController::class)
        ->where('module', '[a-z0-9_-]+')
        ->where('publicId', '[A-Za-z0-9_-]+')
        ->name('files.show');

    Route::prefix('/pengurus/akun')->name('pengurus.akun.')->group(function (): void {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::patch('/{user}', [AccountController::class, 'update'])->name('update');
        Route::post('/{user}/reset-sandi', [AccountController::class, 'resetPassword'])->name('reset-password');
    });

    Route::prefix('/pengurus/peran')->name('pengurus.peran.')->group(function (): void {
        Route::put('/{user}', [RoleController::class, 'update'])->name('update');
        Route::post('/serah-ketua', [RoleController::class, 'handOverKetua'])->name('handover-ketua');
    });

    Route::get('/pengurus/audit', [AuditLogController::class, 'index'])
        ->middleware('can:view-audit-logs')
        ->name('pengurus.audit.index');
});
