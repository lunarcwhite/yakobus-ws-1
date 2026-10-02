<?php

namespace Tests\Unit\Budget;

use App\Enums\StatusApprovalPencairanAnggaran;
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

class SplitPengajuanPencairanSainsCommandTest extends TestCase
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

        // Seed data TPK 518
        TanggalPelaksanaanKegiatan::create([
            'id' => 518,
            'nama_kegiatan' => 'Sains dan keterampilan',
            'frekuensi' => 3, // Bulanan
        ]);

        // Seed 10 TFPP
        $dates = [
            '2026-08-03', '2026-09-07', '2026-10-05', '2026-11-02', '2026-12-07',
            '2027-01-04', '2027-02-01', '2027-03-01', '2027-04-05', '2027-05-03',
        ];
        foreach ($dates as $idx => $date) {
            TanggalFrekuensiPelaksanaanProject::create([
                'id' => 25837 + $idx,
                'id_tanggal_pelaksanaan_kegiatan' => 518,
                'tanggal_mulai' => $date,
                'tanggal_selesai' => $date,
            ]);
        }

        // Seed Pencairan 46
        PengajuanPencairanAnggaran::create([
            'id' => 46,
            'id_group_cek' => 10,
            'id_tgl_frekuensi' => 25837,
            'id_tanggal_pelaksanaan_kegiatan' => 518,
            'keterangan_kebutuhan_anggaran' => 'Perlengkapan eksperimen kegiatan belajar mengajar',
            'tanggal_dibutuhkan' => '2026-07-20',
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 5000000,
            'status_approval' => 2,
            'submitted_at' => '2026-07-14 10:37:50',
            'approved_at' => '2026-07-14 13:57:17',
        ]);

        RincianItemPencairanAnggaran::create([
            'id' => 77,
            'id_pencairan_anggaran' => 46,
            'id_anggaran' => 3964,
            'keterangan' => 'Perlengkapan untuk 5 kelas selama 1 tahun ajaran',
            'jumlah_pengajuan' => 5000000,
        ]);

        // Seed Pengambilan 21, 54, dan 105
        PengajuanAnggaranDiambil::create([
            'id' => 21,
            'id_pengajuan_pencairan_anggaran' => 46,
            'tanggal_diambil' => '2026-07-20',
            'nama_yang_mengambil' => 'ALTHEA CALLISTA',
            'no_kwitansi' => '003/TK/2627/VII/2026',
            'jumlah_anggaran_yang_diambil' => 500000,
            'keterangan' => 'KEGIATAN jULI-2026 DIAMBIL IBU YANTI',
        ]);

        PengajuanAnggaranDiambil::create([
            'id' => 54,
            'id_pengajuan_pencairan_anggaran' => 46,
            'tanggal_diambil' => '2026-08-28',
            'nama_yang_mengambil' => 'ALTHEA CALLISTA',
            'no_kwitansi' => '006/TK/2627/VIII/2026',
            'jumlah_anggaran_yang_diambil' => 500000,
            'keterangan' => '',
        ]);

        PengajuanAnggaranDiambil::create([
            'id' => 105,
            'id_pengajuan_pencairan_anggaran' => 46,
            'tanggal_diambil' => '2026-10-02',
            'nama_yang_mengambil' => 'ALTHEA CALLISTA',
            'no_kwitansi' => '009/TK/2627/X/2026',
            'jumlah_anggaran_yang_diambil' => 500000,
            'keterangan' => 'diambil ibu yanti',
        ]);
    }

    public function test_dry_run_does_not_modify_database(): void
    {
        $exitCode = Artisan::call('budget:split-sains-pencairan', ['--dry-run' => true]);
        $this->assertEquals(0, $exitCode);

        // Pastikan tidak ada pengajuan baru yang bertambah
        $count = PengajuanPencairanAnggaran::withoutGlobalScopes()->count();
        $this->assertEquals(1, $count);

        // Pastikan total pencairan ID 46 masih 5.000.000
        $pencairan46 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(46);
        $this->assertEquals(5000000.0, (float) $pencairan46->total_pencairan);

        // Pastikan Kwitansi 54 & 105 masih di ID 46
        $diambil54 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(54);
        $this->assertEquals(46, $diambil54->id_pengajuan_pencairan_anggaran);
        $diambil105 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(105);
        $this->assertEquals(46, $diambil105->id_pengajuan_pencairan_anggaran);
    }

    public function test_real_execution_splits_into_10_periods_and_preserves_kwitansi(): void
    {
        $exitCode = Artisan::call('budget:split-sains-pencairan');
        $this->assertEquals(0, $exitCode);

        // 1. Verifikasi total pengajuan adalah 10 record
        $pencairans = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 518)
            ->get();
        $this->assertCount(10, $pencairans);

        // 2. Verifikasi total pencairan akumulatif tetap 5.000.000 (10 x 500.000)
        $this->assertEquals(5000000.0, (float) $pencairans->sum('total_pencairan'));

        // 3. Verifikasi Pengajuan ID 46 (Periode 1 - Agustus 2026)
        $pencairan46 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(46);
        $this->assertEquals(500000.0, (float) $pencairan46->total_pencairan);
        $this->assertEquals(25837, $pencairan46->id_tgl_frekuensi);

        // Pengambilan ID 21 tetap terhubung ke ID 46
        $diambil21 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(21);
        $this->assertEquals(46, $diambil21->id_pengajuan_pencairan_anggaran);
        $this->assertEquals('003/TK/2627/VII/2026', $diambil21->no_kwitansi);
        $this->assertEquals(500000.0, (float) $diambil21->jumlah_anggaran_yang_diambil);

        // 4. Verifikasi Pengajuan Periode 2 (September 2026)
        $diambil54 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(54);
        $this->assertNotEquals(46, $diambil54->id_pengajuan_pencairan_anggaran);

        $pencairanSeptember = PengajuanPencairanAnggaran::withoutGlobalScopes()->find($diambil54->id_pengajuan_pencairan_anggaran);
        $this->assertNotNull($pencairanSeptember);
        $this->assertEquals(25838, $pencairanSeptember->id_tgl_frekuensi);
        $this->assertEquals(500000.0, (float) $pencairanSeptember->total_pencairan);

        // 5. Verifikasi Pengajuan Periode 3 (Oktober 2026)
        $diambil105 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(105);
        $this->assertNotEquals(46, $diambil105->id_pengajuan_pencairan_anggaran);

        $pencairanOktober = PengajuanPencairanAnggaran::withoutGlobalScopes()->find($diambil105->id_pengajuan_pencairan_anggaran);
        $this->assertNotNull($pencairanOktober);
        $this->assertEquals(25839, $pencairanOktober->id_tgl_frekuensi);
        $this->assertEquals(500000.0, (float) $pencairanOktober->total_pencairan);

        // 6. Uji Idempotensi: jika command dijalankan ulang, tidak terjadi duplikasi
        $reExitCode = Artisan::call('budget:split-sains-pencairan');
        $this->assertEquals(0, $reExitCode);
        $this->assertCount(10, PengajuanPencairanAnggaran::withoutGlobalScopes()->where('id_tanggal_pelaksanaan_kegiatan', 518)->get());
    }
}
