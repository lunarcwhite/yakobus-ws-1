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
        'id_organization' => [7], 'month_filter' => '2026-10',
        'event_filter' => 'all', 'status_selesai' => 'completed', 'fase_filter' => 'Preparation',
    ];
    $actions = collect((new ReflectionMethod($page, 'getHeaderActions'))->invoke($page))
        ->flatMap(fn ($action) => $action instanceof ActionGroup ? array_values($action->getFlatActions()) : [$action])
        ->keyBy(fn ($action) => $action->getName());
    expect($actions['cetak_kalender_keterlibatan']->getUrl())
        ->toBe(route('monitoring.cetak-kalender-keterlibatan', $page->filters))
        ->and($actions['export_sebaran_fase']->getUrl())
        ->toBe(route('export.sebaran-fase-event', ['id_organization' => [7]]));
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

it('registers explicit category groups and preserves direct actions on real pages', function (string $class, array $groups, array $direct) {
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($user);
    $page = new $class;
    if ($class === \App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja::class) {
        // Header registration needs a record, not the page's separate budget/conflict enrichment.
        $page = Mockery::mock($class)->makePartial();
        $page->shouldReceive('getRecord')->andReturn(new \App\Models\ProgramKerja);
        $conflicts = Mockery::mock(\App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict::class);
        $conflicts->shouldReceive('getCachedConflicts')->andReturn(['grouped' => []]);
        app()->instance(\App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict::class, $conflicts);
    }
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
    if (in_array($class, [
        \App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ViewPengajuanPencairanAnggaran::class,
        \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan::class,
        \App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class,
        \App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja::class,
    ], true)) {
        $model = $class::getResource()::getModel();
        $page->record = new $model;
    }
    if ($class === \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan::class) {
        (require database_path('migrations/2026_02_25_131209_create_tanggal_frekuensi_pelaksanaan_projects_table.php'))->up();
        $page->record->setRelation('sasaranPeserta', new \Illuminate\Database\Eloquent\Collection);
        $page->record->setRelation('biWeeklyDates', new \Illuminate\Database\Eloquent\Collection);
        $page->record->setRelation('programKerja', null);
    }
    $page->cacheInteractsWithHeaderActions();
    foreach ($groups as $names) {
        foreach ($names as $name) {
            expect($page->getAction($name))->toBeInstanceOf(Action::class);
        }
    }
})->with([
    'frequency planning' => [
        \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject::class,
        ['Perencanaan' => ['loadAllEventData', 'ubah_tanggal', 'ubah_panitia', 'ubah_materi', 'ubah_sdm', 'ubah_kebutuhan', 'ubah_rundown'],
            'Persetujuan' => ['approve_perencanaan', 'reject_perencanaan']],
        ['lihat_event', 'status_indicator', 'submit_perencanaan'],
    ],
    'event monitoring after scheduling merge' => [
        \App\Filament\Pages\Event\MonitoringEvent::class,
        ['Pemeliharaan' => ['monitoring_duplikat_budget', 'cleansing_frekuensi', 'sinkronisasi_frekuensi_pertama_approved'], 'Impor / Ekspor' => ['import_status_warna_kegiatan', 'export_status_warna_kegiatan', 'export_jadwal']],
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
        ['Ekspor / Cetak' => ['cetak_project_report', 'export_csv_project_report'],
            'Persetujuan' => ['approve_project_report', 'reject_project_report']],
        ['status_approval_indicator', 'submit_project_report']],
    'involvement monitoring' => [\App\Filament\Pages\MonitoringKeterlibatan\DashboardMonitoring::class,
        ['Ekspor / Cetak' => ['cetak_kalender_keterlibatan', 'export_sebaran_fase']], []],
    'student data' => [\App\Filament\Resources\Siswas\Pages\ListSiswas::class,
        ['Kelola Data Siswa' => ['import', 'syncBranchKelas']], ['create']],
    'report administration' => [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj::class,
        ['Navigasi' => ['go_to_pelaksanaan', 'back'],
            'Administrasi LPJ' => ['cancel_submit_lpj', 'ubah_status_lpj_super_admin'],
            'Persetujuan' => ['approve_lpj', 'reject_lpj']],
        ['submit_lpj', 'status_lpj_indicator']],
    'honor approval' => [\App\Filament\Resources\HonorNonEkskurs\Pages\ViewHonorNonEkskur::class,
        ['Persetujuan' => ['approve', 'reject']], ['lihat_event']],
    'disbursement approval' => [\App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ViewPengajuanPencairanAnggaran::class,
        ['Persetujuan' => ['approve', 'reject']], []],
    'project approval' => [\App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja::class,
        ['Pengajuan' => ['ajukanProgram', 'ajukanEventTambahan'],
            'Persetujuan' => ['Reject project', 'approveProgramKU', 'approveProgramPlh', 'rejectProgramPlh'],
            'Navigasi' => ['daftarEventTambahan', 'lihat_perencanaan']],
        ['executive_director_notes', 'edit']],
    'additional event approval' => [\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class,
        ['Persetujuan' => ['setujui_unit', 'tolak_unit', 'setujui_ed', 'tolak_ed'],
            'Administrasi' => ['hapusEvent', 'batalkanPengajuan', 'hapusPengajuan']],
        ['panduan_event_tambahan', 'revisiEventTambahan', 'bukaEvent']],
    'management project approval' => [\App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewProjectManajemen::class,
        ['Persetujuan' => ['ApproveKeuangan', 'reject_event_keuangan']],
        ['kembali', 'edit', 'resubmitProposal', 'statusProposal']],
    'event categories' => [\App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan::class,
        ['Persetujuan' => ['submit_event_kepala_unit', 'reject_event', 'submit_event_unit', 'ApproveKeuangan', 'RejectED', 'ApproveYayasan', 'RejectYayasan', 'reject_event_keuangan'],
            'Eskalasi' => ['EskalasiKeED', 'EskalasiKeYayasan'],
            'Pengajuan' => ['submit_event', 'resubmit_event']],
        ['tambah_catatan', 'kembalikan_ke_perencanaan_super_admin', 'lihat_project', 'disubmit']],
    'class management' => [\App\Filament\Resources\Kelas\Pages\ViewKelas::class,
        ['Kelola Data' => ['edit', 'delete']], []],
    'implementation navigation' => [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPelaksanaan::class,
        ['Navigasi' => ['go_to_persiapan', 'go_to_lpj', 'back']], ['submit_pelaksanaan']],
    'preparation navigation' => [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPersiapan::class,
        ['Navigasi' => ['go_to_pelaksanaan', 'back']], ['submit_persiapan']],
]);

it('retains the original student import access and sync confirmation inside the group', function (string $role) {
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('SUPER_ADMIN')->andReturn($role === 'SUPER_ADMIN');
    $this->actingAs($user);
    $page = new \App\Filament\Resources\Siswas\Pages\ListSiswas;
    $page->cacheInteractsWithHeaderActions();
    $actions = $page->getCachedHeaderActions();
    $import = $page->getAction('import');
    $sync = $page->getAction('syncBranchKelas');

    expect($actions[0]->getLabel())->toBe('Kelola Data Siswa')
        ->and($actions[1]->getName())->toBe('create')
        ->and($import)->toBeInstanceOf(\EightyNine\ExcelImport\ExcelImportAction::class)
        ->and($import->isVisible())->toBe($role === 'SUPER_ADMIN')
        ->and($import->getLabel())->toBe('Import data siswa')
        ->and($sync->isConfirmationRequired())->toBeTrue()
        ->and($sync->getLabel())->toBe('Sync Branch Kelas')
        ->and($sync->isVisible())->toBeTrue();
})->with(['SUPER_ADMIN', 'PIC']);

it('preserves distinct LPJ admin availability and hides the group for other roles', function (string $role, bool $submitted) {
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('SUPER_ADMIN')->andReturn($role === 'SUPER_ADMIN');
    $this->actingAs($user);
    $record = new \App\Models\TanggalFrekuensiPelaksanaanProject;
    $record->lpj_submitted_at = $submitted ? '2026-10-29 10:00:00' : null;
    $page = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
    $page->record = $record;
    $page->cacheInteractsWithHeaderActions();
    $group = collect($page->getCachedHeaderActions())->first(fn ($action) => $action instanceof ActionGroup && $action->getLabel() === 'Administrasi LPJ');
    $group->record($record);
    $cancel = $page->getAction('cancel_submit_lpj')->record($record);
    $status = $page->getAction('ubah_status_lpj_super_admin')->record($record);

    expect($cancel->isVisible())->toBe($role === 'SUPER_ADMIN' && $submitted)
        ->and($cancel->isConfirmationRequired())->toBeTrue()
        ->and($status->isVisible())->toBe($role === 'SUPER_ADMIN')
        ->and($group->isVisible())->toBe($role === 'SUPER_ADMIN')
        ->and($page->getAction('import_penggunaan_anggaran')->isVisible())->toBeFalse();
})->with([
    ['SUPER_ADMIN', true], ['SUPER_ADMIN', false], ['PIC', true], ['PIC', false],
]);
