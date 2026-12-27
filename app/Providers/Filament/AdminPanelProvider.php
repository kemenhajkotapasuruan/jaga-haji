<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Leandrocfe\FilamentApexCharts\FilamentApexChartsPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('JAGA HAJI Kota Pasuruan')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.4rem')
            ->favicon(asset('favicon.ico'))
            ->font('Plus Jakarta Sans')
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => [
                    50 => '#fdfaf0',
                    100 => '#faf2d8',
                    200 => '#f3e1b0',
                    300 => '#e6ca82',
                    400 => '#c9a961',
                    500 => '#b8941e',
                    600 => '#9e7c16',
                    700 => '#7f6113',
                    800 => '#684f16',
                    900 => '#574217',
                    950 => '#1a1410',
                ],
                'gray' => Color::Stone,
                'danger' => Color::hex('#dc2626'),
                'warning' => Color::hex('#d97706'),
                'info' => Color::hex('#b8925a'),
                'success' => Color::hex('#0f6938'),
            ])
            ->navigationGroups([
                NavigationGroup::make('Monitoring & Mitigasi'),
                NavigationGroup::make('Layanan Haji'),
                NavigationGroup::make('Master Data'),
                NavigationGroup::make('Administrasi Sistem'),
            ])
            ->plugins([
                FilamentApexChartsPlugin::make(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): HtmlString {
                    $themeCssPath = public_path('css/jaga-haji-brisk-theme.css');
                    $themeVersion = file_exists($themeCssPath) ? (string) filemtime($themeCssPath) : '1';

                    return new HtmlString(
                        '<link rel="icon" type="image/png" sizes="32x32" href="' . e(asset('favicon-32x32.png')) . '">'
                        . '<link rel="icon" type="image/png" sizes="16x16" href="' . e(asset('favicon-16x16.png')) . '">'
                        . '<link rel="apple-touch-icon" sizes="180x180" href="' . e(asset('apple-touch-icon.png')) . '">'
                        . '<link rel="preconnect" href="https://fonts.googleapis.com">'
                        . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
                        . '<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&display=swap" rel="stylesheet">'
                        . '<link rel="stylesheet" href="' . e(asset('css/jaga-haji-brisk-theme.css') . '?v=' . $themeVersion) . '">'
                    );
                }
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): HtmlString => new HtmlString(
                    '<div class="jh-login-banner">'
                    . '<div class="jh-login-emblem">'
                    . '<img src="' . e(asset('images/logo-kemenhaj.png')) . '" alt="Logo Kemenhaj Kota Pasuruan">'
                    . '</div>'
                    . '<span class="jh-login-pill">Kemenhaj Kota Pasuruan</span>'
                    . '<div class="jh-login-title">JAGA HAJI</div>'
                    . '<div class="jh-login-subtitle">Sistem Monitoring Kesiapan &amp; Mitigasi Jamaah Haji</div>'
                    . '</div>'
                )
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): HtmlString => new HtmlString(
                    '<div class="jh-login-footer">'
                    . '<div class="jh-login-links">'
                    . '<a href="' . e(url('/')) . '" class="jh-login-link">&larr; Kembali ke Beranda</a>'
                    . '<a href="' . e(url('/cek-status')) . '" class="jh-login-link">Cek Status Jamaah &rarr;</a>'
                    . '</div>'
                    . '<div class="jh-login-credit">Portal Operasional Resmi &bull; Penyelenggaraan Haji &amp; Umrah Kota Pasuruan</div>'
                    . '</div>'
                )
            );
    }
}
