<?php

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan;
use App\Models\AnggaranProgramKerja;
use App\Models\CashIn;
use App\Models\HonorNonEkskur;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\RealisasiAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\SisaBudgetHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();
    Cache::flush();
    SisaBudgetHelper::clearRuntimeCache();
    ViewPencairan::clearSummaryCache();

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
            $table->integer('frekuensi')->default(0);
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
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->integer('status_approval')->default(StatusApprovalPencairanAnggaran::PENDING->value);
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('transfer_pencairan_anggaran')) {
        Schema::create('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->string('nama_bank')->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('no_rekening')->nullable();
            $table->string('invoice_pembayaran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_rincian_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->string('sumber_pengembalian')->default('pencairan');
            $table->string('no_lpj')->nullable();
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

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('honorable');
            $table->integer('status_approval')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_anggaran_diambil')) {
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_anggaran_yang_diambil')->default(0);
            $table->string('no_kwitansi')->nullable();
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
});

test('getSisaBudgetUmumBatch calculates available budget accurately and identically to single helper', function () {
    $org = Organization::create(['nama_organization' => 'Unit Test', 'anggaran_organization' => 10000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker Test']);
    $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Test']);

    $item1 = ItemAnggaran::create(['nama_item_anggaran' => 'Konsumsi']);
    $item2 = ItemAnggaran::create(['nama_item_anggaran' => 'Perlengkapan']);

    $apk1 = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item1->id,
        'harga_satuan' => 1000000,
        'total_budget_line' => 1000000,
    ]);

    $apk2 = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item2->id,
        'harga_satuan' => 500000,
        'total_budget_line' => 500000,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
        'total_pencairan' => 400000,
    ]);

    $rincian1 = RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $apk1->id,
        'jumlah_pengajuan' => 400000,
    ]);

    // Test Batch Calculation
    $batch = SisaBudgetHelper::getSisaBudgetUmumBatch($event->id);

    expect($batch)->toHaveKey($apk1->id);
    expect($batch)->toHaveKey($apk2->id);

    // Sisa apk1 should be 1.000.000 - 400.000 = 600.000
    expect($batch[$apk1->id]['sisa'])->toBe(600000.0);
    expect($batch[$apk2->id]['sisa'])->toBe(500000.0);

    // Match with individual getSisaBudgetUmum
    expect(SisaBudgetHelper::getSisaBudgetUmum(null, $apk1->id))->toBe(600000.0);
    expect(SisaBudgetHelper::getSisaBudgetUmum(null, $apk2->id))->toBe(500000.0);

    // Edit mode test (excluding current rincian)
    $batchEdit = SisaBudgetHelper::getSisaBudgetUmumBatch($event->id, $rincian1->id);
    expect($batchEdit[$apk1->id]['sisa'])->toBe(1000000.0);
});

test('getSisaBudgetUmumBatch restores available budget when cash in is returned', function () {
    $event = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event CashIn']);
    $item = ItemAnggaran::create(['nama_item_anggaran' => 'Sewa Gedung']);

    $apk = AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 2000000,
        'total_budget_line' => 2000000,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'total_pencairan' => 1500000,
    ]);

    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $apk->id,
        'jumlah_pengajuan' => 1500000,
    ]);

    // Before CashIn: sisa = 2.000.000 - 1.500.000 = 500.000
    SisaBudgetHelper::clearRuntimeCache();
    $batchBefore = SisaBudgetHelper::getSisaBudgetUmumBatch($event->id);
    expect($batchBefore[$apk->id]['sisa'])->toBe(500000.0);

    // Return 300.000 via CashIn
    CashIn::create([
        'id_pengajuan_pencairan_anggaran' => $pencairan->id,
        'jumlah_yang_dikembalikan' => 300000,
        'sumber_pengembalian' => 'pencairan',
    ]);

    SisaBudgetHelper::clearRuntimeCache();
    $batchAfter = SisaBudgetHelper::getSisaBudgetUmumBatch($event->id);

    // After CashIn: net used = 1.500.000 - 300.000 = 1.200.000 -> sisa = 2.000.000 - 1.200.000 = 800.000
    expect($batchAfter[$apk->id]['sisa'])->toBe(800000.0);
    expect(SisaBudgetHelper::getSisaBudgetUmum(null, $apk->id))->toBe(800000.0);
});

test('ViewPencairan::getPencairanSummary aggregates metrics accurately and caches per request', function () {
    $event = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Summary']);
    $item = ItemAnggaran::create(['nama_item_anggaran' => 'Spanduk']);

    AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 3000000,
        'total_budget_line' => 3000000,
    ]);

    $pDraft = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'jenis_pencairan_anggaran' => 'Cash',
        'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
        'total_pencairan' => 500000,
    ]);

    $pApproved = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'jenis_pencairan_anggaran' => 'Cash',
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
        'total_pencairan' => 1000000,
    ]);

    PengajuanAnggaranDiambil::create([
        'id_pengajuan_pencairan_anggaran' => $pApproved->id,
        'jumlah_anggaran_yang_diambil' => 700000,
    ]);

    ViewPencairan::clearSummaryCache();
    $summary = ViewPencairan::getPencairanSummary($event);

    expect($summary['budget_plan'])->toBe(3000000.0);
    expect($summary['draft_pengajuan'])->toBe(500000.0);
    expect($summary['approved'])->toBe(1000000.0);
    expect($summary['realisasi_cash'])->toBe(700000.0);
    expect($summary['belum_diambil_cash'])->toBe(300000.0); // 1.000.000 - 700.000
    expect($summary['budget_left'])->toBe(1500000.0); // 3.000.000 - 1.500.000 total pencairan
});

test('repeater options exclude budget items already selected in sibling rows', function () {
    $event = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Exclusion']);
    $item1 = ItemAnggaran::create(['nama_item_anggaran' => 'Konsumsi']);
    $item2 = ItemAnggaran::create(['nama_item_anggaran' => 'Perlengkapan']);
    $item3 = ItemAnggaran::create(['nama_item_anggaran' => 'Dokumentasi']);

    $apk1 = AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item1->id,
        'harga_satuan' => 1000000,
        'total_budget_line' => 1000000,
    ]);

    $apk2 = AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item2->id,
        'harga_satuan' => 500000,
        'total_budget_line' => 500000,
    ]);

    $apk3 = AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item3->id,
        'harga_satuan' => 750000,
        'total_budget_line' => 750000,
    ]);

    // Simulate repeater state with 2 rows: Row 1 has selected apk1 (id 1), Row 2 is new (null)
    $repeaterState = [
        'row-1' => ['id_anggaran' => $apk1->id, 'jumlah_pengajuan' => 500000],
        'row-2' => ['id_anggaran' => null, 'jumlah_pengajuan' => null],
    ];

    // Helper closure matching the form options logic
    $getFilteredOptions = function (?int $currentAnggaranId, array $allRepeaterItems, int $eventId) {
        $selectedOtherIds = collect($allRepeaterItems)
            ->pluck('id_anggaran')
            ->filter()
            ->reject(fn ($id) => (string) $id === (string) $currentAnggaranId)
            ->map(fn ($id) => (int) $id)
            ->all();

        $batch = SisaBudgetHelper::getSisaBudgetUmumBatch($eventId);

        $options = [];
        foreach ($batch as $angId => $item) {
            if (in_array((int) $angId, $selectedOtherIds, true)) {
                continue;
            }

            if ($item['sisa'] > 0 || (string) $angId === (string) $currentAnggaranId) {
                $options[$angId] = $item['model']->itemAnggaran->nama_item_anggaran;
            }
        }

        return $options;
    };

    // In Row 2 (new row), apk1 should be excluded because Row 1 already picked it
    $optionsRow2 = $getFilteredOptions(null, $repeaterState, $event->id);
    expect($optionsRow2)->not->toHaveKey($apk1->id);
    expect($optionsRow2)->toHaveKey($apk2->id);
    expect($optionsRow2)->toHaveKey($apk3->id);

    // In Row 1 (already has apk1), apk1 MUST still be present so it displays properly
    $optionsRow1 = $getFilteredOptions($apk1->id, $repeaterState, $event->id);
    expect($optionsRow1)->toHaveKey($apk1->id);
    expect($optionsRow1)->toHaveKey($apk2->id);
    expect($optionsRow1)->toHaveKey($apk3->id);

    // If Row 2 now selects apk2
    $repeaterState['row-2']['id_anggaran'] = $apk2->id;

    // Row 1 options should now exclude apk2
    $optionsRow1Updated = $getFilteredOptions($apk1->id, $repeaterState, $event->id);
    expect($optionsRow1Updated)->toHaveKey($apk1->id);
    expect($optionsRow1Updated)->not->toHaveKey($apk2->id);
    expect($optionsRow1Updated)->toHaveKey($apk3->id);
});

test('getSisaBudgetUmumBatch restores available budget when cash in is returned from LPJ approval', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Rapat Bulanan',
        'frekuensi' => \App\Enums\StatusFrekuensi::Bulanan->value,
    ]);

    $frekuensiJan = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-01-01',
        'tanggal_selesai' => '2026-01-31',
    ]);

    $frekuensiFeb = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-02-01',
        'tanggal_selesai' => '2026-02-28',
    ]);

    $item1 = ItemAnggaran::create(['nama_item_anggaran' => 'Konsumsi Bulanan']);
    $apk = AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item1->id,
        'harga_satuan' => 2000000,
        'total_budget_line' => 2000000,
    ]);

    // Pencairan Januari sebesar 1.000.000
    $pencairanJan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $frekuensiJan->id,
        'total_pencairan' => 1000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);

    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairanJan->id,
        'id_anggaran' => $apk->id,
        'jumlah_pengajuan' => 1000000,
    ]);

    // Realisasi belanja Januari hanya 800.000
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensiJan->id,
        'id_anggaran_program_kerja' => $apk->id,
        'id_item_anggaran' => $item1->id,
        'total' => 800000,
    ]);

    // Sebelum CashIn LPJ: sisa = 2.000.000 - 1.000.000 = 1.000.000
    SisaBudgetHelper::clearRuntimeCache();
    $batchBefore = SisaBudgetHelper::getSisaBudgetUmumBatch($event->id);
    expect($batchBefore[$apk->id]['sisa'])->toBe(1000000.0);

    // Keuangan approve LPJ Januari dan membuat CashIn LPJ sisa 200.000 (id_pengajuan_pencairan_anggaran is NULL)
    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensiJan->id,
        'id_pengajuan_pencairan_anggaran' => null,
        'jumlah_yang_dikembalikan' => 200000,
        'sumber_pengembalian' => 'lpj',
    ]);

    // Setelah CashIn LPJ: sisa harus pulih menjadi 2.000.000 - (1.000.000 - 200.000) = 1.200.000
    SisaBudgetHelper::clearRuntimeCache();
    $batchAfter = SisaBudgetHelper::getSisaBudgetUmumBatch($event->id);
    expect($batchAfter[$apk->id]['sisa'])->toBe(1200000.0);
    expect(SisaBudgetHelper::getSisaBudgetUmum(null, $apk->id))->toBe(1200000.0);

    // ViewPencairan summary juga harus merefleksikan cash in LPJ dan tidak mengurangi belum_diambil_cash bila sumber_pengembalian = 'lpj'
    ViewPencairan::clearSummaryCache();
    $summary = ViewPencairan::getPencairanSummary($event);
    expect($summary['budget_left'])->toBe(1200000.0);
    expect($summary['cash_in'])->toBe(200000.0);
    expect($summary['belum_diambil_cash'])->toBe(1000000.0);
});

test('ViewPencairan::getPencairanSummary subtracts CashIn sumber pencairan from belum_diambil_cash', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Multi Periode CashIn Pencairan',
        'frekuensi' => \App\Enums\StatusFrekuensi::Bulanan->value,
    ]);

    $frekuensi1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-09-04',
        'tanggal_selesai' => '2026-09-04',
    ]);

    $item = ItemAnggaran::create(['nama_item_anggaran' => 'Stipendium']);
    AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 2400000,
        'total_budget_line' => 2400000,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $frekuensi1->id,
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 2400000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);

    PengajuanAnggaranDiambil::create([
        'id_pengajuan_pencairan_anggaran' => $pencairan->id,
        'jumlah_anggaran_yang_diambil' => 800000,
    ]);

    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi1->id,
        'id_pengajuan_pencairan_anggaran' => null,
        'jumlah_yang_dikembalikan' => 1600000,
        'sumber_pengembalian' => 'pencairan',
    ]);

    ViewPencairan::clearSummaryCache();
    $summary = ViewPencairan::getPencairanSummary($event);

    expect($summary['approved'])->toBe(2400000.0);
    expect($summary['realisasi_cash'])->toBe(800000.0);
    expect($summary['cash_in'])->toBe(1600000.0);
    expect($summary['belum_diambil_cash'])->toBe(0.0);
    expect($summary['budget_left'])->toBe(1600000.0);
});

test('PengajuanAnggaran table columns account for returned CashIn in budget_diajukan and sisa_budget', function () {
    $employee = (new \App\Models\Employee())->setRawAttributes(['id' => 7, 'nama' => 'PIC Misa']);
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->id = 99;
    $user->setRelation('employee', $employee);
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array('PIC_EVENT', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => in_array('PIC_EVENT', (array) $roles, true));
    $this->actingAs($user);

    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event CashIn Table Test',
    ]);

    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-09-04',
        'tanggal_selesai' => '2026-09-04',
    ]);

    $item = ItemAnggaran::create(['nama_item_anggaran' => 'Stipendium']);
    AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'harga_satuan' => 2400000,
        'total_budget_line' => 2400000,
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $frekuensi->id,
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 2400000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);

    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'id_pengajuan_pencairan_anggaran' => null,
        'jumlah_yang_dikembalikan' => 1600000,
        'sumber_pengembalian' => 'pencairan',
    ]);

    $page = new \App\Filament\Pages\Anggaran\PengajuanAnggaran();
    $page->bootedInteractsWithTable();
    $configuredTable = $page->getTable();

    $diajukanState = $configuredTable->getColumn('total_budget_diajukan')->record($event)->getState();
    $sisaState = $configuredTable->getColumn('sisa_budget')->record($event)->getState();

    expect($diajukanState)->toBe(800000.0);
    expect($sisaState)->toBe(1600000.0);
});

test('SisaBudgetHelper, ViewHonor, and HonorEvent exclude rejected pencairan from blocking honor and budget', function () {
    \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewHonor::clearSummaryCache();

    $kategoriHonor = KategoriItemAnggaran::create([
        'nama_kategori_item_anggaran' => 'Honorarium Kegiatan',
    ]);
    $itemHonor = ItemAnggaran::create([
        'nama_item_anggaran' => 'Kegiatan dalam kota - menginap',
        'kategori_item_anggaran_id' => $kategoriHonor->id,
    ]);
    $itemPerlengkapan = ItemAnggaran::create([
        'nama_item_anggaran' => 'Perlengkapan kegiatan',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'KLOTER I',
    ]);

    $anggaranHonor = AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $itemHonor->id,
        'harga_satuan' => 9000000,
        'total_budget_line' => 9000000,
    ]);
    $anggaranPerlengkapan = AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $itemPerlengkapan->id,
        'harga_satuan' => 6000000,
        'total_budget_line' => 6000000,
    ]);

    $approvedPencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1836000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);
    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $approvedPencairan->id,
        'id_anggaran' => $anggaranPerlengkapan->id,
        'jumlah_pengajuan' => 1836000,
    ]);

    $rejectedPencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 10200000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
    ]);
    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $rejectedPencairan->id,
        'id_anggaran' => $anggaranHonor->id,
        'jumlah_pengajuan' => 9000000,
    ]);
    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $rejectedPencairan->id,
        'id_anggaran' => $anggaranPerlengkapan->id,
        'jumlah_pengajuan' => 1200000,
    ]);

    SisaBudgetHelper::clearRuntimeCache();

    expect(SisaBudgetHelper::getSisaBudgetHonor(null, $anggaranHonor->id))->toBe(9000000.0)
        ->and(SisaBudgetHelper::getSisaBudgetUmum(null, $anggaranHonor->id))->toBe(9000000.0)
        ->and(SisaBudgetHelper::getSisaBudgetUmum(null, $anggaranPerlengkapan->id))->toBe(4164000.0);

    $batch = SisaBudgetHelper::getSisaBudgetUmumBatch($event->id);
    expect($batch[$anggaranHonor->id]['sisa'])->toBe(9000000.0)
        ->and($batch[$anggaranPerlengkapan->id]['sisa'])->toBe(4164000.0);

    $honorSummary = \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewHonor::getHonorSummary($event->id);
    expect((float) $honorSummary['budget_honor'])->toBe(9000000.0)
        ->and((float) $honorSummary['honor_pencairan_total'])->toBe(0.0)
        ->and((float) $honorSummary['honor_pencairan_draft'])->toBe(0.0)
        ->and((float) $honorSummary['honor_pencairan_submitted'])->toBe(0.0)
        ->and((float) $honorSummary['honor_pencairan_approved'])->toBe(0.0)
        ->and((float) $honorSummary['honor_pencairan_rejected'])->toBe(9000000.0)
        ->and((float) $honorSummary['sisa_budget_honor'])->toBe(9000000.0);

    $pencairanSummary = ViewPencairan::getPencairanSummary($event->id);
    expect((float) $pencairanSummary['honor_total'])->toBe(0.0)
        ->and((float) $pencairanSummary['honor_draft'])->toBe(0.0)
        ->and((float) $pencairanSummary['honor_submitted'])->toBe(0.0)
        ->and((float) $pencairanSummary['honor_approved'])->toBe(0.0)
        ->and((float) $pencairanSummary['honor_rejected'])->toBe(0.0)
        ->and((float) $pencairanSummary['budget_left'])->toBe(13164000.0);

    $rowSummary = \App\Filament\Pages\Anggaran\PengajuanAnggaran::calculateRowBudgetSummary($event);
    expect($rowSummary['budget_diajukan'])->toBe(1836000.0)
        ->and($rowSummary['sisa_budget'])->toBe(13164000.0);

    // Simulasi user mengajukan honor lewat menu Laporan Honor setelah pencairan direject
    HonorNonEkskur::withoutEvents(fn () => HonorNonEkskur::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_anggaran_program_kerja' => $anggaranHonor->id,
        'jumlah_honor' => 9000000,
    ]));

    SisaBudgetHelper::clearRuntimeCache();
    ViewPencairan::clearSummaryCache();

    // Budget left di ViewPencairan dan PengajuanAnggaran tidak terpotong ganda oleh pencairan yang direject
    $pencairanSummaryAfterHonor = ViewPencairan::getPencairanSummary($event->id);
    expect((float) $pencairanSummaryAfterHonor['honor_total'])->toBe(9000000.0)
        ->and((float) $pencairanSummaryAfterHonor['honor_draft'])->toBe(9000000.0)
        ->and((float) $pencairanSummaryAfterHonor['budget_left'])->toBe(4164000.0);

    $rowSummaryAfterHonor = \App\Filament\Pages\Anggaran\PengajuanAnggaran::calculateRowBudgetSummary($event);
    expect($rowSummaryAfterHonor['budget_diajukan'])->toBe(10836000.0)
        ->and($rowSummaryAfterHonor['sisa_budget'])->toBe(4164000.0);

    // Simulasi user mencoba submit ulang pencairan yang direject setelah honor diajukan -> harus diblokir
    $rm = new \App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager();
    $method = new ReflectionMethod($rm, 'validateBudgetAvailabilityBeforeSubmit');
    $method->setAccessible(true);

    $error = $method->invoke($rm, $rejectedPencairan);
    expect($error)->not->toBeNull()
        ->and($error)->toContain('Kegiatan dalam kota - menginap');

    // Jika rincian honor dihapus dari pencairan atau memakai sisa budget yang masih cukup, submit ulang diperbolehkan
    $approvedValidation = $method->invoke($rm, $approvedPencairan);
    expect($approvedValidation)->toBeNull();
});
