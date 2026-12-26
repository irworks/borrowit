<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // one instance per request, so periods and closed days are only loaded once
        $this->app->scoped(\App\Services\OpeningHoursService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment(['production', 'stage'])) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();
    }
}
