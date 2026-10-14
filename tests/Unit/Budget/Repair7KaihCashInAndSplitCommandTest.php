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
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Repair7KaihCashInAndSplitCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        Schema::dropIfExists('anggaran_program_kerja');
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('realisasi_anggarans');
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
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

        // Seed TPK 706
        TanggalPelaksanaanKegiatan::create([
            'id' => 706,
            'nama_kegiatan' => '7 KAIH: Pemberian Makan Gizi Seimbang',
            'frekuensi' => 3, // Bulanan
        ]);

        // Seed TFPP 35966 s/d 35975
        $tfDates = [
            35966 => '2026-08-31',
            35967 => '2026-09-28',
            35968 => '2026-10-26',
            35969 => '2026-11-30',
            35970 => '2026-12-28',
            35971 => '2027-01-25',
            35972 => '2027-02-22',
            35973 => '2027-03-29',
            35974 => '2027-04-26',
            35975 => '2027-05-31',
        ];
        foreach ($tfDates as $id => $date) {
            TanggalFrekuensiPelaksanaanProject::create([
                'id' => $id,
                'id_tanggal_pelaksanaan_kegiatan' => 706,
                'tanggal_mulai' => $date,
                'tanggal_selesai' => $date,
            ]);
        }

        // Seed Pencairan #58
        PengajuanPencairanAnggaran::create([
            'id' => 58,
            'id_group_cek' => 11,
            'id_tgl_frekuensi' => 35966,
            'id_tanggal_pelaksanaan_kegiatan' => 706,
            'keterangan_kebutuhan_anggaran' => 'Makan Bersama bulan 08, 09, 10 kegiatan 7 KAIH',
            'tanggal_dibutuhkan' => '2026-07-21',
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 3937500,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'submitted_at' => '2026-07-14 07:40:12',
            'approved_at' => '2026-07-20 06:38:46',
        ]);

        RincianItemPencairanAnggaran::create([
            'id' => 105,
            'id_pencairan_anggaran' => 58,
            'id_anggaran' => 7638,
            'keterangan' => 'Jumlah peserta didik semula 68 menjadi 75',
            'jumlah_pengajuan' => 3937500,
        ]);

        // Pengambilan 47 (Agustus) & 83 (September)
        PengajuanAnggaranDiambil::create([
            'id' => 47,
            'id_pengajuan_pencairan_anggaran' => 58,
            'tanggal_diambil' => '2026-08-20',
            'nama_yang_mengambil' => 'Theresia Enik Marwanti',
            'no_kwitansi' => '005/TK/2627/VIII/2026',
            'jumlah_anggaran_yang_diambil' => 1277500,
            'keterangan' => 'MAKAN AUG-26',
        ]);

        PengajuanAnggaranDiambil::create([
            'id' => 83,
            'id_pengajuan_pencairan_anggaran' => 58,
            'tanggal_diambil' => '2026-09-25',
            'nama_yang_mengambil' => 'Theresia Enik Marwanti',
            'no_kwitansi' => '008/TK/2627/IX/2026',
            'jumlah_anggaran_yang_diambil' => 1260000,
            'keterangan' => 'DIAMBIL IBU YANTI',
        ]);

        // Bukti Penerimaan #15 & CashIn #27
        $bp15 = BuktiPenerimaan::create([
            'id' => 15,
            'tanggal' => '2026-09-19',
            'keterangan' => 'Otomatis dibuat untuk CashIn event dengan pengembalian > Rp 500.000',
        ]);

        CashIn::create([
            'id' => 27,
            'id_tanggal_frekuensi_pelaksanaan_project' => 35966,
            'id_pengajuan_pencairan_anggaran' => null,
            'jumlah_yang_dikembalikan' => 2660000,
            'jenis_pengembalian' => 1,
            'id_bukti_penerimaan' => $bp15->id,
            'sumber_pengembalian' => 'pencairan',
        ]);

        // Pencairan #287
        PengajuanPencairanAnggaran::create([
            'id' => 287,
            'id_group_cek' => 11,
            'id_tgl_frekuensi' => 35969,
            'id_tanggal_pelaksanaan_kegiatan' => 706,
            'keterangan_kebutuhan_anggaran' => 'November - Januari',
            'tanggal_dibutuhkan' => '2026-11-01',
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 3885000,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'submitted_at' => '2026-10-01 10:00:00',
            'approved_at' => '2026-10-02 10:00:00',
        ]);

        RincianItemPencairanAnggaran::create([
            'id' => 626,
            'id_pencairan_anggaran' => 287,
            'id_anggaran' => 7638,
            'keterangan' => 'Makan bersama 74 anak',
            'jumlah_pengajuan' => 3885000,
        ]);
    }

    public function test_dry_run_does_not_modify_database(): void
    {
        $exitCode = Artisan::call('budget:repair-7kaih-cashin-and-split', ['--dry-run' => true]);
        $this->assertEquals(0, $exitCode);

        // Pastikan Cash In 27 masih ada
        $this->assertNotNull(CashIn::withoutGlobalScopes()->find(27));
        $this->assertNotNull(BuktiPenerimaan::find(15));

        // Pastikan Pencairan 58 masih 3.937.500
        $p58 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(58);
        $this->assertEquals(3937500.0, (float) $p58->total_pencairan);

        // Pastikan Kwitansi 83 masih di Pencairan 58
        $pad83 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(83);
        $this->assertEquals(58, $pad83->id_pengajuan_pencairan_anggaran);
    }

    public function test_real_execution_repairs_cash_in_and_splits_pencairans(): void
    {
        $exitCode = Artisan::call('budget:repair-7kaih-cashin-and-split');
        $this->assertEquals(0, $exitCode);

        // 1. Verifikasi CashIn #27 dan BP #15 dihapus
        $this->assertNull(CashIn::withoutGlobalScopes()->find(27));
        $this->assertNull(BuktiPenerimaan::find(15));

        // 2. Verifikasi Pencairan #58 disesuaikan ke Rp 1.277.500 (Agustus)
        $p58 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(58);
        $this->assertEquals(1277500.0, (float) $p58->total_pencairan);
        $this->assertEquals(35966, $p58->id_tgl_frekuensi);

        // Kwitansi #47 tetap di Pencairan #58
        $pad47 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(47);
        $this->assertEquals(58, $pad47->id_pengajuan_pencairan_anggaran);

        // 3. Verifikasi Pencairan September dibuat dan Kwitansi #83 dialihkan
        $pSep = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 706)
            ->where('id_tgl_frekuensi', 35967)
            ->first();
        $this->assertNotNull($pSep);
        $this->assertEquals(1260000.0, (float) $pSep->total_pencairan);

        $pad83 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(83);
        $this->assertEquals($pSep->id, $pad83->id_pengajuan_pencairan_anggaran);

        // 4. Verifikasi Pencairan Oktober dibuat sebesar Rp 1.400.000
        $pOkt = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 706)
            ->where('id_tgl_frekuensi', 35968)
            ->first();
        $this->assertNotNull($pOkt);
        $this->assertEquals(1400000.0, (float) $pOkt->total_pencairan);

        // Total akumulatif Pencairan 58 + Sep + Okt = 3.937.500
        $totalAugOkt = (float) $p58->total_pencairan + (float) $pSep->total_pencairan + (float) $pOkt->total_pencairan;
        $this->assertEquals(3937500.0, $totalAugOkt);

        // 5. Verifikasi Pencairan #287 dipecah menjadi Nov, Des, Jan
        $p287 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(287);
        $this->assertEquals(1295000.0, (float) $p287->total_pencairan);
        $this->assertEquals(35969, $p287->id_tgl_frekuensi);

        $pDes = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 706)
            ->where('id_tgl_frekuensi', 35970)
            ->first();
        $this->assertNotNull($pDes);
        $this->assertEquals(1295000.0, (float) $pDes->total_pencairan);

        $pJan = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 706)
            ->where('id_tgl_frekuensi', 35971)
            ->first();
        $this->assertNotNull($pJan);
        $this->assertEquals(1295000.0, (float) $pJan->total_pencairan);

        // Total akumulatif Nov + Des + Jan = 3.885.000
        $totalNovJan = (float) $p287->total_pencairan + (float) $pDes->total_pencairan + (float) $pJan->total_pencairan;
        $this->assertEquals(3885000.0, $totalNovJan);

        // 6. Uji Idempotensi: jalankan ulang command
        $reExit = Artisan::call('budget:repair-7kaih-cashin-and-split');
        $this->assertEquals(0, $reExit);
        $this->assertCount(6, PengajuanPencairanAnggaran::withoutGlobalScopes()->where('id_tanggal_pelaksanaan_kegiatan', 706)->get());
    }

    public function test_execution_when_cash_in_27_already_deleted_beforehand(): void
    {
        // Simulasi Cash In 27 sudah dihapus sebelumnya oleh sistem / user, namun Bukti Penerimaan 15 masih tertinggal
        $cashIn27 = CashIn::withoutGlobalScopes()->find(27);
        $cashIn27->delete();
        $this->assertNull(CashIn::withoutGlobalScopes()->find(27));
        $this->assertNotNull(BuktiPenerimaan::find(15));

        // Pencairan 58 masih bernilai awal 3.937.500
        $p58 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(58);
        $this->assertEquals(3937500.0, (float) $p58->total_pencairan);

        // Jalankan command
        $exitCode = Artisan::call('budget:repair-7kaih-cashin-and-split');
        $this->assertEquals(0, $exitCode);

        // Pastikan Bukti Penerimaan 15 (orphan) ikut dibersihkan
        $this->assertNull(BuktiPenerimaan::find(15));

        // Pastikan Pencairan 58 tetap berhasil dipecah menjadi Agustus, September, Oktober
        $p58Refreshed = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(58);
        $this->assertEquals(1277500.0, (float) $p58Refreshed->total_pencairan);

        $pSep = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 706)
            ->where('id_tgl_frekuensi', 35967)
            ->first();
        $this->assertNotNull($pSep);
        $this->assertEquals(1260000.0, (float) $pSep->total_pencairan);

        $pOkt = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 706)
            ->where('id_tgl_frekuensi', 35968)
            ->first();
        $this->assertNotNull($pOkt);
        $this->assertEquals(1400000.0, (float) $pOkt->total_pencairan);
    }
}
