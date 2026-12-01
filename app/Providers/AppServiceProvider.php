<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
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
        User::observe(UserObserver::class);
        View::composer('components.app-layout', function (\Illuminate\View\View $view): void {
            $user = auth()->user();
            $view->with('unreadNotificationCount', $user?->unreadNotifications()->count() ?? 0);
        });
    }
}
