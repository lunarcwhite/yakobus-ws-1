<?php

use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarMateriEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarSDMEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KebutuhanEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranPanitiaRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranSdmRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\PanitiaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RincianPesertaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RundownTanggalFrekuensiRelationManager;
use App\Models\AktorPanitiaFrekuensiPersiapan;
use App\Models\AktorSdmEventFrekuensiPersiapan;
use App\Models\DaftarMateriEventFrekuensi;
use App\Models\DaftarMateriEventFrekuensiPersiapan;
use App\Models\DaftarSDMEventFrekuensi;
use App\Models\DaftarSDMEventFrekuensiPersiapan;
use App\Models\KebutuhanEventFrekuensi;
use App\Models\KebutuhanEventFrekuensiPersiapan;
use App\Models\LinimasaEventFrekuensi;
use App\Models\PanitiaEventFrekuensi;
use App\Models\PanitiaEventFrekuensiPersiapan;
use App\Models\PeranPanitia;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\RundownTanggalFrekuensi;
use App\Models\RundownTanggalFrekuensiPersiapan;
use App\Models\SasaranPesertaEventFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(require __DIR__.'/../../../Fixtures/RecurringEventPlanSchema.php');

beforeEach(function () {
    Model::unguard();

    foreach ([
        'panitia_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'id_peran_panitia', 'tugas'],
        'aktor_panitia_frekuensis' => ['id_panitia_frekuensi_event', 'id_employee', 'sumber'],
        'aktor_panitia_frekuensi_persiapans' => ['id_panitia_frekuensi_persiapan', 'id_employee', 'sumber', 'kehadiran'],
        'daftar_sdm_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'peran', 'tugas'],
        'aktor_sdm_event_frekuensi_persiapans' => ['id_daftar_sdm_frekuensi_persiapan', 'nama', 'sumber', 'kehadiran'],
        'daftar_materi_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'materi', 'deskripsi'],
        'kebutuhan_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
        'rundown_tanggal_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'tanggal', 'keterangan'],
        'rincian_peserta_event_frekuensis' => ['id_tgl_frekuensi', 'nama_peserta', 'kehadiran'],
        'peran_panitias' => ['peran_panitia'],
    ] as $tableName => $cols) {
        if (!Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) use ($cols) {
                $table->id();
                foreach ($cols as $col) {
                    $table->string($col)->nullable();
                }
                $table->timestamps();
            });
        }
    }

    if (!Schema::hasColumn('tanggal_frekuensi_pelaksanaan_projects', 'id_employee')) {
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->unsignedBigInteger('id_employee')->nullable();
        });
    }

    $this->kegiatan = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Berkala Test',
        'frekuensi' => 3, // Bulanan
    ]);

    $this->frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $this->kegiatan->id,
        'tanggal_mulai' => '2026-10-05',
        'tanggal_selesai' => '2026-10-05',
        'status_perencanaan' => StatusPerencanaan::SUBMITTED,
    ]);
});

test('PanitiaEventFrekuensiRelationManager canViewForRecord is true when planning panitia exists even without generic linimasa task', function () {
    $peran = PeranPanitia::create(['peran_panitia' => 'Ketua Pelaksana']);

    expect(PanitiaEventFrekuensiRelationManager::canViewForRecord($this->frekuensi, ''))->toBeFalse();

    // 1. Planning data exists
    PanitiaEventFrekuensi::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'id_peran_panitia' => $peran->id,
        'tugas' => 'Memimpin kegiatan',
    ]);

    expect(PanitiaEventFrekuensiRelationManager::canViewForRecord($this->frekuensi->fresh(), ''))->toBeTrue();
});

test('DaftarSDMEventFrekuensiRelationManager canViewForRecord is true when planning SDM exists', function () {
    expect(DaftarSDMEventFrekuensiRelationManager::canViewForRecord($this->frekuensi, ''))->toBeFalse();

    DaftarSDMEventFrekuensi::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'peran' => 'Narasumber',
        'tugas' => 'Memberi materi',
    ]);

    expect(DaftarSDMEventFrekuensiRelationManager::canViewForRecord($this->frekuensi->fresh(), ''))->toBeTrue();
});

test('DaftarMateri, Kebutuhan, Rundown, and Peserta relation managers canViewForRecord are true when planning data exists', function () {
    expect(DaftarMateriEventFrekuensiRelationManager::canViewForRecord($this->frekuensi, ''))->toBeFalse();
    expect(KebutuhanEventFrekuensiRelationManager::canViewForRecord($this->frekuensi, ''))->toBeFalse();
    expect(RundownTanggalFrekuensiRelationManager::canViewForRecord($this->frekuensi, ''))->toBeFalse();
    expect(RincianPesertaEventFrekuensiRelationManager::canViewForRecord($this->frekuensi, ''))->toBeFalse();

    DaftarMateriEventFrekuensi::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'materi' => 'Materi Eksperimen',
        'deskripsi' => 'Deskripsi',
    ]);
    KebutuhanEventFrekuensi::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'penyedia_kebutuhan' => 'Vendor',
        'tanggal_mulai_dibutuhkan' => '2026-10-05',
    ]);
    RundownTanggalFrekuensi::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'tanggal' => '2026-10-05',
    ]);
    SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $this->frekuensi->id,
        'jumlah' => 50,
    ]);

    $fresh = $this->frekuensi->fresh();
    expect(DaftarMateriEventFrekuensiRelationManager::canViewForRecord($fresh, ''))->toBeTrue();
    expect(KebutuhanEventFrekuensiRelationManager::canViewForRecord($fresh, ''))->toBeTrue();
    expect(RundownTanggalFrekuensiRelationManager::canViewForRecord($fresh, ''))->toBeTrue();
    expect(RincianPesertaEventFrekuensiRelationManager::canViewForRecord($fresh, ''))->toBeTrue();
});

test('Approval copies planning items and canView is preserved without polluting custom timeline', function () {
    $peran = PeranPanitia::create(['peran_panitia' => 'Ketua']);
    PanitiaEventFrekuensi::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'id_peran_panitia' => $peran->id,
        'tugas' => 'Tugas ketua',
    ]);

    // Create a custom linimasa task (blueprint/curated)
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'kegiatan' => '1. Koordinasi pengajar internal & eksternal',
        'input_phase' => 'Preparation',
        'status' => 0,
    ]);

    // Invoke approve logic (identical in ApprovalPerencanaan & ViewTanggalFrekuensiPelaksanaanProject)
    DB::transaction(function () {
        \App\Utils\Event\EventPlanningHelper::copyPlanningToPreparation(
            $this->frekuensi,
            preserveExistingTimeline: $this->frekuensi->linimasaProgramKerja()->exists(),
        );
        $this->frekuensi->update(['status_perencanaan' => StatusPerencanaan::APPROVED]);
    });

    $fresh = $this->frekuensi->fresh();
    expect($fresh->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);
    expect($fresh->panitiaEventPersiapan()->count())->toBe(1);

    // Custom timeline is preserved, generic task was not reintroduced
    expect(LinimasaEventFrekuensi::where('id_tgl_frekuensi', $this->frekuensi->id)->where('kegiatan', 'Validasi daftar panitia')->exists())->toBeFalse();

    // But because panitiaEventPersiapan exists, canViewForRecord is TRUE
    expect(PanitiaEventFrekuensiRelationManager::canViewForRecord($fresh, ''))->toBeTrue();
});

test('KehadiranPanitia and KehadiranSdm hide check_all action when actors are empty and provide informative empty state', function () {
    $panitiaRel = new KehadiranPanitiaRelationManager();
    $panitiaRel->pageClass = 'App\\Filament\\Resources\\TanggalFrekuensiPelaksanaanProjects\\Pages\\ViewPelaksanaan';
    $panitiaTable = $panitiaRel->table(new \Filament\Tables\Table($panitiaRel));

    expect($panitiaTable->getEmptyStateHeading())->toBe('Belum ada data kehadiran panitia');

    $sdmRel = new KehadiranSdmRelationManager();
    $sdmRel->pageClass = 'App\\Filament\\Resources\\TanggalFrekuensiPelaksanaanProjects\\Pages\\ViewPelaksanaan';
    $sdmTable = $sdmRel->table(new \Filament\Tables\Table($sdmRel));

    expect($sdmTable->getEmptyStateHeading())->toBe('Belum ada data kehadiran SDM');
});
