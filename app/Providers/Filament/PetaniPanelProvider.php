<?php

namespace App\Providers\Filament;

use App\Filament\Auth\LoginUsername;
use App\Filament\Auth\RegisterPetani;
use App\Filament\Petani\Pages\Beranda;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PetaniPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('petani')
            ->path('petani')
            ->login(LoginUsername::class)
            ->registration(RegisterPetani::class)
            ->databaseNotifications()
            ->brandName('Pupuk Subsidi')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Petani/Resources'), for: 'App\Filament\Petani\Resources')
            ->discoverPages(in: app_path('Filament/Petani/Pages'), for: 'App\Filament\Petani\Pages')
            ->pages([
                Beranda::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Petani/Widgets'), for: 'App\Filament\Petani\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
