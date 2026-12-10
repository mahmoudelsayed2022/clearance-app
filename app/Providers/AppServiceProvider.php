<?php

namespace App\Providers;

use App\Support\Navigation;
use Illuminate\Pagination\Paginator;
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

        View::composer('layouts.partials.sidebar', function ($view) {
            $view->with('navigation', app(Navigation::class)->for(auth()->user()));
        });
    }
}
