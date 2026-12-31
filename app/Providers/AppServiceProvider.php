<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\StudioPolicy;
use App\Services\StudioRecords;
use Illuminate\Support\Facades\Gate;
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
        foreach (StudioRecords::SECTIONS as $class) {
            Gate::policy($class, StudioPolicy::class);
        }
        Gate::define('studio', fn (User $user) => $user->isStudio());
        Gate::define('customer', fn (User $user) => ! $user->isStudio());
    }
}
