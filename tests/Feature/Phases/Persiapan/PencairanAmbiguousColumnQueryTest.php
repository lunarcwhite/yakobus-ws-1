<?php

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Pages\Anggaran\ApprovedPengajuan;
use App\Filament\Pages\Anggaran\PengambilanDana;
use App\Filament\Pages\Anggaran\TransferPengajuan;
use App\Models\Organization;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->decimal('anggaran_awal', 15, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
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
            $table->integer('status_approval')->default(StatusApproval::DIAPPROVE_PLH->value);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_event')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_group_cek')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->integer('status_approval')->default(0);
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_anggaran_diambil')) {
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->string('sumber_pengembalian')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->timestamps();
        });
    }

    TahunPelajaran::create(['id' => 1, 'tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    $org = Organization::withoutEvents(fn() => Organization::create(['id' => 1, 'nama_organization' => 'Unit Test']));
    $proker = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
        'id' => 1,
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
        'nama_program_kerja' => 'Proker Test',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]));
    $tpk = TanggalPelaksanaanKegiatan::create([
        'id' => 1,
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kegiatan Test',
    ]);
    $tglFrekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id' => 1,
        'id_tanggal_pelaksanaan_kegiatan' => $tpk->id,
        'nama_sub_kegiatan' => 'Sub Test',
    ]);

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    PengajuanPencairanAnggaran::withoutEvents(function () use ($tpk, $tglFrekuensi) {
        PengajuanPencairanAnggaran::create([
            'id' => 1,
            'id_tanggal_pelaksanaan_kegiatan' => $tpk->id,
            'id_tgl_frekuensi' => $tglFrekuensi->id,
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'total_pencairan' => 1000000,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'tanggal_dibutuhkan' => '2026-09-10',
        ]);

        PengajuanPencairanAnggaran::create([
            'id' => 2,
            'id_tanggal_pelaksanaan_kegiatan' => $tpk->id,
            'id_tgl_frekuensi' => $tglFrekuensi->id,
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 500000,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'tanggal_dibutuhkan' => '2026-09-11',
        ]);
    });
});

test('TransferPengajuan query executes without ambiguous status_approval error when joined with program_kerja', function () {
    // Replicate the exact query with joined relationships as executed by Filament sorting
    $query = PengajuanPencairanAnggaran::query()
        ->leftJoin('tanggal_pelaksanaan_kegiatan', 'pengajuan_pencairan_anggarans.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
        ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
        ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
        ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->whereIn('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', ['Transfer PIC', 'Transfer Langsung']);

    $count = $query->count();
    expect($count)->toBe(1);

    $badge = TransferPengajuan::getNavigationBadge();
    expect($badge)->toBe('1');
});

test('PengambilanDana query executes without ambiguous status_approval error when joined with program_kerja', function () {
    $diambilSql = '(SELECT COALESCE(SUM(jumlah_anggaran_yang_diambil), 0) FROM pengajuan_anggaran_diambil WHERE pengajuan_anggaran_diambil.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id)';
    $returnedSql = "(SELECT COALESCE(SUM(jumlah_yang_dikembalikan), 0) FROM cash_ins WHERE cash_ins.sumber_pengembalian = 'pencairan' AND cash_ins.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id)";
    $sisaSql = "pengajuan_pencairan_anggarans.total_pencairan - ({$diambilSql} + {$returnedSql})";

    $query = PengajuanPencairanAnggaran::query()
        ->leftJoin('tanggal_pelaksanaan_kegiatan', 'pengajuan_pencairan_anggarans.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
        ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
        ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
        ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
        ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->whereRaw("{$sisaSql} > 0");

    $count = $query->count();
    expect($count)->toBe(1);
});

test('ApprovedPengajuan query executes without ambiguous status_approval error when joined with program_kerja', function () {
    $query = PengajuanPencairanAnggaran::query()
        ->leftJoin('tanggal_pelaksanaan_kegiatan', 'pengajuan_pencairan_anggarans.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
        ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
        ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
        ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);

    $count = $query->count();
    expect($count)->toBe(2);

    $badge = ApprovedPengajuan::getNavigationBadge();
    expect($badge)->toBe('2');
});

test('PengajuanPencairanAnggaransTable and tab queries execute without ambiguous status_approval error when joined with program_kerja', function () {
    // Base table query
    $tableQuery = PengajuanPencairanAnggaran::query()
        ->leftJoin('tanggal_pelaksanaan_kegiatan', 'pengajuan_pencairan_anggarans.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
        ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
        ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
        ->where('pengajuan_pencairan_anggarans.status_approval', '!=', StatusApprovalPencairanAnggaran::PENDING);

    expect($tableQuery->count())->toBe(2);

    // Tab Approved query
    $tabApprovedQuery = (clone $tableQuery)
        ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);

    expect($tabApprovedQuery->count())->toBe(2);

    // Tab Cash query
    $tabCashQuery = (clone $tableQuery)
        ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
        ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->orderBy('pengajuan_pencairan_anggarans.total_pencairan', 'asc');

    expect($tabCashQuery->count())->toBe(1);
});
