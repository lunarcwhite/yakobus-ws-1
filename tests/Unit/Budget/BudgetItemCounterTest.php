<?php

use App\Models\AnggaranProgramKerja;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\ProgramKerja;
use App\Models\SatuanFrekuensi;
use App\Models\SatuanKuantitas;
use App\Models\SatuanVolume;
use App\Models\SumberDana;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Utils\Budget\BudgetItemCounter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();
    BudgetItemCounter::clearMemoizedCounts();

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->decimal('anggaran_awal', 15, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran');
            $table->string('satuan_item_anggaran')->nullable();
            $table->decimal('budget_item_anggaran', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_kuantitas')) {
        Schema::create('satuan_kuantitas', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_kuantitas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_frekuensi')) {
        Schema::create('satuan_frekuensi', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_volume')) {
        Schema::create('satuan_volume', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_volume')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('sumber_dana')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('q1_kuantitas')->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->integer('q2_frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->integer('q3_volume')->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->string('input_phase')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('q1_kuantitas')->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->integer('q2_frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->integer('q3_volume')->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }
});

test('BudgetItemCounter returns Rp 0 in Desain phase when event budget items are all added in Planning phase without backup', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proyek Kolaborasi',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Proyek Kolaborasi 1',
    ]);

    $kategori = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Perlengkapan']);
    $item = ItemAnggaran::create([
        'kategori_item_anggaran_id' => $kategori->id,
        'nama_item_anggaran' => 'Perlengkapan kegiatan',
    ]);

    // Added during Planning phase: input_phase = 'Planning'
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 30000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 100,
        'total_budget_line' => 3000000,
        'input_phase' => 'Planning',
    ]);

    // Ensure no backup in update_anggaran_program_kerja
    expect(UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->exists())->toBeFalse();

    // Desain count must be Rp 0 and event not listed in design budget
    $designResult = BudgetItemCounter::count($proker->id, true);
    expect($designResult['total_budget'])->toBe('Rp 0')
        ->and($designResult['jumlahItemAnggaran'])->toBe(0)
        ->and($designResult['tanggalPelaksanaanGrouped'])->toBeEmpty();

    // Planning count must include the Rp 3.000.000 item
    BudgetItemCounter::clearMemoizedCounts();
    $planningResult = BudgetItemCounter::count($proker->id, false);
    expect($planningResult['total_budget'])->toBe('Rp 3.000.000')
        ->and($planningResult['jumlahItemAnggaran'])->toBe(1)
        ->and(count($planningResult['tanggalPelaksanaanGrouped']))->toBe(1);

    // Model accessors must also reflect this
    expect($proker->total_design_budget)->toBe('Rp 0')
        ->and($proker->designBudgetGroupedTanggalPelaksanaanKegiatan)->toBeEmpty()
        ->and($proker->total_budget)->toBe('Rp 3.000.000');
});

test('BudgetItemCounter separates Desain items from newly added Planning items when no backup exists', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Festival Budaya',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Pentas Seni',
    ]);

    $kategori = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Konsumsi']);
    $item = ItemAnggaran::create([
        'kategori_item_anggaran_id' => $kategori->id,
        'nama_item_anggaran' => 'Snack',
    ]);

    // Item 1: Original Desain item (input_phase is null)
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 20000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 50,
        'total_budget_line' => 1000000,
        'input_phase' => null,
    ]);

    // Item 2: Added in Planning phase (input_phase = 'Planning')
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 15000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 20,
        'total_budget_line' => 300000,
        'input_phase' => 'Planning',
    ]);

    // Desain count must ONLY count the 1st item (Rp 1.000.000)
    $designResult = BudgetItemCounter::count($proker->id, true);
    expect($designResult['total_budget'])->toBe('Rp 1.000.000')
        ->and($designResult['jumlahItemAnggaran'])->toBe(1);

    // Planning count must count both items (Rp 1.300.000)
    BudgetItemCounter::clearMemoizedCounts();
    $planningResult = BudgetItemCounter::count($proker->id, false);
    expect($planningResult['total_budget'])->toBe('Rp 1.300.000')
        ->and($planningResult['jumlahItemAnggaran'])->toBe(2);
});

test('BudgetItemCounter uses UpdateAnggaranProgramKerja backup when backup exists', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Study Tour',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kunjungan Museum',
    ]);

    $kategori = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Transportasi']);
    $item = ItemAnggaran::create([
        'kategori_item_anggaran_id' => $kategori->id,
        'nama_item_anggaran' => 'Bus',
    ]);

    // Active item (modified in planning)
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 3000000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 2,
        'total_budget_line' => 6000000,
        'input_phase' => null,
    ]);

    // Backup item (from design snapshot)
    UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tgl_event' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 2500000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 2,
        'total_budget_line' => 5000000,
    ]);

    // Desain count must use the backup item (Rp 5.000.000)
    $designResult = BudgetItemCounter::count($proker->id, true);
    expect($designResult['total_budget'])->toBe('Rp 5.000.000')
        ->and($designResult['jumlahItemAnggaran'])->toBe(1);

    // Planning count must use the active item (Rp 6.000.000)
    BudgetItemCounter::clearMemoizedCounts();
    $planningResult = BudgetItemCounter::count($proker->id, false);
    expect($planningResult['total_budget'])->toBe('Rp 6.000.000')
        ->and($planningResult['jumlahItemAnggaran'])->toBe(1);
});

test('Design details preserve the unsnapshotted source when only the other source has a snapshot', function () {
    [$project, $event] = Model::unguarded(function () {
        $project = ProgramKerja::create(['nama_program_kerja' => 'Snapshot SPP saja']);
        $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $project->id, 'nama_kegiatan' => 'Event Campuran']);
        $category = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Kegiatan']);
        $item = ItemAnggaran::create(['kategori_item_anggaran_id' => $category->id, 'nama_item_anggaran' => 'Item']);
        foreach (['spp' => 1000, 'bos' => 2000] as $slug => $amount) {
            $source = SumberDana::create(['sumber_dana' => strtoupper($slug), 'slug' => $slug]);
            AnggaranProgramKerja::create(['id_program_kerja' => $project->id, 'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'id_item_anggaran' => $item->id, 'id_sumber_dana' => $source->id,
                'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'harga_satuan' => $amount]);
            if ($slug === 'spp') {
                UpdateAnggaranProgramKerja::create(['id_program_kerja' => $project->id, 'id_tgl_event' => $event->id,
                    'id_item_anggaran' => $item->id, 'id_sumber_dana' => $source->id,
                    'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'harga_satuan' => 1200]);
            }
        }
        return [$project, $event];
    });
    expect(BudgetItemCounter::count($project->id, true)['total_budget'])->toBe('Rp 3.200')
        ->and(\App\Utils\Budget\BudgetPhaseCalculator::getDesignBudget($event, false))->toBe(3200.0);
});

test('ProgramKerja model provides correct total_design_budget and designBudgetGroupedTanggalPelaksanaanKegiatan accessors for unbudgeted Desain events', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proyek Kolaborasi',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Proyek Kolaborasi 1',
    ]);

    $kategori = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Perlengkapan']);
    $item = ItemAnggaran::create([
        'kategori_item_anggaran_id' => $kategori->id,
        'nama_item_anggaran' => 'Perlengkapan kegiatan',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 7730000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total_budget_line' => 7730000,
        'input_phase' => 'Planning',
    ]);

    // Accessors
    expect($proker->total_design_budget)->toBe('Rp 0')
        ->and($proker->designBudgetGroupedTanggalPelaksanaanKegiatan)->toBeEmpty()
        ->and($proker->total_budget)->toBe('Rp 7.730.000')
        ->and(count($proker->budgetGroupedTanggalPelaksanaanKegiatan))->toBe(1);

    // Verify ProgramKerjaTabs structure
    $tabs = \App\Filament\Components\Tabs\ProgramKerjaTabs::tabs();
    expect($tabs)->toBeArray()->toHaveCount(9);

    $designTab = $tabs[6]; // projectBudgetDesignTab
    expect($designTab->getLabel())->toBe('Project budget (Desain)');

    $planningTab = $tabs[7]; // projectBudgetPlanningTab
    expect($planningTab->getLabel())->toBe('Project budget (Perencanaan)');
});

