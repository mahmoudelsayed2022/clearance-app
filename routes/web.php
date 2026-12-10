<?php

use App\Http\Controllers\ClearanceRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Login, logout and password reset routes come from Laravel Fortify.

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');

    // Clearance requests (T08). Access is decided per action by ClearanceRequestPolicy.
    Route::resource('requests', ClearanceRequestController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
        ->parameters(['requests' => 'request']);

    require __DIR__.'/placeholders.php';
});
