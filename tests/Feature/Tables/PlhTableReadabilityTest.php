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

it('configures all original PLH tables with explicit readable profiles', function (string $class, string $method, array $texts, array $optional) {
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
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('PLH', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => in_array('PLH', (array) $roles, true));
    $user->shouldReceive('hasActiveRole')->andReturnUsing(fn ($roles) => in_array('PLH', (array) $roles, true));
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->shouldReceive('defaultOrganization')->andReturn((new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit PIC']));
    $this->actingAs($user);


    $instance = new $class;
    if ($instance instanceof \Filament\Resources\RelationManagers\RelationManager) {
        $instance->ownerRecord = (new Organization)->setRawAttributes(['id' => 1]);
    }
    $table = Table::make(new ReadableTableComponent);
    $table = (new ReflectionMethod($class, $method))->isStatic() ? $class::$method($table) : $instance->$method($table);
    foreach ($texts as $name) {
        expect($table->getColumn($name)->getExtraAttributes()['class'])->toContain('table-readable-text')
            ->and($table->getColumn($name)->getCharacterLimit())->toBeNull();
    }
    foreach ($optional as $name) {
        expect($table->getColumn($name)->isToggledHiddenByDefault())->toBeTrue();
    }
    if ($class === \App\Filament\Resources\Organizations\Tables\OrganizationsTable::class) {
        expect($table->getColumn('is_active')->isHidden())->toBeTrue()
            ->and($table->getColumn('is_active')->isToggleable())->toBeFalse();
    }
    if ($class === \App\Filament\Resources\ApprovalProgramKerjaPLHS\Tables\ApprovalProgramKerjaPLHSTable::class) {
        $record = (new Organization)->setRawAttributes(['id' => 1, 'belum_diapprove_count' => 2]);
        expect($table->getAction('approveUnit')->record($record)->isVisible())->toBeTrue()
            ->and($table->getAction('rejectUnit')->record($record)->isVisible())->toBeTrue();
        $record->belum_diapprove_count = 0;
        expect($table->getAction('approveUnit')->record($record)->isVisible())->toBeFalse()
            ->and($table->getAction('rejectUnit')->record($record)->isVisible())->toBeFalse();
    }
})->with([
    [\App\Filament\Resources\ApprovalProgramKerjaPLHS\Tables\ApprovalProgramKerjaPLHSTable::class, 'configure', ['nama_organization'], []],
    [\App\Filament\Resources\Organizations\Tables\OrganizationsTable::class, 'configure', ['nama_organization', 'nama_organization_full'], ['nama_organization_full', 'anggaran_awal', 'anggaran_per_siswa', 'anggaran_event_peserta_didik', 'tanggal_kunci_design_phase']],
    [\App\Filament\Resources\Organizations\RelationManagers\ActivitiesRelationManager::class, 'table', ['description', 'causer.name'], []],
    [\App\Filament\Resources\KepalaUnits\Tables\KepalaUnitsTable::class, 'configure', ['organization.nama_organization', 'employee.nama'], []],
    [\App\Filament\Resources\MppTeacherAssignment\MppTeacherAssignmentResource::class, 'table', ['organization.nama_organization', 'employee_name', 'employee.branchKelas.nama_branch', 'job_position_name', 'employee_main_branch', 'mpp_structurals'], ['employee_main_branch', 'mpp_structurals']],
    [\App\Filament\Widgets\TujuanStrategis\TujuanStrategisDetailWidget::class, 'table', ['tujuan_strategis'], []],
    [\App\Filament\Pages\ProgramKerja\PengembanganProject::class, 'table', ['programKerja.nama_program_kerja', 'programKerja.organization.nama_organization', 'pic'], []],
]);

it('renders each scorecard variant with complete text, numbers and original destination links', function (string $case) {
    $data = \Tests\Fixtures\PlhScorecardReadabilityData::cases()[$case];
    $key = $data['key'] ?? $case;
    $html = view('filament.widgets.scorecard.scorecard-detail-modal', ['data' => $data, 'key' => $key])->render();
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//table[contains(@class, "table-readable-headings")]')->length)->toBe(1);
    if ($key === 'budget_pelaporan') {
        expect($html)->toContain('Oktober', 'Rp 12.500.000', 'Rp 10.000.000', 'Rp 7.500.000', '60%', '75%');
    } else {
        $name = \Tests\Fixtures\PlhScorecardReadabilityData::NAME;
        expect($xpath->query('//td[contains(@class, "table-readable-text") and contains(., "'.$name.'")]')->length)->toBeGreaterThan(0);
    }
    if (in_array($key, ['budget_pelaksanaan', 'approval_ed', 'approval_ku', 'approval_keuangan'], true)) {
        expect($html)->toContain('Rp 12.500.000');
    }
    if (!in_array($key, ['budget_pelaksanaan', 'budget_pelaporan'], true)) {
        expect($xpath->query('//a[@href="/admin/program-kerjas/10" and @target="_blank"]')->length)->toBeGreaterThan(0)
            ->and($html)->toContain('table-action-cell');
    }
})->with(array_keys(\Tests\Fixtures\PlhScorecardReadabilityData::cases()));

it('preserves the existing conditional access to project development for PLH', function (?string $organization, bool $allowed) {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('defaultOrganization')->andReturn($organization === null ? null : (new Organization)->setRawAttributes(['nama_organization' => $organization]));
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('PLH', (array) $roles, true));
    $this->actingAs($user);
    expect(\App\Filament\Pages\ProgramKerja\PengembanganProject::canAccess())->toBe($allowed);
})->with([[null, true], ['HR', true], ['Unit Pendidikan', false]]);

it('keeps MPP supporting columns available through the original column manager', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->id = 41;
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('PLH', (array) $roles, true));
    $this->actingAs($user);
    $test = \Livewire\Livewire::test(\Tests\Fixtures\PlhMppReadabilityComponent::class)
        ->assertSee('Pengajar Pendamping Pengembangan Kompetensi Peserta Didik Lintas Jenjang');
    expect(array_keys($test->instance()->getTable()->getVisibleColumns()))->not->toContain('employee_main_branch', 'mpp_structurals');
    $state = $test->get('tableColumns');
    foreach ($state as &$column) {
        if (in_array($column['name'], ['employee_main_branch', 'mpp_structurals'], true)) {
            $column['isToggled'] = true;
        }
    }
    unset($column);
    $test->call('applyTableColumnManager', $state)
        ->assertSee('Cabang Utama Pendidikan')->assertSee('Koordinator Kegiatan Lintas Unit');
    expect(array_keys($test->instance()->getTable()->getVisibleColumns()))->toContain('employee_main_branch', 'mpp_structurals');
});
