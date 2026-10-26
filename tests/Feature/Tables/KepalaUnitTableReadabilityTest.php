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

it('configures the original KEPALA_UNIT approval and scheduling tables', function (string $class, string $method, array $texts, array $optional) {
    // Reference-list queries use original migrations. Owners are in-memory model graphs;
    // this constructor test does not persist business records or exercise their SQL constraints.
    foreach ([
        '2025_11_04_062103_create_organizations_table.php',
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
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('KEPALA_UNIT', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => in_array('KEPALA_UNIT', (array) $roles, true));
    $user->shouldReceive('hasActiveRole')->andReturnUsing(fn ($roles) => in_array('KEPALA_UNIT', (array) $roles, true));
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->shouldReceive('defaultOrganization')->andReturn((new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit PIC']));
    $this->actingAs($user);


    $instance = new $class;
    $table = Table::make(new ReadableTableComponent);
    $table = (new ReflectionMethod($class, $method))->isStatic() ? $class::$method($table) : $instance->$method($table);
    foreach ($texts as $name) {
        expect($table->getColumn($name)->getExtraAttributes()['class'])->toContain('table-readable-text')
            ->and($table->getColumn($name)->getCharacterLimit())->toBeNull();
    }
    foreach ($optional as $name) {
        expect($table->getColumn($name)->isToggledHiddenByDefault())->toBeTrue();
    }
    if ($class === \App\Filament\Resources\ApprovalProposals\Tables\ApprovalProposalsTable::class) {
        $record = (new \App\Models\ApprovalProposal)->setRawAttributes(['id' => 42, 'id_tanggal_pelaksanaan_kegiatan' => 20, 'status_approved' => \App\Enums\StatusApprovalProposal::DIAJUKAN->value]);
        $action = $table->getAction('submit_event');
        expect($action->record($record)->isVisible())->toBeTrue();
        $record->status_approved = \App\Enums\StatusApprovalProposal::DIREJECT_KEPALA_UNIT;
        expect($action->record($record)->isVisible())->toBeFalse();
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        expect($table->getColumn('tanggalPelaksanaanKegiatan.nama_kegiatan')->record($record)->getUrl())
            ->toBe(\App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => 20]));
    }
})->with([
    [\App\Filament\Pages\ProgramKerja\AjukanKePlh::class, 'table', ['nama_program_kerja'], []],
    [\App\Filament\Pages\ProgramKerja\ApprovalProjectReport::class, 'table', ['programKerja.organization.nama_organization', 'programKerja.nama_program_kerja', 'pic'], []],
    [\App\Filament\Pages\Event\ApprovalPerencanaan::class, 'table', ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'employee.nama'], []],
    [\App\Filament\Pages\Event\MonitoringEvent::class, 'table', ['nama_kegiatan', 'statusWarnaKegiatan.status', 'programKerja.organization.nama_organization', 'employee.nama'], []],
    [\App\Filament\Pages\Honor\ApprovalHonorKepalaUnit::class, 'table', ['tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization', 'tanggalPelaksanaanKegiatan.nama_kegiatan', 'kegiatan', 'nama_employee'], ['tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization']],
    [\App\Filament\Pages\Penjadwalan\ManageEffectiveWeeks::class, 'table', ['penjadwalanEfektif.kelas.nama_kelas'], ['penjadwalanEfektif.kelas.nama_kelas']],
    [\App\Filament\Resources\ApprovalProgramKerjas\Tables\ApprovalProgramKerjasTable::class, 'configure', ['nama_program_kerja'], []],
    [\App\Filament\Resources\ApprovalProposals\Tables\ApprovalProposalsTable::class, 'configure', ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'programKerja.nama_program_kerja', 'tanggalPelaksanaanKegiatan.employee.nama'], []],
    [\App\Filament\Resources\Kelas\Tables\KelasTable::class, 'configure', ['nama_kelas'], []],
    [\App\Filament\Resources\PenjadwalanAktivitas\Tables\PenjadwalanAktivitasTable::class, 'configure', ['nama', 'organisasi.nama_organization'], []],
    [\App\Filament\Widgets\Penjadwalan\JpKelasStatusTableWidget::class, 'table', ['nama_kelas'], []],
    [\App\Filament\Widgets\Penjadwalan\JpMingguanTableWidget::class, 'table', ['nama_kelas'], []],
    [\App\Filament\Widgets\Penjadwalan\TopDemandProjectWidget::class, 'table', ['nama_kegiatan', 'programKerja.nama_program_kerja', 'programKerja.organization.nama_organization', 'kelas_target', 'demand_jp_per_kelas'], ['programKerja.nama_program_kerja']],
]);

it('keeps full class names, student counts and JP values with the original actions and optional audit dates', function () {
    $test = \Livewire\Livewire::test(\Tests\Fixtures\KepalaUnitKelasReadabilityComponent::class)
        ->assertSee(\Tests\Fixtures\KepalaUnitKelasReadabilityComponent::NAME)
        ->assertSee('REFERENSIABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ')
        ->assertSee('32')->assertSee('40')->assertSee('35')
        ->assertTableActionExists('view')->assertTableActionExists('edit');
    expect(array_keys($test->instance()->getTable()->getVisibleColumns()))->not->toContain('created_at');
    $state = $test->get('tableColumns');
    foreach ($state as &$column) {
        if ($column['name'] === 'created_at') {
            $column['isToggled'] = true;
        }
    }
    unset($column);
    $test->call('applyTableColumnManager', $state);
    expect(array_keys($test->instance()->getTable()->getVisibleColumns()))->toContain('created_at');
});

it('renders full scheduling breakdown labels and holiday names without dropping numeric supply', function () {
    $html = view('filament.widgets.penjadwalan.penjadwalan-scorecard-detail-modal', [
        'data' => \Tests\Fixtures\KepalaUnitSchedulingReadabilityData::data(),
    ])->render();
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//table[contains(@class, "table-readable-headings")]')->length)->toBe(2);
    foreach ([\Tests\Fixtures\KepalaUnitKelasReadabilityComponent::NAME, \Tests\Fixtures\KepalaUnitSchedulingReadabilityData::UNIT, \Tests\Fixtures\KepalaUnitSchedulingReadabilityData::HOLIDAY] as $text) {
        expect($xpath->query('//td[contains(@class, "table-readable-text") and contains(., "'.$text.'")]')->length)->toBeGreaterThan(0);
    }
    expect($html)->toContain('1200', '120', '1320');
});

it('preserves both conflict project destinations and full labels on the original detail page', function () {
    \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
    $unit = (new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit Saya']);
    $other = (new Organization)->setRawAttributes(['id' => 2, 'nama_organization' => 'Unit Lain']);
    \Livewire\Livewire::test(\Tests\Fixtures\KepalaUnitConflictReadabilityPage::class, ['unitA' => $unit, 'unitB' => $other])
        ->assertSee(\Tests\Fixtures\KepalaUnitKelasReadabilityComponent::NAME)
        ->assertSee(\Tests\Fixtures\KepalaUnitSchedulingReadabilityData::HOLIDAY)
        ->assertSee(route('filament.admin.resources.program-kerjas.view', 10))
        ->assertSee(route('filament.admin.resources.program-kerjas.view', 20));
});

it('renders the remaining conditional scheduling tables with full labels and original metrics', function () {
    foreach (\Tests\Fixtures\KepalaUnitSchedulingReadabilityData::variants() as $data) {
        $html = view('filament.widgets.penjadwalan.penjadwalan-scorecard-detail-modal', ['data' => $data])->render();
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new DOMXPath($dom);
        expect($xpath->query('//td[contains(@class, "table-readable-text") and contains(., "'.\Tests\Fixtures\KepalaUnitSchedulingReadabilityData::HOLIDAY.'")]')->length)->toBeGreaterThan(0);
        expect($html)->toContain(match ($data['type']) {
            'jp_demand' => '120', 'prioritas_events' => '100%', 'jadwal_bentrok' => '3 Kali',
        });
    }
});

it('merges tanggal, jam_mulai, and jam_selesai into a single column in ApprovalHonorKepalaUnit', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->id = 7;
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('KEPALA_UNIT', (array) $roles, true));
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->setRelation('organization', (new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit Test']));
    $this->actingAs($user);

    $page = new \App\Filament\Pages\Honor\ApprovalHonorKepalaUnit;
    $table = $page->table(Table::make(new ReadableTableComponent));
    $columns = $table->getColumns();

    expect(array_key_exists('tanggal', $columns))->toBeTrue()
        ->and(array_key_exists('jam_mulai', $columns))->toBeFalse()
        ->and(array_key_exists('jam_selesai', $columns))->toBeFalse()
        ->and($columns['tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization']->isToggleable())->toBeTrue()
        ->and($columns['tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization']->isToggledHiddenByDefault())->toBeTrue();

    $col = $columns['tanggal'];
    expect($col->getLabel())->toBe('Tanggal & Jam');

    $record = (new \App\Models\HonorNonEkskur)->setRawAttributes([
        'tanggal' => '2026-10-24',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '10:00:00',
    ]);
    $col->record($record);
    expect($col->getDescriptionBelow())->toBe('08:00 - 10:00');
});
