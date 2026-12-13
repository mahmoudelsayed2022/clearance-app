<?php

namespace App\Providers;

use App\Models\ClearanceIssueReview;
use App\Models\ClearanceWorkflowTask;
use App\Support\Navigation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Navigation::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Route::model('task', ClearanceWorkflowTask::class);
        Route::model('review', ClearanceIssueReview::class);

        View::composer('layouts.partials.topbar', function ($view) {
            $user = auth()->user();
            $view->with([
                'unreadCount' => $user ? $user->unreadNotifications()->count() : 0,
                'latestNotifications' => $user ? $user->notifications()->limit(6)->get() : collect(),
            ]);
        });

        View::composer('layouts.partials.sidebar', function ($view) {
            $view->with('navigation', app(Navigation::class)->for(auth()->user()));
        });
    }
}
