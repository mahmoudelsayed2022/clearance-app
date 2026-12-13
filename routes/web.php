<?php

use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DepartmentItemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkflowConfigurationController;
use App\Http\Controllers\ClearanceRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ManagerApprovalController;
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
    Route::post('requests/{request}/submit', [ClearanceRequestController::class, 'submit'])->name('requests.submit');
    Route::get('requests/{request}/print', [ClearanceRequestController::class, 'print'])->name('requests.print');
    Route::post('requests/{request}/manager-decision', [ClearanceRequestController::class, 'managerDecision'])->name('requests.manager-decision');

    // Reporting manager (T10)
    Route::get('manager/approvals', [ManagerApprovalController::class, 'index'])
        ->middleware('permission:manager.decide')
        ->name('manager.approvals.index');

    // Administration
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:users.manage')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        });

        Route::middleware('permission:departments.manage')->group(function () {
            Route::resource('departments', DepartmentController::class)->except(['show', 'destroy']);
            Route::patch('departments/{department}/toggle-active', [DepartmentController::class, 'toggleActive'])->name('departments.toggle-active');
        });

        Route::middleware('permission:items.manage')->prefix('departments/{department}/items')->name('departments.items.')->group(function () {
            Route::post('/', [DepartmentItemController::class, 'store'])->name('store');
            Route::put('{item}', [DepartmentItemController::class, 'update'])->name('update');
            Route::patch('{item}/toggle-active', [DepartmentItemController::class, 'toggleActive'])->name('toggle-active');
            Route::post('reorder', [DepartmentItemController::class, 'reorder'])->name('reorder');
        });

        Route::middleware('permission:workflow.configure')->group(function () {
            Route::get('workflow', [WorkflowConfigurationController::class, 'edit'])->name('workflow.index');
            Route::put('workflow', [WorkflowConfigurationController::class, 'update'])->name('workflow.update');
        });
    });

    require __DIR__.'/placeholders.php';
});
