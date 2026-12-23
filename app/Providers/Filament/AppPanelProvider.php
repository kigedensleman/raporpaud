<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\EditTenantProfile;
use App\Filament\App\Widgets\SchoolStatsOverview;
use App\Filament\App\Widgets\SchoolSetupChecklist;
use App\Http\Middleware\CheckTenantSubscription;
use App\Models\Core\Tenant;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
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
            ->userMenuItems([
                'logout' => fn (Action $action): Action => $action
                    ->label('Keluar')
                    ->url(route('landing.logout'))
                    ->postToUrl(),
            ])
            ->tenant(Tenant::class, slugAttribute: 'slug')
            ->tenantProfile(EditTenantProfile::class)
            ->colors([
                'primary' => Color::Emerald,
                'gray' => Color::Slate,
            ])
            ->font('Plus Jakarta Sans')
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->navigationItems([
                NavigationItem::make('Sekolah Saya')
                    ->icon('heroicon-o-building-office-2')
                    ->group('Akun Member')
                    ->sort(0)
                    ->url(fn (): string => route('member.schools.create'))
                    ->visible(fn (): bool => auth()->user()?->role === 'tenant_admin'),
                NavigationItem::make('Impor Dapodik')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->group('Pengelolaan Data')
                    ->sort(1)
                    ->url(fn (): string => Filament::getTenant()
                        ? route('app.dapodik-import', ['tenant' => Filament::getTenant()->slug])
                        : '#')
                    ->isActiveWhen(fn (): bool => request()->routeIs('app.dapodik-import'))
                    ->visible(fn (): bool => app(FilamentSelectedTenantAccess::class)->allows('tenant_admin')
                        && app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
            ])
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\\Filament\\App\\Widgets')
            ->widgets([
                AccountWidget::class,
                SchoolSetupChecklist::class,
                SchoolStatsOverview::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): View => view('filament.components.app-theme'),
            )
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
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): View => view('filament.components.app-logout'),
            )
            ->renderHook(
                PanelsRenderHook::PAGE_START,
                function () {
                    if (! request()->routeIs('filament.app.pages.dashboard') || ! Filament::getTenant()) {
                        return '';
                    }

                    $tenantName = e(Filament::getTenant()->name);
                    $userName = e(auth()->user()?->name ?? 'Bapak/Ibu');
                    $roleLabel = app(FilamentSelectedTenantAccess::class)->role() === 'tenant_admin' ? 'Operator / Admin Sekolah' : 'Guru Kelas';
                    $raporUrl = \App\Filament\App\Resources\Paud\PaudReports\PaudReportResource::getUrl('index');

                    return new HtmlString("
                        <div class='paud-welcome-banner'>
                            <div>
                                <div class='paud-welcome-eyebrow'>{$tenantName} &bull; {$roleLabel}</div>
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
