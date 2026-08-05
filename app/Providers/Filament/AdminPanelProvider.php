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
                'primary' => Color::Amber,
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
                fn(): string => Blade::render('@livewire(\'topbar.current-date-time\')')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Penjadwalan\ActivityApprovalNotification::class)')

            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\ProgramKerja\ProjectRejectedNotification::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\ProgramKerja\ProjectDiajukanNotification::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\ProgramKerja\ProjectReportDiajukanNotification::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\ProgramKerja\ProjectReportRejectedNotification::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\ProgramKerja\BalasanRevisiPLHNotification::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\ProgramKerja\BalasanRevisiKepalaUnitNotification::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\ProgramKerja\RevisiProgramKerjaNotification::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Event\NotificationEventProposal::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Event\NotificationLpjApproval::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Event\NotificationSubmitLpj::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Event\NotificationDeactivation::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Event\NotificationEscalatedProposal::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Anggaran\NotificationBudgetProposal::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Anggaran\NotificationPencairanAnggaran::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Event\NotificationRejectedProposal::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Anggaran\NotificationRejectedPencairan::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Honor\NotificationApprovalHonorKepalaUnit::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Honor\NotificationApprovalHonorKeuangan::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Honor\NotificationRejectedHonor::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Event\NotificationSubmittedPerencanaan::class)')
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => Blade::render('@livewire(\App\Livewire\Event\NotificationRejectedPerencanaan::class)')
            )
            ->navigationItems([
                NavigationItem::make('Kalender Akademik')
                    ->url(fn() => route('go.penjadwalan'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-calendar')
                    ->group('Penjadwalan')
                    ->sort(1),
                NavigationItem::make('Cetak Rekap Project')
                    ->visible(fn() => auth()->check() && !auth()->user()->hasRole(['PIC']))
                    ->url(fn() => route('program-kerja.cetak-rekap'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-printer')
                    ->group(function () {
                        if (auth()->check() && auth()->user()->hasRole('KEUANGAN')) {
                            return 'Rencana Kerja Tahunan';
                        }

                        return "Approval RKT";
                    })
                    ->sort(99),
                NavigationItem::make('Cetak Rekap Latar Belakang')
                    ->visible(fn() => auth()->check() && !auth()->user()->hasRole(['PIC']))
                    ->url(fn() => route('program-kerja.cetak-rekap-latar-belakang'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-document-text')
                    ->group(function () {
                        if (auth()->check() && auth()->user()->hasRole('KEUANGAN')) {
                            return 'Rencana Kerja Tahunan';
                        }

                        return "Approval RKT";
                    })
                    ->sort(100),
                NavigationItem::make('Cetak Rekap Honor')
                    ->visible(fn() => auth()->check() && auth()->user()->hasRole(['KEUANGAN', 'SUPER_ADMIN', 'PLH']))
                    ->url(fn() => route('honor.cetak-rekap'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-printer')
                    ->group('Approval Laporan')
                    ->sort(99),
                NavigationItem::make('Cetak Semua Data Project')
                    ->visible(fn() => auth()->check() && auth()->user()->hasRole(['SUPER_ADMIN']))
                    ->url(fn() => route('export.program-kerja.all'))
                    ->openUrlInNewTab(true)
                    ->icon('heroicon-o-printer')
                    ->group('Rencana Kerja Tahunan')
                    ->sort(99),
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
                'Honor',
                'Satuan Item Budget',
                'Penjadwalan',
                'Lainnya',
                'Pelindung',
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->globallySearchable(false)
                    ->pluralModelLabel('Hak Akses')
                    ->navigationLabel('Hak Akses')
                    ->navigationSort(999),
                FilamentSpatieLaravelBackupPlugin::make()->authorize(fn() => Auth::check() && Auth::user()->hasRole('SUPER_ADMIN')),
                FilamentApexChartsPlugin::make(),
            ]);
    }
}
