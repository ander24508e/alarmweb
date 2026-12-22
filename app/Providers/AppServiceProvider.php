<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Support\AdminNavigation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('layouts.admin', function ($view): void {
            $view->with('adminNav', AdminNavigation::build(request()));
        });
    }
}
