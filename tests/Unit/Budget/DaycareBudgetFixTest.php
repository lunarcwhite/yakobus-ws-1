<?php

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusFrekuensi;
use App\Models\AnggaranProgramKerja;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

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

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->tinyInteger('frekuensi')->default(0);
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
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('q1_kuantitas')->nullable();
            $table->integer('q2_frekuensi')->nullable();
            $table->integer('q3_volume')->nullable();
            $table->double('harga_satuan')->nullable();
            $table->double('total_budget_line')->nullable();
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('jenis_pencairan_anggaran')->nullable();
            $table->double('total_pencairan')->default(0);
            $table->integer('status_approval')->default(0);
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->double('jumlah_pengajuan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->double('q2_frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->double('q3_volume')->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->double('jumlah_q1_q2_q3')->default(1);
            $table->double('harga_satuan')->default(0);
            $table->double('total')->default(0);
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

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->double('jumlah_yang_dikembalikan')->default(0);
            $table->string('sumber_pengembalian')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->double('jumlah_defisit')->default(0);
            $table->timestamps();
        });
    }
});

test('LpjBudgetHelper::calculateTotalAnggaran calculates properly for multi-tanggal Kuartal event', function () {
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Kebutuhan Harian Habis Pakai Daycare',
        'frekuensi' => StatusFrekuensi::Kuartal->value,
    ]);

    $freq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'tanggal_mulai' => '2026-08-28',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $freq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-12-31',
    ]);

    // Pencairan disetujui pada freq1 (Kuartal 1)
    PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'id_tgl_frekuensi' => $freq1->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1242386,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);

    // Frekuensi 1 harus memiliki budget Rp 1.242.386
    expect(LpjBudgetHelper::calculateTotalAnggaran($freq1))->toBe(1242386.0);

    // Frekuensi 2 belum dicairkan, harus Rp 0
    expect(LpjBudgetHelper::calculateTotalAnggaran($freq2))->toBe(0.0);
});

test('syncTransferToRealisasi does not overwrite items sharing the same master item', function () {
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Pengadaan Mainan Daycare',
        'frekuensi' => StatusFrekuensi::Kuartal->value,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'tanggal_mulai' => '2026-08-28',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $apk1 = AnggaranProgramKerja::create([
        'id_item_anggaran' => 74,
        'keterangan' => 'Lego Jumbo',
        'q1_kuantitas' => 2,
        'harga_satuan' => 150000,
        'total_budget_line' => 300000,
    ]);

    $apk2 = AnggaranProgramKerja::create([
        'id_item_anggaran' => 74, // Master item sama!
        'keterangan' => 'Puzzle Huruf',
        'q1_kuantitas' => 1,
        'harga_satuan' => 15000,
        'total_budget_line' => 15000,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'id_tgl_frekuensi' => $freq->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 315000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);

    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $apk1->id,
        'keterangan' => 'Lego Jumbo Rincian',
        'jumlah_pengajuan' => 300000,
    ]);

    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $apk2->id,
        'keterangan' => 'Puzzle Huruf Rincian',
        'jumlah_pengajuan' => 15000,
    ]);

    // Jalankan sync
    LpjBudgetHelper::syncTransferToRealisasi($pencairan);

    // Keduanya harus terbuat di realisasi tanpa saling overwrite
    $realisasis = RealisasiAnggaran::where('id_pencairan_anggaran', $pencairan->id)->get();
    expect($realisasis)->toHaveCount(2)
        ->and((float) $realisasis->sum('total'))->toBe(315000.0);

    // Pastikan id_anggaran_program_kerja masing-masing terisi sesuai
    $realisasiApkIds = $realisasis->pluck('id_anggaran_program_kerja')->toArray();
    expect($realisasiApkIds)->toContain($apk1->id)
        ->and($realisasiApkIds)->toContain($apk2->id);
});

test('DisplayJadwalPelaksanaan::getDropdownOptionsForEvent formats kuartal labels descriptively', function () {
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Kegiatan Kuartal Daycare',
        'frekuensi' => StatusFrekuensi::Kuartal->value,
    ]);

    $freq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'tanggal_mulai' => '2026-08-28',
        'tanggal_selesai' => '2026-09-30',
    ]);

    $freq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-12-31',
    ]);

    $options = DisplayJadwalPelaksanaan::getDropdownOptionsForEvent($kegiatan->id);

    expect($options)->toBeArray()
        ->and($options)->toHaveKey($freq1->id)
        ->and($options)->toHaveKey($freq2->id)
        ->and($options[$freq1->id])->toContain('Kuartal 1')
        ->and($options[$freq1->id])->toContain('30 Sep 2026')
        ->and($options[$freq2->id])->toContain('Kuartal 2')
        ->and($options[$freq2->id])->toContain('31 Dec 2026');
});
