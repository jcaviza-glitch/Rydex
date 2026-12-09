<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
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
        // Catch N+1 queries during development and tests.
        Model::preventLazyLoading(! $this->app->isProduction());

        Paginator::defaultView('vendor.pagination.rydex');

        // Public booking form: 5 requests a minute per IP. Over the limit, errors/429 is shown.
        RateLimiter::for('public-booking', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
