<?php

use App\Filament\Actions\PageHeaderActionGroup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\Fixtures\PageHeaderActionsPage;

it('preserves monitoring involvement export filters and new tab destinations', function () {
    $page = new \App\Filament\Pages\MonitoringKeterlibatan\DashboardMonitoring;
    $page->filters = [
        'id_organization' => 7, 'month_filter' => '2026-10',
        'event_filter' => 'all', 'status_selesai' => 'completed', 'fase_filter' => 'Preparation',
    ];
    $actions = collect((new ReflectionMethod($page, 'getHeaderActions'))->invoke($page))
        ->flatMap(fn ($action) => $action instanceof ActionGroup ? array_values($action->getFlatActions()) : [$action])
        ->keyBy(fn ($action) => $action->getName());
    expect($actions['cetak_kalender_keterlibatan']->getUrl())
        ->toBe(route('monitoring.cetak-kalender-keterlibatan', $page->filters))
        ->and($actions['export_sebaran_fase']->getUrl())
        ->toBe(route('export.sebaran-fase-event', ['id_organization' => 7]));
    foreach ($actions as $action) {
        expect($action->shouldOpenUrlInNewTab())->toBeTrue();
    }
});

it('renders the real page header and mounts its grouped form through Livewire', function () {
    $test = Livewire::test(PageHeaderActionsPage::class)
        ->assertSee('View Tanggal Frekuensi Pelaksanaan Project')
        ->assertSee('Status Perencanaan: Belum Diajukan')
        ->assertSee('Submit Perencanaan')
        ->assertSee('Perencanaan');
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//header[contains(@class,"fi-header")]//button[normalize-space(.)="Perencanaan"]')->length)->toBe(1)
        ->and($xpath->query('//header//a[@href="/event/42"]')->length)->toBe(1);

    $test->callAction('copy', data: ['source' => 'July'])
        ->assertHasNoActionErrors()
        ->assertSet('copiedSource', 'July');
    Livewire::test(PageHeaderActionsPage::class, ['allowCopy' => false])
        ->assertDontSee('Salin Rencana dari Pelaksanaan Sebelumnya')
        ->assertSee('Submit Perencanaan');
});

it('preserves page header actions and hides an unavailable supporting menu', function () {
    $allowed = false;
    $disabled = true;
    $calls = 0;
    $sync = Action::make('sync')->button()->color('warning')->requiresConfirmation()
        ->visible(function () use (&$allowed): bool {
            return $allowed;
        })
        ->disabled(function () use (&$disabled): bool {
            return $disabled;
        })
        ->action(function () use (&$calls): void {
            $calls++;
        });
    $menu = PageHeaderActionGroup::make('Pemeliharaan', [$sync]);

    expect($menu->isHidden())->toBeTrue();
    $allowed = true;
    expect($menu->isVisible())->toBeTrue()
        ->and($menu->getFlatActions()['sync'])->toBe($sync)
        ->and($sync->getView())->toBe(Action::GROUPED_VIEW)
        ->and($sync->isDisabled())->toBeTrue()
        ->and($sync->isConfirmationRequired())->toBeTrue()
        ->and($sync->getColor())->toBe('warning')
        ->and($menu->getDropdownPlacement())->toBe('bottom-end')
        ->and($menu->hasDropdownTeleport())->toBeTrue();
    $disabled = false;
    $sync->call();
    expect($calls)->toBe(1);
});

it('registers explicit groups on real pages without moving primary process actions', function (string $class, array $groups, array $direct) {
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($user);
    $page = new $class;
    $actions = (new ReflectionMethod($page, 'getHeaderActions'))->invoke($page);
    $actualGroups = [];
    $actualDirect = [];
    foreach ($actions as $action) {
        if ($action instanceof ActionGroup) {
            $actualGroups[$action->getLabel()] = array_keys($action->getFlatActions());
        } else {
            $actualDirect[] = $action->getName();
        }
    }
    expect($actualGroups)->toBe($groups);
    foreach ($direct as $name) {
        expect($actualDirect)->toContain($name);
    }
    // The actual Filament page lifecycle must still register grouped handlers by name.
    $page->cacheInteractsWithHeaderActions();
    foreach ($groups as $names) {
        foreach ($names as $name) {
            expect($page->getAction($name))->toBeInstanceOf(Action::class);
        }
    }
})->with([
    'frequency planning' => [
        \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject::class,
        ['Perencanaan' => ['loadAllEventData', 'ubah_tanggal', 'ubah_panitia', 'ubah_materi', 'ubah_sdm', 'ubah_kebutuhan', 'ubah_rundown']],
        ['lihat_event', 'status_indicator', 'submit_perencanaan', 'approve_perencanaan', 'reject_perencanaan'],
    ],
    'event monitoring after scheduling merge' => [
        \App\Filament\Pages\Event\MonitoringEvent::class,
        ['Pemeliharaan' => ['monitoring_duplikat_budget', 'cleansing_frekuensi'], 'Impor / Ekspor' => ['import_status_warna_kegiatan', 'export_status_warna_kegiatan', 'export_jadwal']],
        [],
    ],
    'duplicate budgets' => [\App\Filament\Pages\Event\MonitoringDuplikatBudget::class,
        ['Pemeliharaan' => ['clean_all_duplicates', 'repair_null_events']], ['back']],
    'finance honor' => [\App\Filament\Pages\Honor\ApprovalHonorKeuangan::class,
        ['Pemeliharaan' => ['tarik_data_honor_ws2', 'fix_data_ws2', 'tarik_data_ekskur']], []],
    'cash in' => [\App\Filament\Resources\CashIns\Pages\ViewCashIn::class,
        ['Cetak' => ['cetak', 'cetak_bkm']], ['edit', 'view_lpj']],
    'deficit' => [\App\Filament\Resources\Defisits\Pages\ViewDefisit::class,
        ['Cetak' => ['cetak', 'cetak_bkk']], ['edit', 'view_lpj']],
    'project report' => [\App\Filament\Resources\ProgramKerjas\Pages\ViewProjectReport::class,
        ['Ekspor / Cetak' => ['cetak_project_report', 'export_csv_project_report']],
        ['status_approval_indicator', 'submit_project_report', 'approve_project_report', 'reject_project_report']],
    'involvement monitoring' => [\App\Filament\Pages\MonitoringKeterlibatan\DashboardMonitoring::class,
        ['Ekspor / Cetak' => ['cetak_kalender_keterlibatan', 'export_sebaran_fase']], []],
]);
