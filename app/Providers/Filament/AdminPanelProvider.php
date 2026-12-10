<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard as PagesDashboard;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Leandrocfe\FilamentApexCharts\FilamentApexChartsPlugin;
use ShuvroRoy\FilamentSpatieLaravelBackup\FilamentSpatieLaravelBackupPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function topNavigation(): array
    {
        return [
            NavigationItem::make('Penjadwalan')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(route('go.penjadwalan'))
                ->shouldOpenUrlInNewTab(),
        ];
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile()
            ->favicon('/ico/logoyakobus.png')
            ->darkModeBrandLogo('/ico/yakobuslogodark.png')
            ->brandLogo('/ico/yakobuslogolight.png')
            ->colors([
                'primary' => Color::hex('#1f2b5b'),
            ])
            ->brandLogoHeight('5rem')
            ->brandName('Perencanaan & Pengelolaan Rencana Kerja Tahunan Yayasan Santo Yakobus')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                PagesDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->userMenuItems([
                \Filament\Actions\Action::make('akun-sso')
                    ->label('Akun SSO')
                    ->icon('heroicon-o-link')
                    ->url(fn (): string => \Filament\Facades\Filament::getPanel('admin')->getUrl() . '/akun-sso'),
            ])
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
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn(): string => Blade::render('@livewire(\App\Livewire\Monitoring\MonitoringEventBanner::class)')
            )
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn(): string => Blade::render('@livewire(\App\Livewire\KepalaUnit\KepalaUnitNotificationBanner::class)')
            )
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn(): string => Blade::render('@livewire(\App\Livewire\Keuangan\KeuanganNotificationBanner::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@include(\'filament.components.topbar-notifications\')')
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn(): string => Blade::render('@include(\'filament.components.date-input-theme\')')
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn(): string => view('filament.components.table-actions-theme')->render()
                    . view('filament.components.table-readability-theme')->render()
                    . view('filament.components.page-header-actions-theme')->render()
                    . view('filament.components.portal-theme')->render()
            )
            ->navigationItems([
                NavigationItem::make('Kalender Akademik')
                    ->url(fn() => route('go.penjadwalan'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-calendar')
                    ->group('Penjadwalan')
                    ->sort(1),
                NavigationItem::make('Cetak Rekap Project')
                    ->visible(fn() => auth()->check() && !auth()->user()->hasActiveRole(['PIC']))
                    ->url(fn() => route('program-kerja.cetak-rekap'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-printer')
                    ->group(function () {
                        if (auth()->check() && auth()->user()->hasActiveRole('KEUANGAN')) {
                            return 'Rencana Kerja Tahunan';
                        }

                        return "Approval RKT";
                    })
                    ->sort(99),
                NavigationItem::make('Cetak Rekap Latar Belakang')
                    ->visible(fn() => auth()->user()?->hasRole([
                        'SUPER_ADMIN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN', 'KEPALA_UNIT',
                        'UNIT', 'MANAJEMEN', 'PURCHASING', 'PIC_EVENT', 'PIC_LINIMASA',
                    ]) ?? false)
                    ->url(fn() => route('program-kerja.cetak-rekap-latar-belakang'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-document-text')
                    ->group(function () {
                        if (auth()->check() && auth()->user()->hasActiveRole('KEUANGAN')) {
                            return 'Rencana Kerja Tahunan';
                        }

                        return "Approval RKT";
                    })
                    ->sort(100),
                NavigationItem::make('Cetak Rekap Honor')
                    ->visible(fn() => auth()->check() && auth()->user()->hasActiveRole(['KEUANGAN', 'SUPER_ADMIN', 'PLH']))
                    ->url(fn() => route('honor.cetak-rekap'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-printer')
                    ->group('Approval Laporan')
                    ->sort(99),
                NavigationItem::make('Cetak Semua Data Project')
                    ->visible(fn() => auth()->check() && auth()->user()->hasActiveRole(['SUPER_ADMIN']))
                    ->url(fn() => route('export.program-kerja.all'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-printer')
                    ->group('Rencana Kerja Tahunan')
                    ->sort(99),
                NavigationItem::make('System Logs')
                    ->visible(fn() => auth()->check() && auth()->user()->hasActiveRole('SUPER_ADMIN'))
                    ->url(fn() => route('log-viewer.index'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->group('Settings')
                    ->sort(1000),
                NavigationItem::make('Pulse APM')
                    ->visible(fn() => auth()->check() && auth()->user()->hasActiveRole('SUPER_ADMIN'))
                    ->url(fn() => url('/pulse'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-chart-bar-square')
                    ->group('Settings')
                    ->sort(1001),
                NavigationItem::make('System Health')
                    ->visible(fn() => auth()->check() && auth()->user()->hasActiveRole('SUPER_ADMIN'))
                    ->url(fn() => route('health'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-heart')
                    ->group('Settings')
                    ->sort(1002),
            ])
            ->navigationGroups([
                'Dokumen',
                'Kelola Master Data',
                'Rencana Kerja Tahunan',
                'Approval RKT',
                'Perencanaan Project',
                'Approval Proposal',
                'Approval Proposal Perencanaan',
                'Persiapan Project',
                'Pelaksanaan Project',
                'Evaluasi dan Pelaporan',
                'Pelaporan Project',
                'Approval Pengajuan',
                'Pengajuan Laporan Honor',
                'Approval Laporan',
                'Penerimaan Budget',
                'Pengeluaran Budget',
                'Honor',
                'Satuan Item Budget',
                'Penjadwalan',
                'Lainnya',
                'Pelindung',
                'Settings',
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->globallySearchable(false)
                    ->pluralModelLabel('Hak Akses')
                    ->navigationLabel('Hak Akses')
                    ->navigationSort(999),
                FilamentSpatieLaravelBackupPlugin::make()
                    ->timeout((int) env('BACKUP_JOB_TIMEOUT', 600))
                    ->authorize(fn() => Auth::check() && Auth::user()->hasRole('SUPER_ADMIN')),
                FilamentApexChartsPlugin::make(),
            ]);
    }
}
