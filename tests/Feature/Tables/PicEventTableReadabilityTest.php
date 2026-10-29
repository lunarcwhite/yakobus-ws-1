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

it('preserves the real PIC_EVENT workflow tables while applying explicit readability profiles', function (string $class, array $textColumns, array $optionalColumns) {
    // Reference-list queries use original migrations. Owners are in-memory model graphs;
    // this constructor test does not persist business records or exercise their SQL constraints.
    foreach ([
        '2025_11_04_062103_create_organizations_table.php',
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
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('PIC_EVENT', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => in_array('PIC_EVENT', (array) $roles, true));
    $user->shouldReceive('hasActiveRole')->andReturnUsing(fn ($roles) => in_array('PIC_EVENT', (array) $roles, true));
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->shouldReceive('defaultOrganization')->andReturn((new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit PIC']));
    $this->actingAs($user);


    $instance = new $class;
    if (property_exists($instance, 'record')) {
        $instance->record = 20;
    }
    if ($instance instanceof \Filament\Resources\RelationManagers\RelationManager) {
        $instance->ownerRecord = (new \App\Models\PengajuanPencairanAnggaran)->setRawAttributes(['id' => 20, 'jenis_pencairan_anggaran' => 'Cash']);
        expect($instance->isReadOnly())->toBeTrue();
    }
    $table = Table::make(new ReadableTableComponent);
    $table = (new ReflectionMethod($class, 'table'))->isStatic() ? $class::table($table) : $instance->table($table);
    foreach ($textColumns as $name) {
        $column = $table->getColumn($name);
        expect($column->getExtraAttributes()['class'])->toContain('table-readable-text')
            ->and($column->getCharacterLimit())->toBeNull();
    }
    foreach ($optionalColumns as $name) {
        expect($table->getColumn($name)->isToggledHiddenByDefault())->toBeTrue();
    }
    if (in_array($class, [\App\Filament\Pages\Event\TabelPersiapanEvent::class, \App\Filament\Pages\Event\TabelPenggunaanAnggaran::class, \App\Filament\Pages\Anggaran\PengajuanAnggaran::class], true)) {
        expect($table->getQuery()->toSql())->toContain('id_employee')
            ->and($table->getQuery()->getBindings())->toContain(7);
    }
})->with([
    [\App\Filament\Pages\Event\TabelPersiapanEvent::class, ['nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], ['tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan']],
    [\App\Filament\Pages\Event\TabelPenggunaanAnggaran::class, ['nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], ['tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan']],
    [\App\Filament\Pages\Anggaran\PengajuanAnggaran::class, ['nama_kegiatan'], []],
    [\App\Filament\Pages\Honor\HonorEvent::class, ['nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], ['employee.nama', 'tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan']],
    [\App\Filament\Pages\Event\ListFrekuensiPersiapan::class, ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], []],
    [\App\Filament\Pages\Event\ListFrekuensiPelaksanaan::class, ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], []],
    [\App\Filament\Pages\Event\ListFrekuensiLpj::class, ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], []],
    [\App\Filament\Pages\Event\ListFrekuensiPenggunaanAnggaran::class, ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], []],
    [\App\Filament\Resources\PengajuanPencairanAnggarans\RelationManagers\PengajuanAnggaranDiambilRelationManager::class, ['nama_yang_mengambil', 'no_kwitansi', 'keterangan'], []],
]);

it('renders full cash notes and preserves the original print destination for PIC_EVENT', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->id = 41;
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('PIC_EVENT', (array) $roles, true));
    $this->actingAs($user);
    \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
    \Livewire\Livewire::test(\Tests\Fixtures\PicEventCashReadabilityComponent::class)
        ->assertSee(\Tests\Fixtures\PicEventCashReadabilityComponent::DESCRIPTION)
        ->assertSee('KWITANSIABCDEFGHIJKLMNOPQRSTUVWXYZ01234567890123456789')
        ->assertTableActionHasUrl('cetak', route('cetak.pengambilan-dana', 1), '1')
        ->assertTableActionHasUrl('cetak', route('cetak.pengambilan-dana', 2), '2');
});

it('lets PIC_EVENT restore both supporting preparation dates through the real column chooser', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->setRelation('employee', (new Employee)->setRawAttributes(['id' => 7]));
    $user->shouldReceive('hasActiveRole')->andReturn(false);
    $this->actingAs($user);

    $test = \Livewire\Livewire::test(\Tests\Fixtures\PicEventPreparationReadabilityComponent::class);
    $visible = fn () => array_keys($test->instance()->getTable()->getVisibleColumns());
    expect($visible())->toContain('nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan', 'total_budget')
        ->not->toContain('tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan');
    $queryBefore = $test->instance()->getTable()->getQuery()->toSql();
    $bindingsBefore = $test->instance()->getTable()->getQuery()->getBindings();
    $state = $test->get('tableColumns');
    foreach ($state as &$column) {
        if (in_array($column['name'], ['tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan'], true)) {
            $column['isToggled'] = true;
        }
    }
    unset($column);
    $test->call('applyTableColumnManager', $state);
    expect($visible())->toContain('tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan')
        ->and($test->instance()->getTable()->getQuery()->toSql())->toBe($queryBefore)
        ->and($test->instance()->getTable()->getQuery()->getBindings())->toBe($bindingsBefore);
});

it('renders all execution modal tabs with full descriptive cells and unchanged attendance status', function () {
    $html = view('filament.components.pelaksanaan-detail-modal', [
        'data' => \Tests\Fixtures\PicEventExecutionReadabilityData::data(), 'initialTab' => 'panitia',
    ])->render();
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//table[contains(@class, "table-readable-headings")]')->length)->toBe(4);
    foreach (['peserta', 'panitia', 'sdm', 'rundown'] as $tab) {
        expect($html)->toContain("activeTab === '{$tab}'");
    }
    foreach ([\Tests\Fixtures\PicEventExecutionReadabilityData::NAME, \Tests\Fixtures\PicEventExecutionReadabilityData::TASK, \Tests\Fixtures\PicEventExecutionReadabilityData::REFERENCE] as $text) {
        expect($xpath->query('//td[contains(@class, "table-readable-text") and contains(., "'.$text.'")]')->length)->toBeGreaterThan(0);
    }
    expect($html)->toContain('✓ Hadir', '✗ Tidak Hadir', '✓ Tersampaikan', 'Sesuai Rencana');
});
