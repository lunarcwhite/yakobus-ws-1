<?php

use App\Enums\JenisPengembalian;
use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalLpj;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\HonorNonEkskur;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\PengajuanHonor;
use App\Models\NotaRealisasiAnggaran;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\EventBudgetDetailsHelper;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('defisits');
    Schema::dropIfExists('cash_ins');
    Schema::dropIfExists('realisasi_anggarans');
    Schema::dropIfExists('nota_realisasi_anggarans');
    Schema::dropIfExists('rincian_item_pencairan_anggarans');
    Schema::dropIfExists('pengajuan_anggaran_diambil');
    Schema::dropIfExists('pengajuan_pencairan_anggarans');
    Schema::dropIfExists('anggaran_program_kerja');
    Schema::dropIfExists('sumber_danas');
    Schema::dropIfExists('item_anggaran');
    Schema::dropIfExists('kategori_item_anggaran');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('approval_lpj');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('activity_log');

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('outcome')->nullable();
        $table->timestamps();
    });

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

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_program_organization')->nullable();
        $table->unsignedBigInteger('id_kategori_outcome')->nullable();
        $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
        $table->unsignedBigInteger('id_kategori_program_kerja')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status')->nullable();
        $table->integer('status_approval')->default(0);
        $table->integer('status_input_project')->default(1);
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('nama_kegiatan');
        $table->integer('frekuensi')->default(0); // 0 = Sekali
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('approval_lpj', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi');
        $table->integer('status_approved')->default(0);
        $table->timestamps();
    });

    Schema::create('kategori_item_anggaran', function (Blueprint $table) {
        $table->id();
        $table->string('nama_kategori_item_anggaran');
        $table->timestamps();
    });

    Schema::create('item_anggaran', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_kategori')->nullable();
        $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
        $table->string('nama_item_anggaran');
        $table->timestamps();
    });

    Schema::create('nota_realisasi_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
        $table->string('nama_nota');
        $table->string('attachment')->nullable();
        $table->timestamps();
    });

    Schema::create('realisasi_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi');
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable();
        $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
        $table->decimal('q1_kuantitas', 15, 2)->default(1);
        $table->decimal('q2_frekuensi', 15, 2)->default(1);
        $table->decimal('q3_volume', 15, 2)->default(1);
        $table->decimal('harga_satuan', 15, 2)->default(0);
        $table->decimal('total', 15, 2)->default(0);
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('cash_ins', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project');
        $table->unsignedBigInteger('id_bukti_penerimaan')->nullable();
        $table->date('tanggal_pengembalian')->nullable();
        $table->integer('jenis_pengembalian')->default(0); // 0: cash, 1: transfer
        $table->string('sumber_pengembalian')->default('lpj');
        $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('defisits', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project');
        $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
        $table->date('tanggal_pembayaran')->nullable();
        $table->integer('jenis_pembayaran')->default(1); // 1: cash, 2: transfer
        $table->string('sumber_defisit')->default('lpj');
        $table->decimal('jumlah_defisit', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('sumber_danas', function (Blueprint $table) {
        $table->id();
        $table->string('sumber_dana');
        $table->string('slug')->nullable();
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
        $table->integer('status_approval')->default(5);
        $table->decimal('total_pencairan', 15, 2)->default(0);
        $table->string('keterangan_kebutuhan_anggaran')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran');
        $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pencairan_anggaran');
        $table->unsignedBigInteger('id_anggaran')->nullable();
        $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->string('honorable_type');
        $table->unsignedBigInteger('honorable_id');
        $table->integer('status_approval')->default(5);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('bukti_penerimaans', function (Blueprint $table) {
        $table->id();
        $table->date('tanggal')->nullable();
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('bukti_pengeluarans', function (Blueprint $table) {
        $table->id();
        $table->string('no_bukti')->nullable();
        $table->date('tanggal')->nullable();
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('transfer_defisits', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_defisit');
        $table->string('nama_bank')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_honor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('kegiatan')->nullable();
        $table->date('tanggal')->nullable();
        $table->integer('bulan')->nullable();
        $table->decimal('jumlah_honor', 15, 2)->default(0);
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });
});

test('getLpjTableColumn resolves total_lpj state for ApprovalLpj and TanggalFrekuensi records', function () {
    Model::withoutEvents(function () use (&$approvalLpj, &$frekuensi, &$event) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit SD']);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Proker Lomba',
        ]);
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Lomba Sains',
            'frekuensi' => 0,
        ]);
        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-03-01',
            'tanggal_selesai' => '2026-03-02',
        ]);
        $approvalLpj = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        ]);

        // Create realisasi items
        RealisasiAnggaran::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'q1_kuantitas' => 2,
            'harga_satuan' => 250000,
            'total' => 500000,
        ]);
        RealisasiAnggaran::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'q1_kuantitas' => 1,
            'harga_satuan' => 300000,
            'total' => 300000,
        ]);
    });

    $column = EventBudgetDetailsHelper::getLpjTableColumn();
    $closure = invade($column)->getStateUsing;

    expect($closure($approvalLpj))->toBe(800000.0)
        ->and($closure($frekuensi))->toBe(800000.0)
        ->and($closure($event))->toBe(800000.0);
});

test('getReportingBudgetDetailsAction heading adapts dynamically to record type', function () {
    Model::withoutEvents(function () use (&$approvalLpj, &$frekuensi, &$event) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit SD']);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Proker Robotik',
        ]);
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Workshop Robotik',
            'frekuensi' => 0,
        ]);
        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        ]);
        $approvalLpj = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        ]);
    });

    $action = EventBudgetDetailsHelper::getReportingBudgetDetailsAction();

    expect($action->record($approvalLpj)->getModalHeading())->toBe('Detail Realisasi Anggaran LPJ - Workshop Robotik')
        ->and($action->record($frekuensi)->getModalHeading())->toBe('Detail Realisasi Anggaran LPJ - Workshop Robotik')
        ->and($action->record($event)->getModalHeading())->toBe('Detail Anggaran Pelaporan Event - Workshop Robotik');
});

test('getReportingBudgetDetailsSchema generates comprehensive schema for ApprovalLpj with Nota, CashIn, Defisit, and Net Reconciliation', function () {
    Storage::fake('public');

    Model::withoutEvents(function () use (&$approvalLpj) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit SD']);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Proker Pentas Seni',
        ]);
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Pentas Seni Tahunan',
            'frekuensi' => 0,
        ]);
        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-05-10',
            'tanggal_selesai' => '2026-05-10',
        ]);
        $approvalLpj = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        ]);

        $kategori = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Perlengkapan']);
        $item = ItemAnggaran::create([
            'id_kategori' => $kategori->id,
            'nama_item_anggaran' => 'Banner Panggung',
        ]);

        $nota = NotaRealisasiAnggaran::create([
            'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
            'nama_nota' => 'Struk Percetakan Jaya',
            'attachment' => 'notas/struk-banner.pdf',
        ]);

        // Realisasi
        RealisasiAnggaran::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'id_item_anggaran' => $item->id,
            'id_nota_realisasi_anggaran' => $nota->id,
            'id_pencairan_anggaran' => 99, // auto-sync badge
            'q1_kuantitas' => 1,
            'harga_satuan' => 750000,
            'total' => 750000,
            'keterangan' => 'Cetak banner 6x3',
        ]);

        // CashIn
        CashIn::create([
            'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
            'id_bukti_penerimaan' => 101,
            'tanggal_pengembalian' => '2026-05-15',
            'jenis_pengembalian' => JenisPengembalian::TRANSFER->value,
            'sumber_pengembalian' => 'lpj',
            'jumlah_yang_dikembalikan' => 50000,
        ]);

        // Defisit
        Defisit::create([
            'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
            'id_bukti_pengeluaran' => 202,
            'tanggal_pembayaran' => '2026-05-16',
            'jenis_pembayaran' => 1, // Cash
            'sumber_defisit' => 'lpj',
            'jumlah_defisit' => 20000,
        ]);
    });

    $schema = EventBudgetDetailsHelper::getReportingBudgetDetailsSchema($approvalLpj);

    expect($schema)->toBeArray()
        ->and(count($schema))->toBe(1)
        ->and($schema[0])->toBeInstanceOf(Placeholder::class);

    $html = (string) $schema[0]->getContent();

    // Verify Nota attachment URL is active
    expect($html)->toContain('Struk Percetakan Jaya')
        ->and($html)->toContain('notas/struk-banner.pdf')
        ->and($html)->toContain('Auto Sync Transfer')
        ->and($html)->toContain('Cetak banner 6x3')
        ->and($html)->toContain('750.000');

    // Verify CashIn section
    expect($html)->toContain('Rincian Pengembalian Dana (CashIn)')
        ->and($html)->toContain('50.000');

    // Verify Defisit section
    expect($html)->toContain('Rincian Penggantian Defisit (Kas Keluar)')
        ->and($html)->toContain('20.000');

    // Verify Grand Total / Reconciliation card
    expect($html)->toContain('BUDGET PERSIAPAN (DANA CAIR GROSS)')
        ->and($html)->toContain('TOTAL DANA KELUAR BERSIH (NET DISBURSED)')
        ->and($html)->toContain('TOTAL PELAPORAN (REALISASI + HONOR)')
        ->and($html)->toContain('SURPLUS / DEFISIT BERSIH');
});

test('getPreparationBudgetTableColumn resolves budget_cair state for ApprovalLpj and TanggalFrekuensi records', function () {
    Model::withoutEvents(function () use (&$approvalLpj, &$frekuensi, &$event) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit SD']);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Program Robotik',
        ]);
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Workshop Robotik 2026',
            'frekuensi' => 0, // Sekali
        ]);
        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-05-10',
            'tanggal_selesai' => '2026-05-12',
        ]);
        $approvalLpj = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'status_approved' => 0,
        ]);

        \App\Models\PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_tgl_frekuensi' => $frekuensi->id,
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'total_pencairan' => 1500000,
        ]);
    });

    $column = EventBudgetDetailsHelper::getPreparationBudgetTableColumn();
    expect($column->getName())->toBe('budget_cair')
        ->and($column->getLabel())->toBe('Budget')
        ->and($column->getTooltip())->toBe('Klik untuk melihat rincian pencairan dana');

    $closure = invade($column)->getStateUsing;
    expect($closure($approvalLpj))->toBe(1500000.0)
        ->and($closure($frekuensi))->toBe(1500000.0);
});

test('getPreparationBudgetDetailsAction heading adapts dynamically to record type', function () {
    Model::withoutEvents(function () use (&$approvalLpj, &$frekuensi, &$event) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit SD']);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Program Robotik',
        ]);
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Workshop Robotik 2026',
            'frekuensi' => 0,
        ]);
        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-05-10',
            'tanggal_selesai' => '2026-05-12',
        ]);
        $approvalLpj = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'status_approved' => 0,
        ]);
    });

    $action = EventBudgetDetailsHelper::getPreparationBudgetDetailsAction();
    expect($action->getName())->toBe('view_preparation_budget_details')
        ->and($action->getModalWidth())->toBe('7xl')
        ->and($action->record($approvalLpj)->getModalHeading())->toBe('Detail Anggaran Persiapan (Pencairan) - Workshop Robotik 2026')
        ->and($action->record($frekuensi)->getModalHeading())->toBe('Detail Anggaran Persiapan (Pencairan) - Workshop Robotik 2026')
        ->and($action->record($event)->getModalHeading())->toBe('Detail Anggaran Persiapan Event - Workshop Robotik 2026');
});

test('getPreparationBudgetDetailsSchema generates preparation budget schema for ApprovalLpj with Pencairan and CashIn', function () {
    Model::withoutEvents(function () use (&$approvalLpj, &$frekuensi, &$event) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit SD']);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Program Sains',
        ]);
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Olimpiade Sains 2026',
            'frekuensi' => 0,
        ]);
        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-05-10',
            'tanggal_selesai' => '2026-05-12',
        ]);
        $approvalLpj = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'status_approved' => 0,
        ]);

        $kategori = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Konsumsi']);
        $item = ItemAnggaran::create([
            'id_kategori' => $kategori->id,
            'nama_item_anggaran' => 'Snack Box Peserta',
        ]);
        $sumber = \App\Models\SumberDana::create([
            'sumber_dana' => 'Yayasan',
            'slug' => 'yayasan',
        ]);
        $anggaran = \App\Models\AnggaranProgramKerja::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_item_anggaran' => $item->id,
            'id_sumber_dana' => $sumber->id,
            'total_budget_line' => 1000000,
        ]);

        // Pencairan
        $pencairan = \App\Models\PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_tgl_frekuensi' => $frekuensi->id,
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'total_pencairan' => 1000000,
            'keterangan_kebutuhan_anggaran' => 'Pencairan snack 100 pax',
        ]);

        \App\Models\RincianItemPencairanAnggaran::create([
            'id_pencairan_anggaran' => $pencairan->id,
            'id_anggaran' => $anggaran->id,
            'jumlah_pengajuan' => 1000000,
            'keterangan' => 'Snack 100 kotak',
        ]);

        // CashIn
        CashIn::create([
            'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
            'id_bukti_penerimaan' => 301,
            'tanggal_pengembalian' => '2026-05-15',
            'jenis_pengembalian' => JenisPengembalian::CASH->value,
            'sumber_pengembalian' => 'pencairan',
            'jumlah_yang_dikembalikan' => 100000,
        ]);
    });

    $schema = EventBudgetDetailsHelper::getPreparationBudgetDetailsSchema($approvalLpj);

    expect($schema)->toBeArray()
        ->and(count($schema))->toBe(1)
        ->and($schema[0])->toBeInstanceOf(Placeholder::class);

    $html = (string) $schema[0]->getContent();

    // Verify Pencairan section
    expect($html)->toContain('Rincian Pencairan Anggaran')
        ->and($html)->toContain('Snack Box Peserta')
        ->and($html)->toContain('1.000.000');

    // Verify CashIn section
    expect($html)->toContain('Rincian Pengembalian Dana (CashIn)')
        ->and($html)->toContain('100.000');

    // Verify Summary / Grand Total card
    expect($html)->toContain('Total Dana Dicairkan')
        ->and($html)->toContain('Total Preparation (Bersih)')
        ->and($html)->toContain('900.000');
});

test('getPreparationBudgetDetailsSchema displays cash badge note only when partially taken', function () {
    Model::withoutEvents(function () use (&$approvalLpjFull, &$approvalLpjPartial) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit SMP']);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Program OSIS',
        ]);
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'LDKS 2026',
            'frekuensi' => 0,
        ]);
        $kategori = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Operasional']);
        $item = ItemAnggaran::create([
            'id_kategori' => $kategori->id,
            'nama_item_anggaran' => 'P3K & Tenda',
        ]);
        $sumber = \App\Models\SumberDana::create([
            'sumber_dana' => 'Yayasan',
            'slug' => 'yayasan-ldks',
        ]);
        $anggaran = \App\Models\AnggaranProgramKerja::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_item_anggaran' => $item->id,
            'id_sumber_dana' => $sumber->id,
            'total_budget_line' => 2000000,
        ]);

        // 1. Kasus Cash Lunas (100% diambil)
        $frekFull = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-06-01',
            'tanggal_selesai' => '2026-06-02',
        ]);
        $approvalLpjFull = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekFull->id,
            'status_approved' => 0,
        ]);
        $pencairanFull = \App\Models\PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_tgl_frekuensi' => $frekFull->id,
            'jenis_pencairan_anggaran' => 'Cash',
            'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'total_pencairan' => 1400000,
        ]);
        \App\Models\RincianItemPencairanAnggaran::create([
            'id_pencairan_anggaran' => $pencairanFull->id,
            'id_anggaran' => $anggaran->id,
            'jumlah_pengajuan' => 1400000,
        ]);
        \App\Models\PengajuanAnggaranDiambil::create([
            'id_pengajuan_pencairan_anggaran' => $pencairanFull->id,
            'jumlah_anggaran_yang_diambil' => 1400000,
        ]);

        // 2. Kasus Cash Parsial (Baru diambil sebagian)
        $eventPartial = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'LDKS Lanjutan 2026',
            'frekuensi' => 0,
        ]);
        $anggaranPartial = \App\Models\AnggaranProgramKerja::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $eventPartial->id,
            'id_item_anggaran' => $item->id,
            'id_sumber_dana' => $sumber->id,
            'total_budget_line' => 2000000,
        ]);
        $frekPartial = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventPartial->id,
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-07-02',
        ]);
        $approvalLpjPartial = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekPartial->id,
            'status_approved' => 0,
        ]);
        $pencairanPartial = \App\Models\PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventPartial->id,
            'id_tgl_frekuensi' => $frekPartial->id,
            'jenis_pencairan_anggaran' => 'Cash',
            'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'total_pencairan' => 1400000,
        ]);
        \App\Models\RincianItemPencairanAnggaran::create([
            'id_pencairan_anggaran' => $pencairanPartial->id,
            'id_anggaran' => $anggaranPartial->id,
            'jumlah_pengajuan' => 1400000,
        ]);
        \App\Models\PengajuanAnggaranDiambil::create([
            'id_pengajuan_pencairan_anggaran' => $pencairanPartial->id,
            'jumlah_anggaran_yang_diambil' => 500000,
        ]);
    });

    // Test 1: Full taken -> Bersih tanpa repetisi 'Diambil Sebagian:'
    $schemaFull = EventBudgetDetailsHelper::getPreparationBudgetDetailsSchema($approvalLpjFull);
    $htmlFull = (string) $schemaFull[0]->getContent();
    expect($htmlFull)->toContain('Cash')
        ->and($htmlFull)->toContain('Dana cash telah diambil penuh di kasir (100%)')
        ->and($htmlFull)->not->toContain('Diambil Sebagian:');

    // Test 2: Partial taken -> Menampilkan notice 'Diambil Sebagian: Rp 500.000 / Rp 1.400.000'
    $schemaPartial = EventBudgetDetailsHelper::getPreparationBudgetDetailsSchema($approvalLpjPartial);
    $htmlPartial = (string) $schemaPartial[0]->getContent();
    expect($htmlPartial)->toContain('Cash')
        ->and($htmlPartial)->toContain('Diambil Sebagian: Rp 500.000 / Rp 1.400.000');
});

test('budget details schemas load honor rows without undefined itemAnggaran relationship', function () {
    Model::withoutEvents(function () use (&$approvalLpj) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit SD']);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Proker Ekskul Musik',
        ]);
        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Latihan Ansambel',
            'frekuensi' => 0,
        ]);
        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-05-10',
            'tanggal_selesai' => '2026-05-10',
        ]);
        $approvalLpj = ApprovalLpj::create([
            'id_tgl_frekuensi' => $frekuensi->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        ]);

        $kategori = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Honorarium Kegiatan']);
        $item = ItemAnggaran::create([
            'kategori_item_anggaran_id' => $kategori->id,
            'nama_item_anggaran' => 'Honor Pelatih Ansambel',
        ]);
        $anggaran = \App\Models\AnggaranProgramKerja::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_item_anggaran' => $item->id,
            'total_budget_line' => 500000,
        ]);

        $honor = HonorNonEkskur::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_anggaran_program_kerja' => $anggaran->id,
            'nama_employee' => 'Pelatih Honor Regression',
            'kegiatan' => 'Latihan vokal mingguan',
            'jumlah_honor' => 500000,
        ]);
        PengajuanHonor::create([
            'honorable_type' => HonorNonEkskur::class,
            'honorable_id' => $honor->id,
            'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
            'total_amount' => 500000,
        ]);
    });

    // Regresi RelationNotFoundException: HonorNonEkskur tidak punya relasi
    // itemAnggaran langsung (hanya via anggaranProgramKerja). with() yang
    // salah melempar saat get() karena baris honor ditemukan.
    $reporting = EventBudgetDetailsHelper::getReportingBudgetDetailsSchema($approvalLpj);
    expect($reporting)->toBeArray()->and(count($reporting))->toBe(1);

    $htmlReporting = (string) $reporting[0]->getContent();
    expect($htmlReporting)->toContain('Rincian Honor (Disetujui Finance)')
        ->and($htmlReporting)->toContain('PELATIH HONOR REGRESSION')
        ->and($htmlReporting)->toContain('500.000');

    $preparation = EventBudgetDetailsHelper::getPreparationBudgetDetailsSchema($approvalLpj);
    $htmlPreparation = (string) $preparation[0]->getContent();
    expect($htmlPreparation)->toContain('Pengajuan Honor (selain ditolak Finance)')
        ->and($htmlPreparation)->toContain('PELATIH HONOR REGRESSION');
});
