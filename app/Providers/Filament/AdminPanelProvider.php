<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\ArchiveStatsOverview;
use App\Filament\Widgets\UrgentLoansTableWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Archivo Histórico Universitario')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('images/favicon.svg'))
            ->login()
            ->profile(isSimple: false)
            ->spa(hasPrefetching: true)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->breadcrumbs(false)
            ->renderHook(
                'panels::styles.after',
                fn (): string => '<style>@media (min-width: 1024px) { html { font-size: 14px; } } .fi-ta-header-ctn { display: flex; flex-direction: column; } .fi-ta-header-toolbar { order: 1; } .fi-ta-filters-above-content-ctn { order: 2; border-top: 1px solid rgba(148, 163, 184, 0.2); } .fi-resource-list-records-page .fi-tabs:not(.fi-contained) { margin-inline: 0; width: fit-content; }</style>',
            )
            ->colors([
                'primary' => Color::hex('#1E3A5F'),
                'gray' => Color::Slate,
                'success' => Color::Emerald,
                'danger' => Color::Rose,
                'warning' => Color::Amber,
                'info' => Color::Indigo,
            ])
            ->navigationGroups([
                NavigationGroup::make('Operación Diaria')
                    ->collapsed(false),
                NavigationGroup::make('Estructura Física')
                    ->collapsed(false),
                NavigationGroup::make('Configuración TRD')
                    ->collapsed(true),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                ArchiveStatsOverview::class,
                UrgentLoansTableWidget::class,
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
