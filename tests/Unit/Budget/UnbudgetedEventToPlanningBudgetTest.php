<?php

use App\Enums\StatusApproval;
use App\Models\AnggaranProgramKerja;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\SumberDana;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Event\EventBudgetDetailsHelper;
use App\Utils\Event\EventBudgetRuleHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->boolean('status_approved')->default(0);
    });
    Model::unguard();

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('activity_log')) {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject', 'subject');
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->string('event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(100000000);
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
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

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcome')) {
        Schema::create('indikator_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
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

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran')->nullable();
            $table->decimal('budget_item_anggaran', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sumber_dana')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('harga_satuan', 15, 2)->default(0);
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
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    EventBudgetRuleHelper::clearMemoizedRules();
});

test('event unbudgeted in Design phase always has Design Budget 0.0 even after budget lines are added in Planning', function () {
    $org = Organization::create([
        'nama_organization' => 'Unit SMP',
        'anggaran_organization' => 50000000,
    ]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Kegiatan OSIS',
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Latihan Kepemimpinan Siswa',
    ]);

    $sumberDana = SumberDana::create([
        'nama_sumber_dana' => 'Yayasan',
        'slug' => 'yayasan',
    ]);

    $kategori = KategoriItemAnggaran::create([
        'nama_kategori_item_anggaran' => 'Konsumsi',
    ]);

    $itemAnggaran = ItemAnggaran::create([
        'kategori_item_anggaran_id' => $kategori->id,
        'nama_item_anggaran' => 'Snack Peserta',
        'budget_item_anggaran' => 15000,
    ]);

    // 1. Awalnya tidak ada baris di anggaran_program_kerja dan tidak ada backup
    expect(BudgetPhaseCalculator::getDesignBudget($event))->toBe(0.0)
        ->and(BudgetPhaseCalculator::getPlanningBudget($event, strictPlanning: true))->toBe(0.0);

    // 2. Di fase perencanaan, user menambahkan budget line baru
    $anggaran = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $itemAnggaran->id,
        'id_sumber_dana' => $sumberDana->id,
        'q1_kuantitas' => 50,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 15000,
        'total_budget_line' => 750000,
        'input_phase' => 'Planning',
    ]);

    $event->load('programKerja', 'anggaranProgramKerja', 'updateAnggaranProgramKerja');

    expect(BudgetPhaseCalculator::getPlanningBudget($event, strictPlanning: true))->toBe(0.0);
    \Illuminate\Support\Facades\DB::table('approval_proposal')->insert([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    // 3. Design remains zero; approved Planning uses the current budget.
    expect(BudgetPhaseCalculator::getDesignBudget($event))->toBe(0.0)
        ->and(BudgetPhaseCalculator::getPlanningBudget($event, strictPlanning: true))->toBe(750000.0)
        ->and(BudgetPhaseCalculator::getPlanningBudget($event, strictPlanning: false))->toBe(750000.0);
});

test('event still in draft Design phase (status < DIAPPROVE_PLH) falls back to draft anggaran_program_kerja', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);

    $draftProker = ProgramKerja::create([
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Draft Project',
        'status_approval' => StatusApproval::DIAJUKAN,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $draftProker->id,
        'nama_kegiatan' => 'Event Masih Desain',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $draftProker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'harga_satuan' => 500000,
        'total_budget_line' => 500000,
        'input_phase' => 'Design',
    ]);

    $event->load('programKerja', 'anggaranProgramKerja');

    // Karena masih di fase draft Desain, getDesignBudget membaca draft aktif
    expect(BudgetPhaseCalculator::getDesignBudget($event))->toBe(500000.0);
});

test('EventBudgetRuleHelper flags added budget on unbudgeted event as Budget line baru Design Rp 0', function () {
    $proker = ProgramKerja::create([
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Tanpa Budget Jadi Beranggaran',
    ]);

    // Tambah baris anggaran dengan harga_satuan agar total_budget_line terhitung
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 1250000,
        'total_budget_line' => 1250000,
    ]);

    $event->load('anggaranProgramKerja', 'updateAnggaranProgramKerja');

    $rule = EventBudgetRuleHelper::checkBudgetRule($event);

    expect($rule['status'])->toBeTrue()
        ->and($rule['message'])->toBe('Budget line baru (Design: Rp 0)')
        ->and($rule['color'])->toBe('warning')
        ->and($rule['icon'])->toBe('heroicon-m-exclamation-triangle');
});

test('EventBudgetDetailsHelper getDesignBudgetDetailsSchema returns empty Design allocation for unbudgeted event', function () {
    $proker = ProgramKerja::create([
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Tanpa Budget di Desain',
    ]);

    // Ada anggaran di perencanaan
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 2000000,
        'total_budget_line' => 2000000,
        'input_phase' => 'Planning',
    ]);

    $event->load('programKerja', 'anggaranProgramKerja', 'updateAnggaranProgramKerja');

    $schema = EventBudgetDetailsHelper::getDesignBudgetDetailsSchema($event);

    expect($schema)->toBeArray()
        ->and(count($schema))->toBe(1);

    $placeholder = $schema[0];
    expect((string) $placeholder->getContent())->toContain('Anggaran Desain: Rp 0');
});

test('EventBudgetDetailsHelper getBudgetDetailsAction displays Baru badge and Budget line baru label for unbudgeted event', function () {
    $proker = ProgramKerja::create([
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Tanpa Budget di Desain Jadi Beranggaran',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 3500000,
        'total_budget_line' => 3500000,
        'input_phase' => 'Planning',
    ]);

    $event->load('programKerja', 'anggaranProgramKerja', 'updateAnggaranProgramKerja');

    $action = EventBudgetDetailsHelper::getBudgetDetailsAction();
    $closure = (new \ReflectionProperty($action, 'schema'))->getValue($action);
    $schema = $closure($event);

    expect($schema)->toBeArray()
        ->and(count($schema))->toBe(1);

    $placeholder = $schema[0];
    $htmlContent = (string) $placeholder->getContent();

    expect($htmlContent)->toContain('Baru')
        ->and($htmlContent)->toContain('Budget line baru (Design: Rp 0)');
});

test('BudgetPhaseCalculator SQL subqueries accurately return 0.0 for design budget and nominal for planning budget', function () {
    $proker = ProgramKerja::create([
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Subquery Test',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 4500000,
        'total_budget_line' => 4500000,
        'input_phase' => 'Planning',
    ]);

    \Illuminate\Support\Facades\DB::table('approval_proposal')->insert([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $result = TanggalPelaksanaanKegiatan::where('id', $event->id)
        ->select('id')
        ->selectSub(BudgetPhaseCalculator::getDesignBudgetSubquery(), 'design_budget')
        ->selectSub(BudgetPhaseCalculator::getPlanningBudgetSubquery(strictPlanning: true), 'planning_budget')
        ->first();

    expect((float) $result->design_budget)->toBe(0.0)
        ->and((float) $result->planning_budget)->toBe(4500000.0);
});

test('event with budget in Design phase without physical update_anggaran_program_kerja retains Design budget', function () {
    $proker = ProgramKerja::create([
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Desain Tanpa Snapshot Linimasa',
    ]);

    // Budget baris diinput saat fase Desain
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 3000000,
        'total_budget_line' => 3000000,
        'input_phase' => 'Desain',
    ]);

    $event->load('programKerja', 'anggaranProgramKerja');

    // Method PHP dan Subquery SQL wajib mengakui 3000000 sebagai budget Desain
    expect(BudgetPhaseCalculator::getDesignBudget($event))->toBe(3000000.0);

    $result = TanggalPelaksanaanKegiatan::where('id', $event->id)
        ->select('id')
        ->selectSub(BudgetPhaseCalculator::getDesignBudgetSubquery(), 'design_budget')
        ->first();

    expect((float) $result->design_budget)->toBe(3000000.0);
});

test('EventBudgetDetailsHelper getDesignBudgetDetailsSchema hides Cetak PDF button by default and when showPrint is false', function () {
    $proker = ProgramKerja::create([
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Cetak PDF Toggle Test',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 1000000,
        'total_budget_line' => 1000000,
        'input_phase' => 'Desain',
    ]);

    $event->load('programKerja', 'anggaranProgramKerja', 'updateAnggaranProgramKerja');

    // 1. Default (showPrint is false)
    $schemaDefault = EventBudgetDetailsHelper::getDesignBudgetDetailsSchema($event);
    $htmlDefault = (string) $schemaDefault[0]->getContent();
    expect($htmlDefault)->not->toContain('Cetak PDF')
        ->and($htmlDefault)->not->toContain('submit/perencanaan/budget');

    // 2. Explicit showPrint: false
    $schemaHidden = EventBudgetDetailsHelper::getDesignBudgetDetailsSchema($event, showPrint: false);
    $htmlHidden = (string) $schemaHidden[0]->getContent();
    expect($htmlHidden)->not->toContain('Cetak PDF')
        ->and($htmlHidden)->not->toContain('submit/perencanaan/budget');

    // 3. Explicit showPrint: true
    $schemaVisible = EventBudgetDetailsHelper::getDesignBudgetDetailsSchema($event, showPrint: true);
    $htmlVisible = (string) $schemaVisible[0]->getContent();
    expect($htmlVisible)->toContain('Cetak PDF')
        ->and($htmlVisible)->toContain('submit/perencanaan/budget');
});
