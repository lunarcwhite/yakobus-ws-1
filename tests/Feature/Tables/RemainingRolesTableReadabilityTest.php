<?php

use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\ReadableTableComponent;

it('configures remaining role tables using explicit original columns', function (string $class, string $method, array $texts, array $optional) {
    // Reference-list queries use original migrations. Owners are in-memory model graphs;
    // this constructor test does not persist business records or exercise their SQL constraints.
    foreach ([
        '2025_11_04_062103_create_organizations_table.php',
        '2025_12_11_104103_create_tanggal_terakhir_approval_plhs_table.php',
        '2026_02_06_135127_create_kelas_table.php',
        '2025_12_05_100724_create_pj_categories_table.php',
        '2025_11_04_044553_create_kategori_item_anggarans_table.php',
        '2025_11_05_085843_create_employees_table.php',
        '2025_11_06_024609_create_kepala_units_table.php',
        '2025_12_01_140704_add_user_id_to_employee_table.php',
        '2026_05_14_075500_add_field_email_and_main_branch_on_employee_table.php',
        '2025_11_06_041803_create_perans_table.php',
        '2025_11_06_041903_create_darcis_table.php',
        '2026_05_12_111218_create_group_ceks_table.php',
        '2025_11_07_075524_create_program_kerjas_table.php',
        '2026_03_13_141323_add_soft_deletes_on_program_kerja_table.php',
        '2025_11_07_075533_create_tanggal_pelaksanaan_kegiatans_table.php',
        '2026_04_08_152001_add_field_lokasi_and_id_employee_on_tanggal_pelaksanaan_kegiatan_table.php',
        '2025_11_07_080240_create_aktors_table.php',
    ] as $migration) {
        (require database_path('migrations/'.$migration))->up();
    }
    // Schema drift: no local migration defines this existing column. Read-only
    // Schema::getColumns on 2026-10-23 verified tinyint(1) NOT NULL DEFAULT 1.
    // SQLite boolean is the integer affinity adaptation; no MySQL equivalence claim.
    \Illuminate\Support\Facades\Schema::table('tanggal_pelaksanaan_kegiatan', function ($table) {
        $table->boolean('is_active')->default(1);
    });
    DB::table('employee')->insert(['id' => 7, 'nama' => 'PIC Pengujian', 'user_id' => 41]);
    $employee = Employee::findOrFail(7);
    $user = Mockery::mock(User::class)->makePartial();
    $user->id = 41;
    $user->setRelation('employee', $employee);
    $user->setRelation('organization', (new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit PIC']));
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('PENGURUS_YAYASAN', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => in_array('PENGURUS_YAYASAN', (array) $roles, true));
    $user->shouldReceive('hasActiveRole')->andReturnUsing(fn ($roles) => in_array('PENGURUS_YAYASAN', (array) $roles, true));
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->shouldReceive('defaultOrganization')->andReturn((new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit PIC']));
    $this->actingAs($user);



    \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
    $instance = new $class;
    if ($instance instanceof \App\Filament\Pages\Event\MonitoringTanggalPelaksanaan) {
        $instance->record = 20;
    }
    if ($instance instanceof \Filament\Resources\RelationManagers\RelationManager) {
        $instance->ownerRecord = (new Organization)->setRawAttributes(['id' => 1]);
    }
    $table = Table::make(new ReadableTableComponent);
    $table = (new ReflectionMethod($class, $method))->isStatic() ? $class::$method($table) : $instance->$method($table);
    expect($table->getColumns())->not->toBeEmpty();
    foreach ($table->getColumns() as $column) {
        expect($column->canHeaderWrap())->toBeTrue();
    }
    foreach ($texts as $name) {
        expect($table->getColumn($name)->getExtraAttributes()['class'])->toContain('table-readable-text')
            ->and($table->getColumn($name)->getCharacterLimit())->toBeNull();
    }
    foreach ($optional as $name) {
        expect($table->getColumn($name)->isToggledHiddenByDefault())->toBeTrue();
    }
})->with(\Tests\Fixtures\RemainingRolesReadabilityProfiles::tables());


it('renders full employee identities and restores supporting contact columns through the column manager', function () {
    $test = \Livewire\Livewire::test(\Tests\Fixtures\RemainingRoleEmployeeReadabilityComponent::class)
        ->assertSee(\Tests\Fixtures\RemainingRoleDetailData::NAME.' 7')
        ->assertSee(\Tests\Fixtures\RemainingRoleDetailData::REFERENCE)
        ->assertTableActionExists('edit');
    expect(array_keys($test->instance()->getTable()->getVisibleColumns()))->not->toContain('email', 'mobile_phone', 'job_level');
    $state = $test->get('tableColumns');
    foreach ($state as &$column) {
        if (in_array($column['name'], ['email', 'mobile_phone', 'job_level'], true)) {
            $column['isToggled'] = true;
        }
    }
    unset($column);
    $test->call('applyTableColumnManager', $state)
        ->assertSee('pegawai.pendamping.lintas.unit@example.test')->assertSee('081234567890')->assertSee('Koordinator Lintas Unit');
});

it('preserves purchasing destinations and prevents impersonation for each requested role', function (string $role) {
    $user = Mockery::mock(User::class)->makePartial();
    $user->id = 41;
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array($role, (array) $roles, true));
    $this->actingAs($user);
    \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
    $page = new \App\Filament\Pages\ProgramKerja\PurchasingProject;
    $table = $page->table(Table::make(new ReadableTableComponent));
    $record = (new ProgramKerja)->setRawAttributes(['id' => 10]);
    expect($table->getAction('Cetak Project')->record($record)->getUrl())->toBe(route('purchasing.cetak-satu', ['id' => $record]))
        ->and($table->getAction('Cetak Project')->shouldOpenUrlInNewTab())->toBeTrue()
        ->and($table->getAction('Lihat Project')->record($record)->getUrl())->toBe(\App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $record]))
        ->and(\App\Filament\Pages\ProgramKerja\PurchasingProject::shouldRegisterNavigation())->toBe($role === 'PURCHASING');
    $table = \App\Filament\Resources\Users\Tables\UsersTable::configure(Table::make(new ReadableTableComponent));
    expect($table->getAction('impersonate')->record((new User)->setRawAttributes(['id' => 42]))->isVisible())->toBeFalse();
})->with(['MANAJEMEN', 'PENGURUS_YAYASAN', 'PURCHASING', 'UNIT', 'YAYASAN']);

it('renders every monitoring table with full labels and unchanged metric values', function (string $type, int $count) {
    $html = view('filament.widgets.monitoring.monitoring-scorecard-detail-modal', [
        'data' => \Tests\Fixtures\RemainingRoleDetailData::monitoring($type),
    ])->render();
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//table[contains(@class, "table-readable-headings")]')->length)->toBe($count)
        ->and($xpath->query('//td[contains(@class, "table-readable-text") and contains(., "'.\Tests\Fixtures\RemainingRoleDetailData::NAME.'")]')->length)->toBeGreaterThan(0);
    if ($type === 'capaian_output') {
        expect($html)->toContain('/admin/program-kerjas/10', 'table-action-cell');
    }
})->with([['total_project', 1], ['total_event', 1], ['capaian_outcome', 1], ['capaian_output', 1], ['partisipasi_peserta', 1], ['sebaran_fase', 2], ['keterlibatan_panitia', 2]]);

it('keeps full activity differences and evaluation labels with original values and links', function () {
    $activity = \Tests\Fixtures\RemainingRoleDetailData::activity();
    foreach ([
        ['filament.widgets.activity-log-detail-modal', ['record' => $activity]],
        ['filament.components.history-table', ['activities' => collect([$activity])]],
        ['filament.pages.evaluasi-kuartal.detail-modal', ['data' => \Tests\Fixtures\RemainingRoleDetailData::evaluation()]],
    ] as [$view, $data]) {
        $html = view($view, $data)->render();
        expect($html)->toContain('table-readable-headings', 'table-readable-text', \Tests\Fixtures\RemainingRoleDetailData::REFERENCE);
        if ($view === 'filament.pages.evaluasi-kuartal.detail-modal') {
            expect($html)->toContain('Rp 2.000.000', '#modal-event-1', '#modal-event-8', 'table-action-cell');
        } else {
            expect($html)->toContain('Nama Sebelumnya');
        }
    }
});

it('keeps complete timeline tasks, outputs, responsible people and attachments', function () {
    $item = (object) [
        'input_phase' => 'Planning', 'kegiatan' => \Tests\Fixtures\RemainingRoleDetailData::NAME,
        'output' => \Tests\Fixtures\RemainingRoleDetailData::REFERENCE,
        'rencana_mulai' => '2026-10-23', 'rencana_selesai' => '2026-10-24', 'aktual_selesai' => null,
        'employee' => (object) ['nama' => \Tests\Fixtures\RemainingRoleDetailData::NAME],
        'status' => 0, 'url_file' => 'lampiran/tugas.pdf',
    ];
    $query = Mockery::mock();
    $query->shouldReceive('orderByRaw')->once()->andReturnSelf();
    $query->shouldReceive('get')->once()->andReturn(collect([$item]));
    $record = Mockery::mock();
    $record->shouldReceive('linimasaProgramKerja')->once()->andReturn($query);
    $html = view('filament.components.linimasa-detail', ['record' => $record, 'fase' => 'Perencanaan'])->render();
    expect($html)->toContain('table-readable-headings', 'table-readable-text', \Tests\Fixtures\RemainingRoleDetailData::NAME, \Tests\Fixtures\RemainingRoleDetailData::REFERENCE, 'lampiran/tugas.pdf', 'Belum Selesai');
});
