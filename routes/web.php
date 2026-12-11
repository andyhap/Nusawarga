<?php

use App\Http\Controllers\Files\PrivateFileDownloadController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::get('/files/{module}/{publicId}', PrivateFileDownloadController::class)
        ->where('module', '[a-z0-9_-]+')
        ->where('publicId', '[A-Za-z0-9_-]+')
        ->name('files.show');
});

require __DIR__.'/settings.php';
