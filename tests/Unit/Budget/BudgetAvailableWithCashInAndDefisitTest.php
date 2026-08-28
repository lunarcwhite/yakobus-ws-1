<?php

use App\Enums\JenisPengembalian;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\AnggaranProgramKerja;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\Organization;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Budget\UnitBudgetCalculationHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();
    \Illuminate\Support\Facades\Cache::flush();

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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employees')) {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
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

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(StatusApproval::DIAPPROVE_PLH->value);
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

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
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

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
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
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value);
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_anggaran_diambil')) {
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_anggaran_yang_diambil')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_kategori_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->double('q2_frekuensi')->default(1);
            $table->double('q3_volume')->default(1);
            $table->double('jumlah_q1_q2_q3')->default(1);
            $table->double('harga_satuan')->default(0);
            $table->double('total')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bukti_penerimaans')) {
        Schema::create('bukti_penerimaans', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bukti_pengeluarans')) {
        Schema::create('bukti_pengeluarans', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->unsignedSmallInteger('jenis_pengembalian')->default(JenisPengembalian::CASH->value);
            $table->date('tanggal_pengembalian')->nullable();
            $table->unsignedBigInteger('id_bukti_penerimaan')->nullable();
            $table->string('sumber_pengembalian')->default('lpj');
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_defisit', 15, 2)->default(0);
            $table->unsignedSmallInteger('jenis_pembayaran')->default(JenisPengembalian::CASH->value);
            $table->date('tanggal_pembayaran')->nullable();
            $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
            $table->string('sumber_defisit')->default('lpj');
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja_investasis')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->string('honorable_type')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('bulan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('unit')->nullable();
            $table->string('kegiatan')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->boolean('transport')->default(false);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('source')->nullable();
            $table->string('tanggal')->nullable();
            $table->integer('tahun')->nullable();
            $table->integer('status_approval')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->decimal('jumlah_honor', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }
});

test('BudgetPhaseCalculator calculates defisit budget correctly for event', function () {
    $org = Organization::create(['nama_organization' => 'Unit Test', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker Test']);
    $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Defisit']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $event->id]);

    // Defisit 1: Cash Rp 300.000
    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 300000,
        'jenis_pembayaran' => JenisPengembalian::CASH->value,
    ]);

    // Defisit 2: Transfer Rp 200.000
    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 200000,
        'jenis_pembayaran' => JenisPengembalian::TRANSFER->value,
    ]);

    $totalDefisit = BudgetPhaseCalculator::getDefisitBudget($event);
    expect($totalDefisit)->toBe(500000.0);

    $stats = BudgetPhaseCalculator::getTotalDefisitForEvents([$event->id]);
    expect($stats['total'])->toBe(500000.0)
        ->and($stats['cash'])->toBe(300000.0)
        ->and($stats['transfer'])->toBe(200000.0);
});

test('BudgetPhaseCalculator calculates net persiapan budget considering cash in and defisit', function () {
    $org = Organization::create(['nama_organization' => 'Unit Net', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker Net']);
    $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Net']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $event->id]);

    $anggaran = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'harga_satuan' => 5000000,
        'total_budget_line' => 5000000,
    ]);

    // Pencairan Gross: Rp 5.000.000
    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $frekuensi->id,
        'total_pencairan' => 5000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $anggaran->id,
        'jumlah_pengajuan' => 5000000,
    ]);

    // Cash In: Pengembalian Rp 1.000.000
    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_yang_dikembalikan' => 1000000,
        'jenis_pengembalian' => JenisPengembalian::CASH->value,
    ]);

    // Defisit: Penggantian Rp 250.000
    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 250000,
        'jenis_pembayaran' => JenisPengembalian::CASH->value,
    ]);

    // Net Persiapan = Gross (5.000.000) - CashIn (1.000.000) + Defisit (250.000) = 4.250.000
    $netPersiapan = BudgetPhaseCalculator::getNetPersiapanBudgetTotal($event);
    expect($netPersiapan)->toBe(4250000.0);
});

test('BudgetPhaseCalculator calculates honor budget correctly with BOS and non-BOS filtering without column errors', function () {
    $sumberSpp = \App\Models\SumberDana::create(['slug' => 'spp']);
    $sumberBos = \App\Models\SumberDana::create(['slug' => 'bos']);

    $org = Organization::create(['nama_organization' => 'Unit Honor', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker Honor']);
    $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Honor']);

    $anggaranSpp = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_sumber_dana' => $sumberSpp->id,
        'harga_satuan' => 1000000,
        'total_budget_line' => 1000000,
    ]);

    $anggaranBos = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_sumber_dana' => $sumberBos->id,
        'harga_satuan' => 500000,
        'total_budget_line' => 500000,
    ]);

    $rincianSpp = \App\Models\HonorNonEkskur::withoutEvents(fn() => \App\Models\HonorNonEkskur::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_anggaran_program_kerja' => $anggaranSpp->id,
        'jumlah_honor' => 1000000,
    ]));

    $rincianBos = \App\Models\HonorNonEkskur::withoutEvents(fn() => \App\Models\HonorNonEkskur::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_anggaran_program_kerja' => $anggaranBos->id,
        'jumlah_honor' => 500000,
    ]));

    \App\Models\PengajuanHonor::withoutEvents(fn() => \App\Models\PengajuanHonor::create([
        'honorable_type' => \App\Models\HonorNonEkskur::class,
        'honorable_id' => $rincianSpp->id,
        'total_amount' => 1000000,
        'status_approval' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]));

    \App\Models\PengajuanHonor::withoutEvents(fn() => \App\Models\PengajuanHonor::create([
        'honorable_type' => \App\Models\HonorNonEkskur::class,
        'honorable_id' => $rincianBos->id,
        'total_amount' => 500000,
        'status_approval' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]));

    // All sources
    $totalAll = BudgetPhaseCalculator::getHonorBudget($event, excludeBos: false, onlyBos: false);
    expect($totalAll)->toBe(1500000.0);

    // Exclude BOS (only SPP)
    $totalExcludeBos = BudgetPhaseCalculator::getHonorBudget($event, excludeBos: true, onlyBos: false);
    expect($totalExcludeBos)->toBe(1000000.0);

    // Only BOS
    $totalOnlyBos = BudgetPhaseCalculator::getHonorBudget($event, excludeBos: false, onlyBos: true);
    expect($totalOnlyBos)->toBe(500000.0);
});

test('SisaBudgetHelper restores available budget when Cash In is returned', function () {
    $org = Organization::create(['nama_organization' => 'Unit Sisa', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker Sisa']);
    $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Sisa']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $event->id]);

    $anggaran = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'harga_satuan' => 10000000,
        'total_budget_line' => 10000000,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $frekuensi->id,
        'total_pencairan' => 6000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $anggaran->id,
        'jumlah_pengajuan' => 6000000,
    ]);

    // Awal: Sisa = 10.000.000 - 6.000.000 = 4.000.000
    $sisaAwal = SisaBudgetHelper::getSisaBudgetUmum(null, $anggaran->id);
    expect($sisaAwal)->toBe(4000000.0);

    // Setelah ada Cash In pengembalian Rp 2.000.000 pada pencairan ini
    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'id_pengajuan_pencairan_anggaran' => $pencairan->id,
        'jumlah_yang_dikembalikan' => 2000000,
        'jenis_pengembalian' => JenisPengembalian::CASH->value,
        'sumber_pengembalian' => 'pencairan',
    ]);

    // Sisa Pulih: Sisa = 10.000.000 - (6.000.000 - 2.000.000) = 6.000.000
    $sisaSetelahCashIn = SisaBudgetHelper::getSisaBudgetUmum(null, $anggaran->id);
    expect($sisaSetelahCashIn)->toBe(6000000.0);
});

test('UnitBudgetCalculationHelper accurately computes Unit Net Disbursed and Sisa Available Budget', function () {
    $org = Organization::create(['nama_organization' => 'Unit Master', 'anggaran_organization' => 20000000]); // Plafon 20 Juta
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker Master']);
    $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Master']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $event->id]);

    $anggaran = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'harga_satuan' => 15000000,
        'total_budget_line' => 15000000,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $frekuensi->id,
        'total_pencairan' => 12000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $anggaran->id,
        'jumlah_pengajuan' => 12000000,
    ]);

    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_yang_dikembalikan' => 3000000,
        'jenis_pengembalian' => JenisPengembalian::CASH->value,
    ]);

    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 500000,
        'jenis_pembayaran' => JenisPengembalian::CASH->value,
    ]);

    // Gross Disbursed = 12.000.000
    // Total CashIn = 3.000.000
    // Total Defisit = 500.000
    // Net Disbursed = 12.000.000 - 3.000.000 + 500.000 = 9.500.000
    expect(UnitBudgetCalculationHelper::getTotalCashInUnit($org->id))->toBe(3000000.0);
    expect(UnitBudgetCalculationHelper::getTotalDefisitUnit($org->id))->toBe(500000.0);
    expect(UnitBudgetCalculationHelper::getNetDisbursedBudget($org->id))->toBe(9500000.0);

    // Sisa Budget Tersedia Unit = Plafon (20.000.000) - Net Disbursed (9.500.000) = 10.500.000
    expect(UnitBudgetCalculationHelper::getSisaBudgetTersediaUnit($org->id))->toBe(10500000.0);
});
