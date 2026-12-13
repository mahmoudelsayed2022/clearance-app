<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DepartmentItemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkflowConfigurationController;
use App\Http\Controllers\ClearanceRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentTaskController;
use App\Http\Controllers\IssueReviewController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ManagerApprovalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Login, logout and password reset routes come from Laravel Fortify.

// Language switch (works signed in or out).
Route::get('locale/{locale}', LocaleController::class)->name('locale.switch');

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');

    // In-app notifications (T15)
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Clearance requests (T08). Access is decided per action by ClearanceRequestPolicy.
    // Must come before the resource so "delete-all" is not read as a request id.
    Route::delete('requests/delete-all', [ClearanceRequestController::class, 'destroyAll'])->name('requests.destroy-all');
    Route::resource('requests', ClearanceRequestController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
        ->parameters(['requests' => 'request']);
    Route::post('requests/{request}/submit', [ClearanceRequestController::class, 'submit'])->name('requests.submit');
    Route::post('requests/{request}/cancel', [ClearanceRequestController::class, 'cancel'])->name('requests.cancel');
    Route::get('requests/{request}/print', [ClearanceRequestController::class, 'print'])->name('requests.print');
    Route::post('requests/{request}/manager-decision', [ClearanceRequestController::class, 'managerDecision'])->name('requests.manager-decision');

    // Reporting manager (T10)
    Route::get('manager/approvals', [ManagerApprovalController::class, 'index'])
        ->middleware('permission:manager.decide')
        ->name('manager.approvals.index');

    // Department clearance (T12)
    Route::middleware('permission:tasks.process')->group(function () {
        Route::get('tasks', [DepartmentTaskController::class, 'index'])->name('tasks.index');
        Route::post('tasks/{task}/submit', [DepartmentTaskController::class, 'submit'])->name('tasks.submit');
    });
    // Viewing a task is decided by the policy (HR/admin may open it too).
    Route::get('tasks/{task}', [DepartmentTaskController::class, 'show'])->name('tasks.show');

    // HR issue review (T13)
    Route::middleware('permission:issues.review')->group(function () {
        Route::get('issues', [IssueReviewController::class, 'index'])->name('issues.index');
        Route::get('issues/{review}', [IssueReviewController::class, 'show'])->name('issues.show');
        Route::post('issues/{review}/resolve', [IssueReviewController::class, 'resolve'])->name('issues.resolve');
        Route::post('issues/{review}/return', [IssueReviewController::class, 'return'])->name('issues.return');
    });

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

        Route::get('audit', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');

        Route::middleware('permission:workflow.configure')->group(function () {
            Route::get('workflow', [WorkflowConfigurationController::class, 'edit'])->name('workflow.index');
            Route::put('workflow', [WorkflowConfigurationController::class, 'update'])->name('workflow.update');
        });
    });

    require __DIR__.'/placeholders.php';
});
