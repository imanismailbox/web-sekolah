<?php

namespace App\Providers;

use App\Policies\ExportPolicy;
use App\View\Composers\PublicLayoutComposer;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Actions\Exports\Models\Export;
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
        FilamentShield::enforcePolicies();

        Gate::policy(Export::class, ExportPolicy::class);

        View::composer('components.public-layout', PublicLayoutComposer::class);
    }
}
