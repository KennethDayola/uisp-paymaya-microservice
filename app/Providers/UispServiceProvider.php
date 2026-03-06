<?php

namespace App\Providers;

use App\Services\UispService;
use Illuminate\Support\ServiceProvider;

class UispServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(UispService::class, function ($app) {
            return new UispService(
                config('services.uisp.baseUrl'),
                apiKey: config('services.uisp.apikey')
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
