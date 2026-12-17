<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\EditTenantProfile;
use App\Filament\App\Widgets\SchoolStatsOverview;
use App\Http\Middleware\CheckTenantSubscription;
use App\Models\Core\Tenant;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('app')
            ->path('app')
            ->login()
            ->profile()
            ->tenant(Tenant::class, slugAttribute: 'slug')
            ->tenantProfile(EditTenantProfile::class)
            ->colors([
                'primary' => Color::Emerald,
                'gray' => Color::Slate,
            ])
            ->font('Plus Jakarta Sans')
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\\Filament\\App\\Widgets')
            ->widgets([
                AccountWidget::class,
                SchoolStatsOverview::class,
            ])
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): View => view('filament.components.mobile-fab'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn () => new HtmlString(
                    '<div class="paud-mobile-topbar-title">' . e(Filament::getTenant()?->name ?? 'Rapor PAUD') . '</div>'
                ),
            )
// Tambahkan di dalam metode panel(Panel $panel) pada AppPanelProvider.php:
->renderHook(
    PanelsRenderHook::PAGE_START,
    function () {
        if (! request()->routeIs('filament.app.pages.dashboard') || ! Filament::getTenant()) {
            return '';
        }

        $tenantName = e(Filament::getTenant()->name);
        $userName = e(auth()->user()?->name ?? 'Bapak/Ibu');
        $roleLabel = auth()->user()?->role === 'tenant_admin' ? 'Operator / Admin Sekolah' : 'Guru Kelas';
        $raporUrl = \App\Filament\App\Resources\Paud\PaudReports\PaudReportResource::getUrl('index');

        return new HtmlString("
            <div class='paud-welcome-banner'>
                <div>
                    <div style='font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;opacity:0.85;margin-bottom:4px;'>
                        {$tenantName} &bull; {$roleLabel}
                    </div>
                    <h2>Selamat Datang, {$userName}!</h2>
                    <p>Kelola capaian pembelajaran anak dan susun narasi rapor Kurikulum Merdeka dengan mudah.</p>
                </div>
                <a href='{$raporUrl}' class='paud-banner-cta'>Buka Rapor PAUD &rarr;</a>
            </div>
        ");
    },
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
            ->tenantMiddleware([
                CheckTenantSubscription::class,
            ], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
