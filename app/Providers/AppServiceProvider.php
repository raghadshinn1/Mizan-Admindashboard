<?php

namespace App\Providers;

use App\Models\CompanyApplication;
use Illuminate\Support\ServiceProvider;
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
        View::composer('partials.sidebar', function ($view): void {
            $pendingApplicationCount = auth()->user()?->role === 'owner'
                ? CompanyApplication::query()->where('status', 'pending')->count()
                : 0;

            $view->with('pendingApplicationCount', $pendingApplicationCount);
        });
    }
}
