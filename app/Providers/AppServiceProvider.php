<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('access-admin', fn (User $user) => $user->isAdmin());
        Gate::define('verify-payments', fn (User $user) => $user->isAdmin());

        View::composer('layouts.admin', function ($view) {
            $view->with('notifications', DB::table('admin_notifications')
                ->latest('id')->limit(10)->get(['message', 'created_at']));
        });
    }
}
