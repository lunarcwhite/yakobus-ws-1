<?php

namespace Tests\Unit\Scorecard;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalLpj;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\RincianHonor;
use App\Models\SumberDana;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Models\User;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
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
    Cache::flush();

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

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->double('anggaran_event_peserta_didik')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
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
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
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
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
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
            $table->string('outcome')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcomes')) {
        Schema::create('indikator_outcomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('indikator_outcome')->nullable();
            $table->string('aktual')->nullable();
            $table->string('attachment')->nullable();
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
            $table->integer('is_active')->default(1);
            $table->integer('frekuensi')->default(0);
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

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bi_weekly_dates')) {
        Schema::create('bi_weekly_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->string('hari')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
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
            $table->string('input_phase')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->double('q2_frekuensi')->default(1);
            $table->double('q3_volume')->default(1);
            $table->double('harga_satuan')->default(0);
            $table->double('total_budget_line')->default(0);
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
            $table->string('input_phase')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->double('q2_frekuensi')->default(1);
            $table->double('q3_volume')->default(1);
            $table->double('harga_satuan')->default(0);
            $table->double('total_budget_line')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(0);
            $table->double('total_amount')->default(0);
            $table->double('total_pencairan')->default(0);
            $table->double('nominal')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggaran')) {
        Schema::create('pengajuan_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(0);
            $table->double('total_amount')->default(0);
            $table->double('total_pencairan')->default(0);
            $table->double('nominal')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->double('jumlah_pengajuan')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('transfer_pencairan_anggaran')) {
        Schema::create('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran');
        });
    }
    if (! Schema::hasTable('pengajuan_anggaran_transfer')) {
        Schema::create('pengajuan_anggaran_transfer', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_transfer_pencairan_anggaran');
            $table->date('tanggal_pembayaran')->nullable();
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

    if (!Schema::hasTable('penggunaan_anggarans')) {
        Schema::create('penggunaan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->double('jumlah')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable();
            $table->string('keterangan')->nullable();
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

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('source')->nullable();
            $table->string('unit')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('honorable_type')->nullable();
            $table->string('nama_employee')->nullable();
            $table->double('fee', 15, 2)->default(0);
            $table->boolean('transport')->default(0);
            $table->double('total_amount')->default(0);
            $table->string('kegiatan')->nullable();
            $table->text('catatan')->nullable();
            $table->integer('bulan')->nullable();
            $table->integer('tahun')->nullable();
            $table->integer('status_approval')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor_non_ekskurs')) {
        Schema::create('honor_non_ekskurs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_pengajuan_honor')->nullable();
            $table->double('jumlah_honor')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_honor_non_ekskur')->nullable();
            $table->double('jumlah_honor')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor')) {
        Schema::create('honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('pelatih_id')->nullable();
            $table->unsignedBigInteger('id_pengajuan_honor')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->integer('bulan')->nullable();
            $table->double('fee')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('honor_ekskurs')) {
        Schema::create('honor_ekskurs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('pelatih_id')->nullable();
            $table->unsignedBigInteger('id_pengajuan_honor')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->integer('bulan')->nullable();
            $table->double('fee')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('fee_transports')) {
        Schema::create('fee_transports', function (Blueprint $table) {
            $table->id();
            $table->double('jumlah')->default(60000);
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

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_yang_dikembalikan')->default(0);
            $table->integer('jenis_pengembalian')->nullable()->default(1);
            $table->date('tanggal_pengembalian')->nullable();
            $table->unsignedBigInteger('id_bukti_penerimaan')->nullable();
            $table->string('sumber_pengembalian')->nullable();
            $table->string('no_lpj')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_defisit')->default(0);
            $table->integer('jenis_pembayaran')->nullable()->default(1);
            $table->date('tanggal_pembayaran')->nullable();
            $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
            $table->string('sumber_defisit')->nullable();
            $table->string('no_lpj')->nullable();
            $table->string('keterangan')->nullable();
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

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('organization_id')->nullable();
            $table->timestamps();
        });
    }

    // Seed dummy data
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit Test SMP']);
    $user = User::create(['name' => 'Admin User', 'email' => 'admin@test.com']);
    
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user->assignRole($role);
    $this->actingAs($user);

    $cat = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Konsumsi']);
    $item = ItemAnggaran::create(['kategori_item_anggaran_id' => $cat->id, 'nama_item_anggaran' => 'Snack Rapat']);

    $sumberSpp = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'LDKS 2026',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kegiatan LDKS Hari 1',
        'tanggal_mulai_kegiatan' => '2026-09-10',
        'tanggal_selesai_kegiatan' => '2026-09-11',
        'frekuensi' => 0,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-09-10',
        'tanggal_selesai' => '2026-09-11',
    ]);

    // Active planning line
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $sumberSpp->id,
        'q1_kuantitas' => 10,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 50000,
        'total_budget_line' => 500000,
    ]);

    // Backup design line
    UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tgl_event' => $event->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $sumberSpp->id,
        'q1_kuantitas' => 12,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 50000,
        'total_budget_line' => 600000,
    ]);

    // Disbursement
    PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'total_amount' => 450000,
        'total_pencairan' => 450000,
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    // LPJ Realization
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_item_anggaran' => $item->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 400000,
        'total' => 400000,
    ]);

    ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    // CashIn
    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq->id,
        'jumlah_yang_dikembalikan' => 50000,
        'jenis_pengembalian' => JenisPengembalian::CASH,
        'keterangan' => 'Sisa belanja snack',
    ]);

    // Defisit
    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq->id,
        'jumlah_defisit' => 10000,
        'jenis_pembayaran' => JenisPengembalian::TRANSFER,
        'keterangan' => 'Tambahan parkir',
    ]);
});

it('returns correct structure and data for design key', function () {
    $data = BudgetScorecardDetailHelper::getDetailData('design', [
        'budget_filter' => 'exclude_all',
    ]);

    expect($data)->toBeArray()
        ->and($data['key'])->toBe('design')
        ->and($data['title'])->toContain('Pengajuan Awal (Design)')
        ->and($data['summary'])->toBeArray()->not->toBeEmpty()
        ->and($data['categories'])->toBeArray()
        ->and($data['units'])->toBeArray()->not->toBeEmpty()
        ->and($data['units'][0])->toHaveKeys(['unit', 'desain', 'perencanaan', 'selisih', 'pct'])
        ->and($data['items'])->toBeArray()
        ->and($data['cta_url'])->not->toBeNull();
});

it('returns correct structure for planning key', function () {
    $data = BudgetScorecardDetailHelper::getDetailData('planning', [
        'budget_filter' => 'exclude_all',
    ]);

    expect($data)->toBeArray()
        ->and($data['key'])->toBe('planning')
        ->and($data['title'])->toContain('Rencana Budget (Planning)')
        ->and($data['summary'])->toBeArray()
        ->and($data['categories'])->toBeArray()
        ->and($data['units'])->toBeArray()->not->toBeEmpty()
        ->and($data['units'][0])->toHaveKeys(['unit', 'perencanaan', 'persiapan', 'sisa', 'serap_pct', 'porsi_pct'])
        ->and($data['cta_url'])->not->toBeNull();
});

it('returns correct structure for preparation key', function () {
    $data = BudgetScorecardDetailHelper::getDetailData('preparation', [
        'budget_filter' => 'exclude_all',
    ]);

    expect($data)->toBeArray()
        ->and($data['key'])->toBe('preparation')
        ->and($data['title'])->toContain('Cash Diambil & Pengajuan Non-Cash/Honor (Preparation)')
        ->and($data['summary'])->toBeArray()
        ->and($data['units'])->toBeArray()->not->toBeEmpty()
        ->and($data['units'][0])->toHaveKeys(['unit', 'perencanaan', 'persiapan', 'sisa', 'serap_pct', 'porsi_pct'])
        ->and($data['items'])->toBeArray()->not->toBeEmpty()
        ->and($data['items'][0]['nominal'])->toBe('Rp 450.000');
});

it('returns correct structure for reporting key', function () {
    $data = BudgetScorecardDetailHelper::getDetailData('reporting', [
        'budget_filter' => 'exclude_all',
    ]);

    expect($data)->toBeArray()
        ->and($data['key'])->toBe('reporting')
        ->and($data['title'])->toContain('Realisasi Budget (Reporting)')
        ->and($data['summary'])->toBeArray()
        ->and($data['units'])->toBeArray()->not->toBeEmpty()
        ->and($data['units'][0])->toHaveKeys(['unit', 'persiapan', 'pelaporan', 'selisih', 'pct', 'porsi_pct'])
        ->and($data['items'])->toBeArray()->not->toBeEmpty()
        ->and($data['items'][0]['nominal'])->toBe('Rp 400.000');
});

it('returns correct structure for cash_in key', function () {
    $data = BudgetScorecardDetailHelper::getDetailData('cash_in', [
        'budget_filter' => 'exclude_all',
    ]);

    expect($data)->toBeArray()
        ->and($data['key'])->toBe('cash_in')
        ->and($data['title'])->toContain('Cash In')
        ->and($data['units'])->toBeArray()->not->toBeEmpty()
        ->and($data['units'][0])->toHaveKeys(['unit', 'nominal', 'cash', 'transfer', 'transaksi_count', 'pct'])
        ->and($data['items'])->toBeArray()->not->toBeEmpty()
        ->and($data['cta_url'])->not->toBeNull();
});

it('returns correct structure for defisit key', function () {
    $data = BudgetScorecardDetailHelper::getDetailData('defisit', [
        'budget_filter' => 'exclude_all',
    ]);

    expect($data)->toBeArray()
        ->and($data['key'])->toBe('defisit')
        ->and($data['title'])->toContain('Penggantian Defisit (LPJ)')
        ->and($data['units'])->toBeArray()->not->toBeEmpty()
        ->and($data['units'][0])->toHaveKeys(['unit', 'nominal', 'cash', 'transfer', 'transaksi_count', 'pct'])
        ->and($data['items'])->toBeArray()->not->toBeEmpty()
        ->and($data['cta_url'])->not->toBeNull();
});

it('labels null jenis as Belum Diatur in cash_in and defisit details', function () {
    $freqId = CashIn::query()->first()->id_tanggal_frekuensi_pelaksanaan_project;

    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freqId,
        'jumlah_yang_dikembalikan' => 25000,
        'jenis_pengembalian' => null,
        'keterangan' => 'Belum diatur',
    ]);
    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freqId,
        'jumlah_defisit' => 15000,
        'jenis_pembayaran' => null,
        'keterangan' => 'Belum diatur',
    ]);

    $cashIn = BudgetScorecardDetailHelper::getDetailData('cash_in', ['budget_filter' => 'exclude_all']);
    $pendingCashIn = collect($cashIn['items'])->firstWhere('keterangan', 'Belum diatur');

    expect($pendingCashIn)->not->toBeNull()
        ->and($pendingCashIn['metode'])->toBe('Belum Diatur')
        ->and($pendingCashIn['metode_color'])->toBe('gray')
        ->and($pendingCashIn['nominal_val'])->toBe(25000.0);

    $defisit = BudgetScorecardDetailHelper::getDetailData('defisit', ['budget_filter' => 'exclude_all']);
    $pendingDefisit = collect($defisit['items'])->firstWhere('keterangan', 'Belum diatur');

    expect($pendingDefisit)->not->toBeNull()
        ->and($pendingDefisit['metode'])->toBe('Belum Diatur')
        ->and($pendingDefisit['metode_color'])->toBe('gray')
        ->and($pendingDefisit['nominal_val'])->toBe(15000.0);
});

it('returns correct structure for sisa key with mathematical formula', function () {
    $data = BudgetScorecardDetailHelper::getDetailData('sisa', [
        'budget_filter' => 'exclude_all',
    ]);

    expect($data)->toBeArray()
        ->and($data['key'])->toBe('sisa')
        ->and($data['title'])->toContain('Sisa Budget Tersedia')
        ->and($data['formula'])->toBeArray()
        ->and($data['formula'])->toHaveKeys(['keluar_bersih', 'persiapan', 'cash_in', 'defisit', 'planning', 'sisa'])
        ->and($data['categories'])->toBeArray()
        ->and($data['units'])->toBeArray()->not->toBeEmpty()
        ->and($data['units'][0])->toHaveKeys(['unit', 'perencanaan', 'persiapan', 'cash_in', 'defisit', 'keluar_bersih', 'sisa'])
        ->and($data['cta_url'])->not->toBeNull();
});

it('handles unknown key gracefully with fallback structure', function () {
    $data = BudgetScorecardDetailHelper::getDetailData('non_existent_key');

    expect($data)->toBeArray()
        ->and($data['key'])->toBe('unknown')
        ->and($data['title'])->toBe('Rincian Budget Scorecard')
        ->and($data['summary'])->toBeArray()->toBeEmpty();
});

it('supports all approved LPJ statuses for realisasi reporting calculation', function () {
    $org = Organization::first();
    $tp = TahunPelajaran::first();

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Proker LPJ Test',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event LPJ Test',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
        'frekuensi' => 0,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-10-02',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 1,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 250000,
        'total_budget_line' => 250000,
    ]);

    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_item_anggaran' => 1,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 250000,
        'total' => 250000,
    ]);

    // Test DIAJUKAN_KE_EXECUTIVE_DIRECTOR
    $lpj = ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->value,
    ]);

    $realisasi = \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudget($event, false, false, true);
    expect($realisasi)->toBe(250000.0);

    // Test DIAPPROVE_EXECUTIVE_DIRECTOR
    $lpj->update(['status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value]);
    $realisasi2 = \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudget($event, false, false, true);
    expect($realisasi2)->toBe(250000.0);
});

it('calculates realisasi budget accurately for items not present in initial planning and respects source filters', function () {
    $spp = SumberDana::firstOrCreate(['slug' => 'spp'], ['nama_sumber_dana' => 'SPP / Uang Kegiatan', 'slug' => 'spp']);
    $bos = SumberDana::firstOrCreate(['slug' => 'bos'], ['nama_sumber_dana' => 'Dana BOS/Lainnya', 'slug' => 'bos']);

    $org = Organization::first();
    $tp = TahunPelajaran::first();

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Event Unbudgeted Realisasi Test',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kegiatan SPP Unbudgeted Item',
        'tanggal_mulai_kegiatan' => '2026-08-17',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-08-17',
    ]);

    // Planned items: only item 1, funded by SPP
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 1,
        'id_sumber_dana' => $spp->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 20000000,
        'total_budget_line' => 20000000,
    ]);

    // Realisasi 1: Item 1 (planned)
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_item_anggaran' => 1,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 20000000,
        'total' => 20000000,
    ]);

    // Realisasi 2: Item 2 (unbudgeted, added manually in LPJ from cash advance, e.g. Air Mineral)
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_item_anggaran' => 2,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 114000,
        'total' => 114000,
    ]);

    // Approved LPJ
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    // 1. Show all sources: should include 20.000.000 + 114.000 = 20.114.000
    $totalShowAll = \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudget($event, false, false, true);
    expect($totalShowAll)->toBe(20114000.0);

    // 2. Exclude BOS (SPP only): event is SPP, so unbudgeted item is also SPP -> 20.114.000
    $totalSpp = \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudget($event, true, false, true);
    expect($totalSpp)->toBe(20114000.0);

    // 3. Only BOS: event has 0 BOS lines, so BOS realisasi is 0
    $totalBos = \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudget($event, false, true, true);
    expect($totalBos)->toBe(0.0);

    // 4. SQL Subquery test
    $evQuery = TanggalPelaksanaanKegiatan::where('id', $event->id)
        ->addSelect([
            'real_all' => \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudgetSubquery(false, false, true),
            'real_spp' => \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudgetSubquery(true, false, true),
            'real_bos' => \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudgetSubquery(false, true, true),
        ])
        ->first();

    expect((float) $evQuery->real_all)->toBe(20114000.0)
        ->and((float) $evQuery->real_spp)->toBe(20114000.0)
        ->and((float) $evQuery->real_bos)->toBe(0.0);
});

it('includes Bina Prestasi and Pendalaman Materi in BudgetStat budget phases and per unit aggregation', function () {
    $org = Organization::first();
    $tp = TahunPelajaran::first();

    // Create PengajuanHonor for Bina Prestasi Akademik
    PengajuanHonor::create([
        'source' => 'Bina Prestasi Akademik',
        'id_organization' => $org->id,
        'fee' => 150000,
        'total_amount' => 150000,
        'bulan' => 8,
        'tahun' => (int) $tp->getStartYear(),
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    // Create PengajuanHonor for Pendalaman Materi
    PengajuanHonor::create([
        'source' => 'Pendalaman Materi',
        'id_organization' => $org->id,
        'fee' => 200000,
        'total_amount' => 200000,
        'bulan' => 9,
        'tahun' => (int) $tp->getStartYear(),
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $phases = \App\Utils\Budget\BudgetStat::getBudgetPhases([
        'tahun_pelajaran' => $tp->id,
        'approved_reporting' => true,
    ]);

    $honorPhases = $phases->where('category', 'Honorarium Kegiatan');
    expect($honorPhases)->not->toBeEmpty()
        ->and($honorPhases->sum('persiapan'))->toBeGreaterThanOrEqual(350000)
        ->and($honorPhases->sum('pelaporan'))->toBeGreaterThanOrEqual(350000);

    $perUnit = \App\Utils\Budget\BudgetStat::getNonEventHonorBudgetPhasesPerUnit([
        'tahun_pelajaran' => $tp->id,
        'approved_reporting' => true,
    ]);

    expect($perUnit)->toHaveKey($org->nama_organization)
        ->and($perUnit[$org->nama_organization])->toBeGreaterThanOrEqual(350000);
});

test('it handles string organization_id and all filter in getDetailData and getUnitsBreakdown without error', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => 1]);
    $org = Organization::create(['nama_organization' => 'Unit String Test']);

    // 1. Pass numeric string orgId as commonly sent by Filament Select component
    $detailNumericString = BudgetScorecardDetailHelper::getDetailData('design', [
        'organization_id' => (string) $org->id,
        'tahun_pelajaran' => (string) $tp->id,
    ]);
    expect($detailNumericString)->toHaveKey('units')
        ->and($detailNumericString['key'])->toBe('design');

    // 2. Pass 'all' string orgId
    $detailAllString = BudgetScorecardDetailHelper::getDetailData('planning', [
        'organization_id' => 'all',
        'tahun_pelajaran' => 'all',
    ]);
    expect($detailAllString)->toHaveKey('units')
        ->and($detailAllString['key'])->toBe('planning');

    // 3. Pass empty string orgId
    $detailEmptyString = BudgetScorecardDetailHelper::getDetailData('preparation', [
        'organization_id' => '',
        'tahun_pelajaran' => '',
    ]);
    expect($detailEmptyString)->toHaveKey('units')
        ->and($detailEmptyString['key'])->toBe('preparation');

    // 4. Direct call to getUnitsBreakdown with string parameters
    $breakdown = BudgetScorecardDetailHelper::getUnitsBreakdown(
        ['exclude_bos' => true, 'exclude_investasi' => true],
        false,
        true,
        true,
        (string) $org->id,
        null,
        (string) $tp->id,
        true
    );
    expect($breakdown)->toBeInstanceOf(\Illuminate\Support\Collection::class);

    $breakdownAll = BudgetScorecardDetailHelper::getUnitsBreakdown(
        ['exclude_bos' => true, 'exclude_investasi' => true],
        false,
        true,
        true,
        'all',
        null,
        'all',
        true
    );
    expect($breakdownAll)->toBeInstanceOf(\Illuminate\Support\Collection::class);
});

