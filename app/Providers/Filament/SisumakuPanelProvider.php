<?php

namespace App\Providers\Filament;

use App\Filament\Sisumaku\Pages\Dashboard;
use App\Http\Middleware\AuthenticateSisumaku;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Tables\Table;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class SisumakuPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        Table::configureUsing(function (Table $table): void {
            if (! $this->syncCarbonLocaleForCurrentPanel()) {
                return;
            }

            $table
                ->defaultDateDisplayFormat('j F Y')
                ->defaultDateTimeDisplayFormat('j F Y H.i')
                ->defaultTimeDisplayFormat('H.i');
        });

        Schema::configureUsing(function (Schema $schema): void {
            if (! $this->syncCarbonLocaleForCurrentPanel()) {
                return;
            }

            $schema
                ->defaultDateDisplayFormat('j F Y')
                ->defaultDateTimeDisplayFormat('j F Y H.i')
                ->defaultTimeDisplayFormat('H.i');
        });

        Event::listen(RequestHandled::class, function (): void {
            Carbon::setLocale(app()->getLocale());
        });
    }

    private function syncCarbonLocaleForCurrentPanel(): bool
    {
        $isSisumaku = Filament::getCurrentPanel()?->getId() === 'sisumaku';

        Carbon::setLocale($isSisumaku ? 'id' : app()->getLocale());

        return $isSisumaku;
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('sisumaku')
            ->path('sisumaku')
            ->login()
            ->databaseNotifications()
            ->brandName('Sisumaku')
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Sisumaku/Resources'), for: 'App\Filament\Sisumaku\Resources')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Sisumaku/Widgets'), for: 'App\Filament\Sisumaku\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                AuthenticateSisumaku::class,
            ], isPersistent: true);
    }
}
