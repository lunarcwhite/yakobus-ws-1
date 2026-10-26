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

it('configures each real PIC and PIC_EVENT page and detail table with explicit readable columns', function (string $class, string $ownerType, array $textColumns, array $optionalColumns, string $role) {
    // Reference-list queries use original migrations. Owners are in-memory model graphs;
    // this constructor test does not persist business records or exercise their SQL constraints.
    foreach ([
        '2025_11_04_062103_create_organizations_table.php',
        '2025_11_05_085843_create_employees_table.php',
        '2025_11_06_024609_create_kepala_units_table.php',
        '2025_12_01_140704_add_user_id_to_employee_table.php',
        '2026_05_14_075500_add_field_email_and_main_branch_on_employee_table.php',
        '2025_11_06_041803_create_perans_table.php',
        '2025_11_06_041903_create_darcis_table.php',
        '2026_05_12_111218_create_group_ceks_table.php',
        '2025_11_07_075524_create_program_kerjas_table.php',
        '2026_03_13_141323_add_soft_deletes_on_program_kerja_table.php',
        '2026_04_09_150748_create_program_kerja_investasis_table.php',
        '2026_04_09_152102_add_foreign_on_program_kerja_investasi_table.php',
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
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array($role, (array) $roles, true));
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => in_array($role, (array) $roles, true));
    $user->shouldReceive('hasActiveRole')->andReturnUsing(fn ($roles) => in_array($role, (array) $roles, true));
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->shouldReceive('defaultOrganization')->andReturn((new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit PIC']));
    $this->actingAs($user);

    $program = (new ProgramKerja)->setRawAttributes(['id' => 10, 'id_organization' => 1]);
    $event = (new TanggalPelaksanaanKegiatan)->setRawAttributes(['id' => 20, 'id_program_kerja' => 10, 'id_employee' => 7]);
    $frequency = (new TanggalFrekuensiPelaksanaanProject)->setRawAttributes(['id' => 30, 'id_tanggal_pelaksanaan_kegiatan' => 20, 'id_employee' => 7]);
    $program->setRelation('organization', (new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit PIC']))
        ->setRelation('aktor', collect())->setRelation('tanggalPelaksanaanKegiatan', collect([$event]));
    $event->setRelation('programKerja', $program)->setRelation('employee', $employee)
        ->setRelation('linimasaProgramKerja', collect())->setRelation('anggaranProgramKerja', collect());
    $frequency->setRelation('tanggalPelaksanaanKegiatan', $event)->setRelation('employee', $employee)
        ->setRelation('approvalLpj', null);

    $instance = new $class;
    if ($ownerType !== 'page') {
        $instance->ownerRecord = match ($ownerType) {
            'program' => $program, 'event' => $event, 'frequency' => $frequency,
        };
    }
    $table = Table::make(new ReadableTableComponent);
    $table = (new ReflectionMethod($class, 'table'))->isStatic()
        ? $class::table($table)
        : $instance->table($table);

    expect($table->getColumns())->not->toBeEmpty();
    foreach ($textColumns as $name) {
        $column = $table->getColumn($name);
        if (str_ends_with($class, '\\LinimasaProgramKerjaRelationManager')) {
            $column->record((new \App\Models\LinimasaProgramKerja)->setRawAttributes(['slug' => 'linimasa', 'input_phase' => 'Planning']));
        } elseif (str_ends_with($class, '\\LinimasaEventFrekuensiRelationManager')) {
            $column->record((new \App\Models\LinimasaEventFrekuensi)->setRawAttributes(['slug' => 'linimasa', 'input_phase' => 'Preparation']));
        }
        expect($column->getExtraAttributes()['class'])->toContain('table-readable-text')
            ->and($column->getCharacterLimit())->toBeNull();
    }
    foreach ($optionalColumns as $name) {
        expect($table->getColumn($name)->isToggledHiddenByDefault())->toBeTrue();
    }
})->with([
    [\App\Filament\Pages\Event\LpjEvent::class, 'page', ['nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], ['tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan']],
    [\App\Filament\Pages\Event\NonaktifEvent::class, 'page', ['nama_kegiatan', 'programKerja.nama_program_kerja', 'employee.nama', 'jadwal_pelaksanaan'], []],
    [\App\Filament\Pages\Event\TabelPelaksanaanEvent::class, 'page', ['nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'], []],
    [\App\Filament\Pages\ProgramKerja\ProjectReport::class, 'page', ['nama_program_kerja', 'pic', 'event_status'], []],
    [\App\Filament\Pages\ProgramKerja\ProjectTerlibat::class, 'page', ['programKerja.nama_program_kerja', 'employee.nama', 'peran.peran'], []],
    [\App\Filament\Pages\ProgramKerja\ProjectUndangan::class, 'page', ['nama_program_kerja', 'aktor.employee.nama'], []],
    [\App\Filament\Resources\ProgramKerjas\RelationManagers\AnggaranProgramKerjaRelationManager::class, 'program', ['itemAnggaran.nama_item_anggaran', 'sumberDana.sumber_dana'], []],
    [\App\Filament\Resources\ProgramKerjas\RelationManagers\FeedbackRefleksiProgramKerjaRelationManager::class, 'program', ['feedback', 'creator.name'], []],
    [\App\Filament\Resources\ProgramKerjas\RelationManagers\IndikatorOutcomeRelationManager::class, 'program', ['indikator_outcome', 'aktual'], []],
    [\App\Filament\Resources\ProgramKerjas\RelationManagers\PelaksanaanEventRelationManager::class, 'program', ['jadwal_pelaksanaan', 'ketercapaian_output', 'ketercapaian_tujuan', 'kesesuaian_rundown', 'penyampaian_materi'], []],
    [\App\Filament\Resources\ProgramKerjas\RelationManagers\RealisasiAnggaranReportRelationManager::class, 'program', ['notaRealisasiAnggaran.nama_nota', 'itemAnggaran.nama_item_anggaran', 'keterangan'], ['itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran']],
    [\App\Filament\Resources\ProgramKerjas\RelationManagers\TanggalPelaksanaanKegiatanRelationManager::class, 'program', ['nama_kegiatan'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarMateriEventFrekuensiRelationManager::class, 'frequency', ['materi', 'deskripsi'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarSDMEventFrekuensiRelationManager::class, 'frequency', ['peran', 'aktorSdmPersiapan.nama', 'tugas'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KebutuhanEventFrekuensiRelationManager::class, 'frequency', ['item_kebutuhan'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranPanitiaRelationManager::class, 'frequency', ['employee.nama'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranPesertaRelationManager::class, 'frequency', ['kategoriAktor.kategori', 'jenjang', 'nama_peserta'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranSdmRelationManager::class, 'frequency', ['nama'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager::class, 'frequency', ['kegiatan', 'output', 'employee.nama'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\NotaPenggunaanAnggaranRelationManager::class, 'frequency', ['nama_nota', 'deskripsi'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\NotaRealisasiAnggaranRelationManager::class, 'frequency', ['nama_nota'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\OutputKunciFrekuensiKegiatanRelationManager::class, 'frequency', ['target', 'output_kunci', 'aktual'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\PanitiaEventFrekuensiRelationManager::class, 'frequency', ['peranPanitia.peran_panitia', 'aktorPanitiaPersiapan.employee.nama', 'tugas'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\PenggunaanAnggaranRelationManager::class, 'frequency', [], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiAnggaranRelationManager::class, 'frequency', ['keterangan'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiRundownRelationManager::class, 'frequency', ['aktivitas', 'daftarMateriPersiapan.materi', 'PIC', 'lokasi'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RincianPesertaEventFrekuensiRelationManager::class, 'frequency', ['kategoriAktor.kategori', 'jenjang', 'unit', 'nama_peserta'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RundownTanggalFrekuensiRelationManager::class, 'frequency', ['aktivitas', 'daftarMateriPersiapan.materi', 'PIC', 'lokasi'], []],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\TujuanEventFrekuensiRelationManager::class, 'frequency', ['tujuan_event', 'target', 'aktual'], []],
    [\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager::class, 'event', ['itemAnggaran.nama_item_anggaran', 'sumberDana.sumber_dana'], []],
    [\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\HonorNonEkskurRelationManager::class, 'event', ['kegiatan', 'nama_employee'], []],
    [\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\LinimasaProgramKerjaRelationManager::class, 'event', ['kegiatan', 'output', 'employee.nama'], []],
    [\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::class, 'event', ['keterangan_kebutuhan', 'rincianItems.itemAnggaran.nama_item_anggaran'], []],
    [\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager::class, 'event', ['keterangan_kebutuhan_anggaran', 'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.nama_item_anggaran'], ['jenis_pencairan_anggaran', 'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.nama_item_anggaran']],
    [\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\TanggalFrekuensiPelaksanaanProjectRelationManager::class, 'event', [], []],
    [\App\Filament\Widgets\Monitoring\KeterlibatanLinimasaTableWidget::class, 'page', ['tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja', 'tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan', 'kegiatan'], ['tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja']],
    [\App\Filament\Widgets\Monitoring\KeterlibatanPanitiaTableWidget::class, 'page', ['tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja', 'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan', 'peranPanitia.peran_panitia', 'tugas', 'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.employee.nama'], ['tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja']],
    [\App\Filament\Widgets\Monitoring\MonitoringEventTableWidget::class, 'page', ['tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja', 'tanggalPelaksanaanKegiatan.nama_kegiatan', 'pic'], ['tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja']],
    [\App\Filament\Widgets\Monitoring\ProgresIndikatorEventTableWidget::class, 'page', ['tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja', 'tanggalPelaksanaanKegiatan.nama_kegiatan'], ['tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja']],
])->with(['PIC', 'PIC_EVENT', 'KEPALA_UNIT', 'PLH', 'MANAJEMEN', 'PENGURUS_YAYASAN', 'PURCHASING', 'UNIT', 'YAYASAN']);


it('renders full PIC material and task text with the original attachment action conditions', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->id = 41;
    $user->setRelation('employee', (new Employee)->setRawAttributes(['id' => 7, 'nama' => 'PIC Pengujian']));
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('PIC', (array) $roles, true));
    $this->actingAs($user);
    \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));

    \Livewire\Livewire::test(\Tests\Fixtures\PicMaterialReadabilityComponent::class)
        ->assertSee(\Tests\Fixtures\PicMaterialReadabilityComponent::MATERIAL)
        ->assertSee(\Tests\Fixtures\PicMaterialReadabilityComponent::DESCRIPTION)
        ->assertSee('table-readable-text', escape: false)
        ->assertTableActionVisible('preview_pdf', '1')
        ->assertTableActionHidden('preview_pdf', '2')
        ->assertTableActionExists('edit')
        ->assertTableActionExists('delete');
});
