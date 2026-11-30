<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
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

        // Guard member terpisah dari default web; Gate ini menjamin aksi Livewire member tetap terotorisasi (K1).
        Gate::define('access-member-area', function (?Authenticatable $actor): bool {
            return $actor instanceof Member && ! Auth::guard('web')->check();
        });

        Gate::define('access-cashier-area', function (?Authenticatable $actor): bool {
            return $actor instanceof User && $actor->is_active && $actor->role === Role::Kasir;
        });

        Gate::define('access-owner-area', function (?Authenticatable $actor): bool {
            return $actor instanceof User && $actor->is_active && $actor->role === Role::Pemilik;
        });
    }
}
