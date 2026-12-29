<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Pages\Login;
use App\Filament\Pages\Dashboard;
use App\Models\Setting;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // Nama lengkap mengikuti pengaturan "Nama perusahaan" di website utama.
            // Logo memakai ikon hijau (bukan logo putih untuk latar gelap) + nama lengkap.
            ->brandName(fn (): string => self::companyName())
            ->brandLogo(fn (): Htmlable => new HtmlString(
                view('filament.partials.brand', ['companyName' => self::companyName()])->render()
            ))
            ->brandLogoHeight('2.6rem')
            ->favicon(fn (): string => asset('images/logo-octa.png'))
            ->darkMode(false)
            ->defaultThemeMode(ThemeMode::Light)
            // Ingatkan admin bila meninggalkan halaman sebelum perubahan disimpan.
            ->unsavedChangesAlerts()
            ->font('Poppins', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarWidth('248px')
            ->topbar(false)
            ->breadcrumbs(false)
            ->login(Login::class)
            ->passwordReset()
            ->profile()
            ->colors([
                'primary' => Color::hex('#1E4B33'),
                'danger' => Color::hex('#B42318'),
                'warning' => Color::hex('#B45309'),
                'success' => Color::hex('#1E4B33'),
            ])
            ->navigationGroups([
                NavigationGroup::make()->label('Isi website'),
                NavigationGroup::make()->label('Perusahaan'),
                NavigationGroup::make()->label('Pengaturan'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            // Navbar hijau khusus HP (hamburger + logo + nama perusahaan).
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn () => view('filament.partials.mobile-navbar'),
            )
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

    /**
     * Nama perusahaan untuk brand panel admin (fallback bila pengaturan belum ada).
     */
    public static function companyName(): string
    {
        try {
            return Setting::text('company_name') ?: 'PT. OCTA TIRTA INVESTMENT';
        } catch (\Throwable) {
            return 'PT. OCTA TIRTA INVESTMENT';
        }
    }
}
