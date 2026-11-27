<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Query tersembunyi lewat relasi (N+1) langsung gagal di lokal agar ketahuan sebelum produksi.
        Model::preventLazyLoading(! app()->isProduction());
    }
}
