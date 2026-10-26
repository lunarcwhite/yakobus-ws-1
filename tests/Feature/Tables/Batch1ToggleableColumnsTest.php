<?php

use App\Filament\Resources\Ekstrakurikulers\Tables\EkstrakurikulersTable;
use App\Filament\Resources\Organizations\Tables\OrganizationsTable;
use App\Filament\Resources\PengajuanPencairanAnggarans\Tables\PengajuanPencairanAnggaransTable;
use App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable;
use App\Models\Organization;
use App\Models\User;
use Filament\Tables\Table;
use Tests\Fixtures\ReadableTableComponent;

it('configures Batch 1 tables with toggleable columns hidden by default for compact initial view', function (string $class, string $method, array $expectedHiddenByDefault, array $expectedVisibleByDefault) {
    foreach ([
        '2025_11_04_062103_create_organizations_table.php',
        '2025_11_05_085843_create_employees_table.php',
        '2025_11_06_041803_create_perans_table.php',
        '2025_11_06_041903_create_darcis_table.php',
        '2026_05_12_111218_create_group_ceks_table.php',
    ] as $migration) {
        (require database_path('migrations/'.$migration))->up();
    }

    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['SUPER_ADMIN', 'KEUANGAN'])) > 0);
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['SUPER_ADMIN', 'KEUANGAN'])) > 0);
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->setRelation('organization', (new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit Test']));
    $this->actingAs($user);

    $component = new ReadableTableComponent;
    $table = Table::make($component);
    $table = (new ReflectionMethod($class, $method))->isStatic()
        ? $class::$method($table)
        : (new $class)->$method($table);

    foreach ($expectedHiddenByDefault as $columnName) {
        $column = $table->getColumn($columnName);
        expect($column)->not->toBeNull("Column {$columnName} should exist in {$class}")
            ->and($column->isToggleable())->toBeTrue("Column {$columnName} should be toggleable")
            ->and($column->isToggledHiddenByDefault())->toBeTrue("Column {$columnName} should be hidden by default");
    }

    foreach ($expectedVisibleByDefault as $columnName) {
        $column = $table->getColumn($columnName);
        expect($column)->not->toBeNull("Column {$columnName} should exist in {$class}")
            ->and($column->isToggledHiddenByDefault())->toBeFalse("Column {$columnName} should be visible by default");
    }
})->with([
    'ProgramKerjasTable' => [
        ProgramKerjasTable::class,
        'configure',
        ['aktor.employee.nama', 'kelengkapan_data', 'tahunPelajaran.tahun_pelajaran', 'created_at'],
        ['nama_program_kerja', 'anggaran_project', 'status_approval'],
    ],
    'EkstrakurikulersTable' => [
        EkstrakurikulersTable::class,
        'configure',
        ['tempat_pelaksanaan', 'minimal_kuota', 'is_pilihan_1', 'is_pilihan_2', 'programKerja.anggaran'],
        ['nama_ekskul', 'organization.nama_organization', 'kategori', 'kuota', 'fee_pertemuan', 'is_wajib', 'is_active'],
    ],
    'OrganizationsTable' => [
        OrganizationsTable::class,
        'configure',
        ['nama_organization_full', 'anggaran_awal', 'anggaran_per_siswa', 'anggaran_event_peserta_didik', 'tanggal_kunci_design_phase'],
        ['nama_organization', 'kategori', 'anggaran_organization', 'jumlah_siswa'],
    ],
    'TanggalPelaksanaanKegiatansTable' => [
        TanggalPelaksanaanKegiatansTable::class,
        'configure',
        ['tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan', 'frekuensi'],
        ['tenggat_waktu', 'nama_kegiatan', 'jadwal_pelaksanaan', 'total_budget', 'status_perencanaan'],
    ],
    'PengajuanPencairanAnggaransTable' => [
        PengajuanPencairanAnggaransTable::class,
        'configure',
        [
            'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran',
            'keterangan_kebutuhan_anggaran',
            'ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank',
            'tanggal_dibutuhkan',
        ],
        [
            'tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization',
            'tanggalPelaksanaanKegiatan.nama_kegiatan',
            'jenis_pencairan_anggaran',
            'total_pencairan',
            'submitted_at',
        ],
    ],
]);
