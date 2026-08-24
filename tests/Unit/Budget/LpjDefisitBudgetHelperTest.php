<?php

use App\Enums\JenisPengembalian;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\ApprovalLpj;
use App\Models\BuktiPengeluaran;
use App\Models\Defisit;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Kwitansi\KwitansiGenerator;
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

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->double('nominal_pencairan')->default(0);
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
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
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

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->default(0);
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

    if (!Schema::hasTable('bukti_pengeluarans')) {
        Schema::create('bukti_pengeluarans', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_defisit')->nullable();
            $table->tinyInteger('jenis_pembayaran')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
            $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
            $table->string('sumber_defisit')->default('lpj');
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('transfer_defisits')) {
        Schema::create('transfer_defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_defisit')->unique();
            $table->string('nama_bank')->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('rekening_tujuan')->nullable();
            $table->date('tanggal_transfer')->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->timestamps();
        });
    }
});

it('calculates defisit LPJ correctly when total realisasi exceeds total budget', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Event Lomba',
    ]);
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Lomba Sains',
    ]);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Babak Final',
    ]);

    // Pencairan dana approved transfer Rp 1.000.000
    PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    // Realisasi LPJ Rp 1.500.000 (defisit 500.000)
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'harga_satuan' => 1500000,
        'total' => 1500000,
    ]);

    $defisit = LpjBudgetHelper::calculateDefisitLPJ($frekuensi);
    expect($defisit)->toBe(500000.0);
});

it('returns zero defisit when total realisasi is less than or equal to total budget', function () {
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'nama_sub_kegiatan' => 'Kegiatan 1',
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'harga_satuan' => 800000,
        'total' => 800000,
    ]);

    $defisit = LpjBudgetHelper::calculateDefisitLPJ($frekuensi);
    expect($defisit)->toBe(0.0);
});

it('calculates defisit LPJ considering already recorded defisits', function () {
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'nama_sub_kegiatan' => 'Kegiatan 2',
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'harga_satuan' => 1500000,
        'total' => 1500000,
    ]);

    // Already recorded Defisit of Rp 200.000
    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 200000,
        'sumber_defisit' => 'lpj',
    ]);

    $defisit = LpjBudgetHelper::calculateDefisitLPJ($frekuensi);
    expect($defisit)->toBe(300000.0);
});

it('processes defisit on approval by creating Defisit record', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Event Musik',
    ]);
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Konser Musik',
    ]);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Pentas',
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'harga_satuan' => 1400000,
        'total' => 1400000,
    ]);


    $formData = [
        'input_defisit_ke_menu_defisit' => true,
        'jenis_pembayaran_defisit' => JenisPengembalian::CASH->value,
    ];

    LpjBudgetHelper::processDefisitOnApprove($frekuensi, $formData);

    $defisitRecord = Defisit::where('id_tanggal_frekuensi_pelaksanaan_project', $frekuensi->id)->first();
    expect($defisitRecord)->not->toBeNull();
    expect((float) $defisitRecord->jumlah_defisit)->toBe(400000.0);
    expect($defisitRecord->jenis_pembayaran)->toBe(JenisPengembalian::CASH);
    expect($defisitRecord->sumber_defisit)->toBe('lpj');
});

it('does not create defisit record on approval when input toggle is false or defisit is zero', function () {
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'nama_sub_kegiatan' => 'Pentas 2',
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'harga_satuan' => 1400000,
        'total' => 1400000,
    ]);


    $formData = [
        'input_defisit_ke_menu_defisit' => false,
    ];

    LpjBudgetHelper::processDefisitOnApprove($frekuensi, $formData);

    expect(Defisit::where('id_tanggal_frekuensi_pelaksanaan_project', $frekuensi->id)->count())->toBe(0);
});

it('rolls back defisit on rejection', function () {
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'nama_sub_kegiatan' => 'Pentas 3',
    ]);

    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 300000,
        'sumber_defisit' => 'lpj',
    ]);

    expect(Defisit::where('id_tanggal_frekuensi_pelaksanaan_project', $frekuensi->id)->count())->toBe(1);

    LpjBudgetHelper::rollbackDefisitOnReject($frekuensi);

    expect(Defisit::where('id_tanggal_frekuensi_pelaksanaan_project', $frekuensi->id)->count())->toBe(0);
});

it('auto-creates BuktiPengeluaran when Defisit is Cash and > 500.000', function () {
    $defisit = Defisit::create([
        'jumlah_defisit' => 750000,
        'jenis_pembayaran' => JenisPengembalian::CASH->value,
        'tanggal_pembayaran' => '2026-08-20',
        'sumber_defisit' => 'lpj',
    ]);

    expect($defisit->id_bukti_pengeluaran)->not->toBeNull();
    $bukti = BuktiPengeluaran::find($defisit->id_bukti_pengeluaran);
    expect($bukti)->not->toBeNull();
    expect($bukti->no_bukti)->toMatch('/^BKK\/\d{8}\/\d{3}$/');
});

it('generates sequential kwitansi for Defisit via KwitansiGenerator', function () {
    $org = Organization::create(['nama_organization' => 'SD']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Proker SD',
    ]);
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kegiatan SD',
    ]);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Sub SD',
    ]);

    $defisit = Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 200000,
        'jenis_pembayaran' => JenisPengembalian::CASH->value,
        'tanggal_pembayaran' => '2026-08-20',
        'sumber_defisit' => 'lpj',
    ]);

    expect($defisit->no_lpj)->toBe('001/DEF-SD/2627/VIII/2026');
});
