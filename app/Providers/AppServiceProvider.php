<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Support\AdminNavigation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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

        // La cuenta fija tiene acceso total aunque se editen los roles.
        Gate::before(fn ($user) => $user->isOwner() ? true : null);

        View::composer('layouts.admin', function ($view): void {
            $view->with('adminNav', AdminNavigation::build(request()));
        });
    }
}
