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
            ->favicon(asset('favicon.ico'))
            ->font('Poppins')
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
                'warning' => Color::hex('#f59e0b'),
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
                fn () => new HtmlString(
                    '<link rel="icon" type="image/png" sizes="32x32" href="' . e(asset('favicon-32x32.png')) . '">'
                    . '<link rel="icon" type="image/png" sizes="16x16" href="' . e(asset('favicon-16x16.png')) . '">'
                    . '<link rel="apple-touch-icon" sizes="180x180" href="' . e(asset('apple-touch-icon.png')) . '">'
                    . '<link rel="preconnect" href="https://fonts.googleapis.com">'
                    . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
                    . '<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">'
                    . '<style>'
                    . ':root { --haji-gold: #c9a961; --haji-gold-dark: #b8941e; --haji-bronze: #b8925a; --haji-dark: #1a1410; --haji-ivory: #faf7ee; }'
                    . 'html:not(.dark) body.fi-body { background-color: #faf7ee !important; color: #1a1410; }'
                    . 'html:not(.dark) .fi-sidebar { background-color: #ffffff; border-right: 1px solid rgba(201, 169, 97, 0.25); }'
                    . 'html:not(.dark) .fi-topbar nav { background-color: #ffffff; border-bottom: 1px solid rgba(201, 169, 97, 0.28); }'
                    . '.fi-logo, .fi-header-heading, .fi-simple-header-heading { font-family: "Amiri", Georgia, serif !important; letter-spacing: 0.01em; }'
                    . 'html:not(.dark) .fi-logo { color: #1a1410 !important; }'
                    . 'html:not(.dark) .fi-simple-main { border: 1px solid rgba(201, 169, 97, 0.35); box-shadow: 0 10px 30px rgba(201, 169, 97, 0.14); }'
                    // Premium JAGA HAJI Sidebar & Submenu styling (responsive light & dark mode)
                    . '.fi-sidebar-nav { padding: 1.2rem 1.1rem !important; row-gap: 0.75rem !important; }'
                    . '.fi-sidebar-nav-groups { row-gap: 0.65rem !important; margin-inline: 0 !important; }'
                    . '.fi-sidebar-group { row-gap: 0.35rem !important; }'
                    . '.fi-sidebar-group-button { padding: 0.5rem 0.65rem !important; border-radius: 0.7rem !important; background: rgba(250, 247, 238, 0.82); border: 1px solid rgba(201, 169, 97, 0.22); transition: all 180ms ease; }'
                    . '.fi-sidebar-group-button:hover { background: rgba(201, 169, 97, 0.14); border-color: rgba(201, 169, 97, 0.48); }'
                    . 'html.dark .fi-sidebar-group-button { background: rgba(201, 169, 97, 0.06); border-color: rgba(201, 169, 97, 0.18); }'
                    . 'html.dark .fi-sidebar-group-button:hover { background: rgba(201, 169, 97, 0.14); border-color: rgba(201, 169, 97, 0.38); }'
                    . '.fi-sidebar-group-label { display: flex; align-items: center; gap: 0.45rem; font-size: 0.7rem !important; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700 !important; color: #8c6b12 !important; line-height: 1.2 !important; }'
                    . '.fi-sidebar-group-label::before { content: ""; width: 0.38rem; height: 0.38rem; border-radius: 2px; transform: rotate(45deg); background: linear-gradient(135deg, #c9a961, #9e7c16); flex-shrink: 0; }'
                    . 'html.dark .fi-sidebar-group-label { color: #e6ca82 !important; }'
                    . '.fi-sidebar-group-collapse-button { width: 1.65rem !important; height: 1.65rem !important; border-radius: 0.48rem !important; color: #9e7c16 !important; background: rgba(201, 169, 97, 0.14) !important; border: 1px solid rgba(201, 169, 97, 0.28) !important; margin: 0 !important; transition: all 180ms ease !important; }'
                    . '.fi-sidebar-group-collapse-button:hover { background: rgba(201, 169, 97, 0.28) !important; color: #684f16 !important; }'
                    . 'html.dark .fi-sidebar-group-collapse-button { color: #e6ca82 !important; background: rgba(201, 169, 97, 0.14) !important; border-color: rgba(201, 169, 97, 0.28) !important; }'
                    . '.fi-sidebar-item-button { position: relative; border-radius: 0.72rem !important; border: 1px solid transparent; transition: all 180ms ease; }'
                    . 'html:not(.dark) .fi-sidebar-item-button:hover { background-color: rgba(201, 169, 97, 0.10) !important; }'
                    . 'html:not(.dark) .fi-sidebar-item.fi-active > div > .fi-sidebar-item-button, html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-button { background: linear-gradient(135deg, rgba(201, 169, 97, 0.22) 0%, rgba(250, 242, 216, 0.80) 100%) !important; border-color: rgba(184, 148, 30, 0.42) !important; box-shadow: 0 3px 10px rgba(184, 148, 30, 0.14) !important; }'
                    . 'html.dark .fi-sidebar-item.fi-active > div > .fi-sidebar-item-button, html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-button { background: rgba(201, 169, 97, 0.18) !important; border-color: rgba(201, 169, 97, 0.40) !important; }'
                    . '.fi-sidebar-item.fi-active > div > .fi-sidebar-item-button::before, .fi-sidebar-item.fi-active > .fi-sidebar-item-button::before { content: ""; position: absolute; left: 4px; top: 22%; bottom: 22%; width: 3px; border-radius: 9999px; background: linear-gradient(180deg, #c9a961, #9e7c16); }'
                    . '.fi-sidebar-sub-group-items .fi-sidebar-item.fi-active > div > .fi-sidebar-item-button::before { display: none; }'
                    . '.fi-sidebar-sub-group-items { margin: 0.25rem 0 0.35rem 0.5rem; padding: 0.35rem; border-radius: 0.85rem; background: linear-gradient(180deg, rgba(250, 242, 216, 0.65) 0%, rgba(255, 248, 231, 0.35) 100%); border: 1px solid rgba(201, 169, 97, 0.32); border-left: 3px solid #c9a961; gap: 0.2rem !important; }'
                    . 'html.dark .fi-sidebar-sub-group-items { background: rgba(201, 169, 97, 0.08); border-color: rgba(201, 169, 97, 0.25); border-left-color: #c9a961; }'
                    . '.fi-sidebar-sub-group-items .fi-sidebar-item-button { padding: 0.45rem 0.65rem !important; border-radius: 0.6rem !important; transition: all 180ms ease; }'
                    . 'html:not(.dark) .fi-sidebar-sub-group-items .fi-sidebar-item-button:hover { background-color: rgba(201, 169, 97, 0.18) !important; transform: translateX(3px); }'
                    . 'html.dark .fi-sidebar-sub-group-items .fi-sidebar-item-button:hover { background-color: rgba(201, 169, 97, 0.16) !important; transform: translateX(3px); }'
                    . 'html:not(.dark) .fi-sidebar-sub-group-items .fi-sidebar-item.fi-active > div > .fi-sidebar-item-button, html:not(.dark) .fi-sidebar-sub-group-items .fi-sidebar-item.fi-active > .fi-sidebar-item-button { background: linear-gradient(90deg, rgba(201, 169, 97, 0.32) 0%, rgba(255, 252, 242, 0.95) 100%) !important; border: 1px solid rgba(184, 148, 30, 0.42); box-shadow: 0 2px 8px rgba(184, 148, 30, 0.15) !important; }'
                    . 'html.dark .fi-sidebar-sub-group-items .fi-sidebar-item.fi-active > div > .fi-sidebar-item-button, html.dark .fi-sidebar-sub-group-items .fi-sidebar-item.fi-active > .fi-sidebar-item-button { background: rgba(201, 169, 97, 0.22) !important; border: 1px solid rgba(201, 169, 97, 0.45); }'
                    . '.fi-sidebar-sub-group-items .fi-sidebar-item-grouped-border { width: 1rem !important; height: 1rem !important; }'
                    . '.fi-sidebar-sub-group-items .fi-sidebar-item-grouped-border > div:not(.rounded-full) { display: none !important; }'
                    . '.fi-sidebar-sub-group-items .fi-sidebar-item-grouped-border > div.rounded-full { width: 0.45rem !important; height: 0.45rem !important; background-color: #c9a961 !important; transition: all 180ms ease; }'
                    . '.fi-sidebar-sub-group-items .fi-sidebar-item.fi-active .fi-sidebar-item-grouped-border > div.rounded-full { background-color: #0f6938 !important; box-shadow: 0 0 0 3px rgba(15, 105, 56, 0.22); transform: scale(1.15); }'
                    . '.fi-sidebar-sub-group-items .fi-sidebar-item-label { font-size: 0.8125rem !important; }'
                    . 'html:not(.dark) .fi-sidebar-sub-group-items .fi-sidebar-item.fi-active .fi-sidebar-item-label { color: #7f6113 !important; font-weight: 600 !important; }'
                    . '.fi-sidebar-sub-group-items .fi-badge { border-radius: 9999px !important; font-weight: 600 !important; font-size: 0.68rem !important; padding-inline: 0.48rem !important; }'
                    . '.fi-sidebar-item-row { display: flex; align-items: center; gap: 0.35rem; width: 100%; }'
                    . '.fi-sidebar-item-row > .fi-sidebar-item-button { flex: 1 1 0%; min-width: 0; }'
                    . '.fi-submenu-toggle { flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; width: 1.65rem; height: 1.65rem; border-radius: 0.48rem; color: #9e7c16; background: rgba(201, 169, 97, 0.14); border: 1px solid rgba(201, 169, 97, 0.28); cursor: pointer; transition: all 180ms ease; }'
                    . '.fi-submenu-toggle:hover { background: rgba(201, 169, 97, 0.28); border-color: #c9a961; color: #684f16; box-shadow: 0 2px 6px rgba(184, 148, 30, 0.18); }'
                    . '.fi-submenu-toggle[aria-expanded="true"] { background: linear-gradient(135deg, rgba(201, 169, 97, 0.24), rgba(250, 242, 216, 0.78)); border-color: rgba(184, 148, 30, 0.45); color: #7f6113; }'
                    . 'html.dark .fi-submenu-toggle { color: #e6ca82; background: rgba(201, 169, 97, 0.14); border-color: rgba(201, 169, 97, 0.28); }'
                    . 'html.dark .fi-submenu-toggle:hover { background: rgba(201, 169, 97, 0.25); border-color: #c9a961; color: #f3e1b0; }'
                    . '.fi-submenu-toggle-icon { width: 1rem; height: 1rem; transition: transform 200ms cubic-bezier(0.4, 0, 0.2, 1); }'
                    . '.fi-submenu-toggle[aria-expanded="false"] .fi-submenu-toggle-icon { transform: rotate(-90deg); }'
                    . '.fi-submenu-toggle[aria-expanded="true"] .fi-submenu-toggle-icon { transform: rotate(0deg); }'
                    . '</style>'
                )
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn () => new HtmlString(
                    '<div class="mt-4 pt-4 border-t border-stone-200 dark:border-stone-700 flex items-center justify-between text-xs text-stone-600 dark:text-stone-400">'
                    . '<a href="' . e(url('/')) . '" class="hover:text-[#9e7c16] font-medium">&larr; Kembali ke Beranda</a>'
                    . '<a href="' . e(url('/cek-status')) . '" class="hover:text-[#9e7c16] font-medium">Cek Status Jamaah</a>'
                    . '</div>'
                )
            );
    }
}
