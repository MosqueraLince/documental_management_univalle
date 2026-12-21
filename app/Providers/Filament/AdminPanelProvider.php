<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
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
use Filament\View\PanelsRenderHook;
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
            ->brandName('Archivo Histórico · Universidad del valle - Buenaventura')
            ->brandLogo(asset('images/brand/archivo-historico-light.svg'))
            ->darkModeBrandLogo(asset('images/brand/archivo-historico-dark.svg'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('images/favicon.svg'))
            ->login(Login::class)
            ->profile(isSimple: false)
            ->spa(hasPrefetching: true)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->breadcrumbs(false)
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn () => view('filament.brand.navbar-title'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_LOGO_AFTER,
                fn () => view('filament.brand.navbar-title'),
            )
            ->renderHook(
                'panels::styles.after',
                fn (): string => '<style>'
                    .'@media (min-width: 1024px) { html { font-size: 14px; } } '
                    .'.fi-ta-ctn .fi-ta-header-toolbar { justify-content: flex-start; align-items: center; } '
                    .'.fi-ta-ctn .fi-ta-header-toolbar > .fi-ta-actions:not(:has(*)) { display: none; } '
                    .'.fi-ta-ctn .fi-ta-header-toolbar > div:has(.fi-ta-search-field) { margin-inline-start: 0; margin-inline-end: auto; flex: 1 1 24rem; max-width: 38rem; min-height: 0; } '
                    .'.fi-ta-ctn .fi-ta-header-toolbar .fi-ta-search-field, .fi-ta-ctn .fi-ta-header-toolbar .fi-ta-search-field .fi-input-wrp { width: 100%; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-header-ctn { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: center; column-gap: 0.625rem; padding: 1rem 1.5rem; border-bottom: 1px solid rgba(148, 163, 184, 0.2); } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn { display: contents; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn.fi-open .fi-ta-filters { display: contents; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-header-toolbar { grid-column: 1; grid-row: 1; padding: 0; border-bottom-width: 0; min-width: 0; min-height: 0; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-header-toolbar > div:has(.fi-ta-search-field) { margin: 0; width: 100%; max-width: none; flex: 1 1 auto; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn .fi-ta-filters-trigger-action-ctn, .fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn.fi-open .fi-ta-filters-trigger-action-ctn, .fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn.fi-open:has(.fi-ta-filters-actions-ctn) .fi-ta-filters-trigger-action-ctn { grid-column: 2; grid-row: 1; margin: 0; display: flex; align-items: center; flex-shrink: 0; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn.fi-open .fi-ta-filters-actions-ctn { grid-column: 3; grid-row: 1; margin: 0; display: flex; align-items: center; gap: 0.625rem; flex-shrink: 0; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-header-toolbar .fi-ta-search-field .fi-input-wrp, .fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-trigger-action-ctn .fi-btn, .fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-actions-ctn .fi-btn { min-height: 2.375rem; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn.fi-open .fi-ta-filters-header { display: none; } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn.fi-open .fi-ta-filters > :not(.fi-ta-filters-header):not(.fi-ta-filters-actions-ctn) { grid-column: 1 / -1; grid-row: 2; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(148, 163, 184, 0.18); } '
                    .'.fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filter-indicators { grid-column: 1 / -1; grid-row: 3; margin-top: 0.75rem; padding-inline: 0; border-top-width: 0; } '
                    .'@media (max-width: 767px) { .fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-header-ctn { grid-template-columns: minmax(0, 1fr) auto; row-gap: 0.75rem; } .fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn.fi-open .fi-ta-filters-actions-ctn { grid-column: 1 / -1; grid-row: 2; } .fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filters-above-content-ctn.fi-open .fi-ta-filters > :not(.fi-ta-filters-header):not(.fi-ta-filters-actions-ctn) { grid-row: 3; margin-top: 0.25rem; } .fi-ta-ctn:has(.fi-ta-filters-above-content-ctn) .fi-ta-filter-indicators { grid-row: 4; } } '
                    .'.fi-ta-filters-actions-ctn [data-table-filter-action="reset"] { background-color: #ffffff; color: #CD1F32; border: 1px solid #CD1F32; box-shadow: none; transition: background-color 150ms ease, color 150ms ease, border-color 150ms ease; } '
                    .'.fi-ta-filters-actions-ctn [data-table-filter-action="reset"]:hover { background-color: #CD1F32; color: #ffffff; border-color: #CD1F32; } '
                    .'.dark .fi-ta-filters-actions-ctn [data-table-filter-action="reset"] { background-color: transparent; color: #f87171; border-color: #ef4444; } '
                    .'.dark .fi-ta-filters-actions-ctn [data-table-filter-action="reset"]:hover { background-color: #CD1F32; color: #ffffff; border-color: #CD1F32; } '
                    .'.fi-resource-list-records-page .fi-tabs:not(.fi-contained) { margin-inline: 0; width: fit-content; }'
                    .'</style>',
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
                    ->collapsible(false),
                NavigationGroup::make('Estructura Física')
                    ->collapsible(false),
                NavigationGroup::make('Configuración')
                    ->collapsible(false),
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
