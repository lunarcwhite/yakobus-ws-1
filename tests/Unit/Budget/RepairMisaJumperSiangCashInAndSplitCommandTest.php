<?php

namespace Tests\Unit\Budget;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\BuktiPenerimaan;
use App\Models\CashIn;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Budget\SisaBudgetHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RepairMisaJumperSiangCashInAndSplitCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        Schema::dropIfExists('activity_log');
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

        Schema::dropIfExists('bidang');
        Schema::dropIfExists('organization');
        Schema::dropIfExists('program_kerja');
        Schema::dropIfExists('siswas');
        Schema::dropIfExists('kelas');

        Schema::dropIfExists('anggaran_program_kerja');
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('item_anggaran');
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_item_anggaran')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('rincian_honor');
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->decimal('jumlah_honor', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('realisasi_anggarans');
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('cash_ins');
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->unsignedTinyInteger('jenis_pengembalian')->default(1);
            $table->date('tanggal_pengembalian')->nullable();
            $table->unsignedBigInteger('id_bukti_penerimaan')->nullable();
            $table->string('sumber_pengembalian')->nullable();
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('bukti_penerimaans');
        Schema::create('bukti_penerimaans', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti')->nullable();
            $table->date('tanggal')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('pengajuan_anggaran_diambil');
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran');
            $table->date('tanggal_diambil')->nullable();
            $table->string('nama_yang_mengambil')->nullable();
            $table->string('no_kwitansi')->nullable();
            $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('rincian_item_pencairan_anggarans');
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran');
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->string('keterangan')->nullable();
            $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('pengajuan_pencairan_anggarans');
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_group_cek')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->unsignedTinyInteger('status_approval')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('nama_sub_kegiatan')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedTinyInteger('frekuensi')->nullable();
            $table->timestamps();
        });

        TanggalPelaksanaanKegiatan::create([
            'id' => 340,
            'nama_kegiatan' => 'Misa Jumat Pertama Smt 1 (siang)',
            'frekuensi' => 3,
        ]);

        TanggalFrekuensiPelaksanaanProject::create([
            'id' => 47120,
            'id_tanggal_pelaksanaan_kegiatan' => 340,
            'tanggal_mulai' => '2026-09-04',
            'tanggal_selesai' => '2026-09-04',
            'nama_sub_kegiatan' => 'Misa Jum-Per bulan September Unit SMP & SMA Pkl. 09.50',
        ]);

        TanggalFrekuensiPelaksanaanProject::create([
            'id' => 47121,
            'id_tanggal_pelaksanaan_kegiatan' => 340,
            'tanggal_mulai' => '2026-12-04',
            'tanggal_selesai' => '2026-12-04',
        ]);

        \App\Models\ItemAnggaran::create(['id' => 17, 'nama_item_anggaran' => 'Stipendium misa']);
        \App\Models\ItemAnggaran::create(['id' => 57, 'nama_item_anggaran' => 'Kegiatan marketing - pengganti konsumsi']);

        \App\Models\AnggaranProgramKerja::create([
            'id' => 8052,
            'id_tanggal_pelaksanaan_kegiatan' => 340,
            'id_item_anggaran' => 17,
            'total_budget_line' => 2250000,
        ]);

        \App\Models\AnggaranProgramKerja::create([
            'id' => 8053,
            'id_tanggal_pelaksanaan_kegiatan' => 340,
            'id_item_anggaran' => 57,
            'total_budget_line' => 150000,
        ]);

        PengajuanPencairanAnggaran::create([
            'id' => 184,
            'id_group_cek' => 17,
            'id_tgl_frekuensi' => 47120,
            'id_tanggal_pelaksanaan_kegiatan' => 340,
            'keterangan_kebutuhan_anggaran' => 'Kebutuhan untuk Stipendium & Konsumsi/Snack Romo.',
            'tanggal_dibutuhkan' => '2026-09-02',
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 2400000,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'submitted_at' => '2026-08-30 16:41:56',
            'approved_at' => '2026-08-31 18:07:10',
        ]);

        RincianItemPencairanAnggaran::create([
            'id' => 399,
            'id_pencairan_anggaran' => 184,
            'id_anggaran' => 8052,
            'keterangan' => 'Stipemdium Misa Jum-Per siang Sem. 1 (Sept., Des.-pagi & siang)',
            'jumlah_pengajuan' => 2250000,
        ]);

        RincianItemPencairanAnggaran::create([
            'id' => 400,
            'id_pencairan_anggaran' => 184,
            'id_anggaran' => 8053,
            'keterangan' => 'Snack Romo untuk Misa Jum-Per siang Sem. 1 (Sept., Des.-pagi & siang)',
            'jumlah_pengajuan' => 150000,
        ]);

        PengajuanAnggaranDiambil::create([
            'id' => 58,
            'id_pengajuan_pencairan_anggaran' => 184,
            'tanggal_diambil' => '2026-09-03',
            'nama_yang_mengambil' => 'SR ROSA RISKA PUTRI',
            'no_kwitansi' => '009/CCD/2627/IX/2026',
            'jumlah_anggaran_yang_diambil' => 800000,
        ]);

        BuktiPenerimaan::create([
            'id' => 14,
            'no_bukti' => 'BKM/20260919/003',
            'tanggal' => '2026-09-19',
            'keterangan' => 'Otomatis dibuat untuk CashIn event dengan pengembalian > Rp 500.000',
        ]);

        CashIn::create([
            'id' => 25,
            'id_tanggal_frekuensi_pelaksanaan_project' => 47120,
            'id_pengajuan_pencairan_anggaran' => null,
            'jumlah_yang_dikembalikan' => 1600000,
            'jenis_pengembalian' => 1,
            'id_bukti_penerimaan' => 14,
            'sumber_pengembalian' => 'pencairan',
            'no_lpj' => '007/LPJ-CCD/2627/IX/2026',
        ]);
    }

    public function test_dry_run_does_not_modify_database(): void
    {
        $exitCode = Artisan::call('budget:repair-misa-jumper-siang-cashin-and-split', ['--dry-run' => true]);
        $this->assertEquals(0, $exitCode);

        $this->assertNotNull(CashIn::withoutGlobalScopes()->find(25));
        $this->assertNotNull(BuktiPenerimaan::find(14));

        $p184 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(184);
        $this->assertEquals(2400000.0, (float) $p184->total_pencairan);
        $this->assertNull(
            PengajuanPencairanAnggaran::withoutGlobalScopes()
                ->where('id_tanggal_pelaksanaan_kegiatan', 340)
                ->where('id_tgl_frekuensi', 47121)
                ->first()
        );
    }

    public function test_real_execution_repairs_cash_in_and_splits_pencairan_for_september_and_december(): void
    {
        $exitCode = Artisan::call('budget:repair-misa-jumper-siang-cashin-and-split');
        $this->assertEquals(0, $exitCode);

        $this->assertNull(CashIn::withoutGlobalScopes()->find(25));
        $this->assertNull(BuktiPenerimaan::find(14));

        $p184 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(184);
        $this->assertEquals(800000.0, (float) $p184->total_pencairan);
        $this->assertEquals(47120, $p184->id_tgl_frekuensi);
        $this->assertEquals(750000.0, (float) RincianItemPencairanAnggaran::withoutGlobalScopes()->find(399)->jumlah_pengajuan);
        $this->assertEquals(50000.0, (float) RincianItemPencairanAnggaran::withoutGlobalScopes()->find(400)->jumlah_pengajuan);
        $this->assertEquals(0.0, LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($p184));

        $pad58 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(58);
        $this->assertEquals(184, $pad58->id_pengajuan_pencairan_anggaran);

        $pDes = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 340)
            ->where('id_tgl_frekuensi', 47121)
            ->first();
        $this->assertNotNull($pDes);
        $this->assertEquals(17, $pDes->id_group_cek);
        $this->assertEquals('Cash', $pDes->jenis_pencairan_anggaran);
        $this->assertEquals(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE, $pDes->status_approval);
        $this->assertEquals(1600000.0, (float) $pDes->total_pencairan);
        $this->assertEquals(1600000.0, LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($pDes));

        $rincianDes = RincianItemPencairanAnggaran::withoutGlobalScopes()
            ->where('id_pencairan_anggaran', $pDes->id)
            ->get()
            ->keyBy('id_anggaran');
        $this->assertEquals(1500000.0, (float) $rincianDes->get(8052)->jumlah_pengajuan);
        $this->assertEquals(100000.0, (float) $rincianDes->get(8053)->jumlah_pengajuan);

        SisaBudgetHelper::clearRuntimeCache();
        $batch = SisaBudgetHelper::getSisaBudgetUmumBatch(340);
        $this->assertEquals(0.0, $batch[8052]['sisa']);
        $this->assertEquals(0.0, $batch[8053]['sisa']);

        // Idempotensi: jalankan ulang command tidak menduplikasi data
        $reExit = Artisan::call('budget:repair-misa-jumper-siang-cashin-and-split');
        $this->assertEquals(0, $reExit);
        $this->assertCount(2, PengajuanPencairanAnggaran::withoutGlobalScopes()->where('id_tanggal_pelaksanaan_kegiatan', 340)->get());
    }

    public function test_execution_when_cash_in_25_already_deleted_beforehand(): void
    {
        CashIn::withoutGlobalScopes()->find(25)?->delete();
        $this->assertNull(CashIn::withoutGlobalScopes()->find(25));
        $this->assertNotNull(BuktiPenerimaan::find(14));

        $exitCode = Artisan::call('budget:repair-misa-jumper-siang-cashin-and-split');
        $this->assertEquals(0, $exitCode);

        $this->assertNull(BuktiPenerimaan::find(14));
        $this->assertEquals(800000.0, (float) PengajuanPencairanAnggaran::withoutGlobalScopes()->find(184)->total_pencairan);

        $pDes = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 340)
            ->where('id_tgl_frekuensi', 47121)
            ->first();
        $this->assertNotNull($pDes);
        $this->assertEquals(1600000.0, (float) $pDes->total_pencairan);
    }
}
