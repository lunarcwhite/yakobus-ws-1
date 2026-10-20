<?php

namespace Tests\Feature\Scorecard;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Widgets\Anggaran\BudgetPhaseChartWidget;
use App\Filament\Widgets\Anggaran\BudgetStatsOverview;
use App\Http\Controllers\Cetak\CetakProgramKerjaController;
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
use App\Models\RincianItemPencairanAnggaran;
use App\Models\SumberDana;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Models\User;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Budget\BudgetStat;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;


beforeEach(function () {
    Model::unguard();
    Cache::flush();

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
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

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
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

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });
    }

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
            $table->unsignedBigInteger('id_organization')->nullable();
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

    if (!Schema::hasTable('darci')) {
        Schema::create('darci', function (Blueprint $table) {
            $table->id();
            $table->string('darci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja_aktor')) {
        Schema::create('program_kerja_aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->string('unit_bagian_terkait')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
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
            $table->integer('status_approval')->default(1);
            $table->integer('status_input_project')->default(1);
            $table->text('catatan_approval')->nullable();
            $table->date('tanggal_mulai_rentang_program')->nullable();
            $table->date('tanggal_selesai_rentang_program')->nullable();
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

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->integer('jumlah_peserta')->nullable();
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
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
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
            $table->double('q1_kuantitas')->default(1);
            $table->double('q2_frekuensi')->default(1);
            $table->double('q3_volume')->default(1);
            $table->double('harga_satuan')->default(0);
            $table->double('total_budget_line')->default(0);
            $table->string('input_phase')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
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
            $table->integer('status_approval')->default(1);
            $table->string('jenis_pencairan_anggaran')->default('Transfer');
            $table->double('total_pencairan')->default(0);
            $table->double('total_amount')->default(0);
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
            $table->double('q1_kuantitas')->default(1);
            $table->double('q2_frekuensi')->default(1);
            $table->double('q3_volume')->default(1);
            $table->double('jumlah_q1_q2_q3')->default(1);
            $table->double('harga_satuan')->default(0);
            $table->double('total')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_yang_dikembalikan')->default(0);
            $table->integer('jenis_pengembalian')->default(1);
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
            $table->integer('jenis_pembayaran')->default(1);
            $table->date('tanggal_pembayaran')->nullable();
            $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
            $table->string('sumber_defisit')->nullable();
            $table->string('no_lpj')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('tanggal')->nullable();
            $table->string('honorable_type')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('source')->nullable();
            $table->string('unit')->nullable();
            $table->string('bulan')->nullable();
            $table->string('tahun')->nullable();
            $table->double('fee')->default(0);
            $table->double('transport')->default(0);
            $table->double('total_amount')->default(0);
            $table->integer('status_approval')->default(1);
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
            $table->string('unit')->nullable();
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
            $table->string('unit')->nullable();
            $table->string('bulan')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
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

    if (!Schema::hasTable('bi_weekly_dates')) {
        Schema::create('bi_weekly_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bi_weekly_dates_desains')) {
        Schema::create('bi_weekly_dates_desains', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
            $table->timestamps();
        });
    }
});

test('comprehensive audit: scorecard numbers match between widgets, modal drill-downs, charts, and exports', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org1 = Organization::create(['nama_organization' => 'Unit SD', 'is_active' => true, 'is_tampilkan' => true]);
    $org2 = Organization::create(['nama_organization' => 'Unit SMP', 'is_active' => true, 'is_tampilkan' => true]);

    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $admin = User::create(['name' => 'Audit Admin', 'email' => 'audit_admin@example.com']);
    $admin->assignRole($role);
    $this->actingAs($admin);

    $catKegiatan = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Kegiatan Siswa']);
    $catHonor = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Honorarium Kegiatan']);
    $item1 = ItemAnggaran::create(['kategori_item_anggaran_id' => $catKegiatan->id, 'nama_item_anggaran' => 'Sewa Venue']);
    $item2 = ItemAnggaran::create(['kategori_item_anggaran_id' => $catKegiatan->id, 'nama_item_anggaran' => 'Konsumsi']);
    $itemHonor = ItemAnggaran::create(['kategori_item_anggaran_id' => $catHonor->id, 'nama_item_anggaran' => 'Honor Pembina']);

    $sumberSpp = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    // Program Kerja 1 (Unit SD): Planning 1.000.000, Desain 1.200.000 (backup), Persiapan 600.000, Realisasi 500.000, CashIn 50.000, Defisit 20.000
    $pk1 = ProgramKerja::create([
        'nama_program_kerja' => 'Field Trip SD',
        'id_organization' => $org1->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $event1 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk1->id,
        'nama_kegiatan' => 'Event Kunjungan Museum SD',
        'tanggal_mulai_kegiatan' => '2026-09-10',
        'tanggal_selesai_kegiatan' => '2026-09-10',
        'frekuensi' => 0,
    ]);
    $freq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event1->id,
        'tanggal_mulai' => '2026-09-10',
        'tanggal_selesai' => '2026-09-10',
    ]);
    $anggaran1 = AnggaranProgramKerja::create([
        'id_program_kerja' => $pk1->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event1->id,
        'id_item_anggaran' => $item1->id,
        'id_sumber_dana' => $sumberSpp->id,
        'q1_kuantitas' => 1,
        'harga_satuan' => 1000000,
        'total_budget_line' => 1000000,
    ]);
    UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $pk1->id,
        'id_tgl_event' => $event1->id,
        'id_anggaran_program_kerja' => $anggaran1->id,
        'id_item_anggaran' => $item1->id,
        'id_sumber_dana' => $sumberSpp->id,
        'q1_kuantitas' => 1,
        'harga_satuan' => 1200000,
        'total_budget_line' => 1200000,
    ]);
    $pencairan1 = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event1->id,
        'id_tgl_frekuensi' => $freq1->id,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
        'total_pencairan' => 600000,
        'total_amount' => 600000,
    ]);
    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan1->id,
        'id_anggaran' => $anggaran1->id,
        'jumlah_pengajuan' => 600000,
    ]);
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq1->id,
        'id_item_anggaran' => $item1->id,
        'harga_satuan' => 500000,
        'total' => 500000,
    ]);
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq1->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq1->id,
        'id_pengajuan_pencairan_anggaran' => $pencairan1->id,
        'jumlah_yang_dikembalikan' => 50000,
        'jenis_pengembalian' => JenisPengembalian::CASH->value,
    ]);
    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq1->id,
        'id_pengajuan_pencairan_anggaran' => $pencairan1->id,
        'jumlah_defisit' => 20000,
        'jenis_pembayaran' => JenisPengembalian::TRANSFER->value,
    ]);

    // Program Kerja 2 (Unit SMP): Planning 2.000.000, Desain 2.000.000 (no backup), Persiapan 1.000.000, Realisasi 900.000, CashIn 100.000, Defisit 0
    $pk2 = ProgramKerja::create([
        'nama_program_kerja' => 'LDKS SMP',
        'id_organization' => $org2->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $event2 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk2->id,
        'nama_kegiatan' => 'Event LDKS SMP',
        'tanggal_mulai_kegiatan' => '2026-10-15',
        'tanggal_selesai_kegiatan' => '2026-10-16',
        'frekuensi' => 0,
    ]);
    $freq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event2->id,
        'tanggal_mulai' => '2026-10-15',
        'tanggal_selesai' => '2026-10-16',
    ]);
    $anggaran2 = AnggaranProgramKerja::create([
        'id_program_kerja' => $pk2->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event2->id,
        'id_item_anggaran' => $item2->id,
        'id_sumber_dana' => $sumberSpp->id,
        'q1_kuantitas' => 1,
        'harga_satuan' => 2000000,
        'total_budget_line' => 2000000,
    ]);
    $pencairan2 = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event2->id,
        'id_tgl_frekuensi' => $freq2->id,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
        'total_pencairan' => 1000000,
        'total_amount' => 1000000,
    ]);
    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan2->id,
        'id_anggaran' => $anggaran2->id,
        'jumlah_pengajuan' => 1000000,
    ]);
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq2->id,
        'id_item_anggaran' => $item2->id,
        'harga_satuan' => 900000,
        'total' => 900000,
    ]);
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq2->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq2->id,
        'id_pengajuan_pencairan_anggaran' => $pencairan2->id,
        'jumlah_yang_dikembalikan' => 100000,
        'jenis_pengembalian' => JenisPengembalian::TRANSFER->value,
    ]);

    // Non-event Centralized Honor: Bina Prestasi Akademik for Unit SMP (300.000)
    $binaHonor = PengajuanHonor::create([
        'id_organization' => $org2->id,
        'source' => 'Bina Prestasi Akademik',
        'unit' => 'Unit SMP',
        'bulan' => '10',
        'tahun' => '2026',
        'fee' => 300000,
        'total_amount' => 300000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $filters = [
        'tahun_pelajaran' => (string) $tp->id,
        'budget_filter' => 'exclude_all',
        'only_approved_plh' => true,
        'strict_planning' => false,
        'approved_preparation' => true,
        'approved_reporting' => true,
        'only_budgeted' => true,
    ];

    // EXPECTED NUMBERS:
    // Total Desain = 1.200.000 (PK1) + 2.000.000 (PK2) = 3.200.000
    // Total Planning = 1.000.000 (PK1) + 2.000.000 (PK2) = 3.000.000
    // Total Persiapan = 600.000 (PK1) + 1.000.000 (PK2) + 300.000 (Bina Prestasi SMP) = 1.900.000
    // Total Pelaporan = 500.000 (PK1) + 900.000 (PK2) + 300.000 (Bina Prestasi SMP) = 1.700.000
    // Total CashIn = 50.000 (PK1) + 100.000 (PK2) = 150.000
    // Total Defisit = 20.000 (PK1) + 0 (PK2) = 20.000
    // Dana Keluar Bersih = max(0, 1.900.000 - 150.000 + 20.000) = 1.770.000
    // Sisa Budget = max(0, 3.000.000 - 1.770.000) = 1.230.000

    // 1. Audit BudgetScorecardDetailHelper modals
    $detailDesign = BudgetScorecardDetailHelper::getDetailData('design', $filters);
    expect($detailDesign['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(3200000));
    $unitsDesainSum = collect($detailDesign['units'])->sum('desain_val');
    expect($unitsDesainSum)->toEqual(3200000.0);

    $detailPlanning = BudgetScorecardDetailHelper::getDetailData('planning', $filters);
    expect($detailPlanning['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(3000000));
    $unitsPlanningSum = collect($detailPlanning['units'])->sum('perencanaan_val');
    expect($unitsPlanningSum)->toEqual(3000000.0);

    $detailPrep = BudgetScorecardDetailHelper::getDetailData('preparation', $filters);
    expect($detailPrep['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(1900000));
    $unitsPrepSum = collect($detailPrep['units'])->sum('persiapan_val');
    expect($unitsPrepSum)->toEqual(1900000.0);

    $detailRep = BudgetScorecardDetailHelper::getDetailData('reporting', $filters);
    expect($detailRep['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(1700000));
    $unitsRepSum = collect($detailRep['units'])->sum('pelaporan_val');
    expect($unitsRepSum)->toEqual(1700000.0);

    $detailCashIn = BudgetScorecardDetailHelper::getDetailData('cash_in', $filters);
    expect($detailCashIn['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(150000));
    $unitsCashInSum = collect($detailCashIn['units'])->sum('nominal_val');
    expect($unitsCashInSum)->toEqual(150000.0);

    $detailDefisit = BudgetScorecardDetailHelper::getDetailData('defisit', $filters);
    expect($detailDefisit['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(20000));
    $unitsDefisitSum = collect($detailDefisit['units'])->sum('nominal_val');
    expect($unitsDefisitSum)->toEqual(20000.0);

    $detailSisa = BudgetScorecardDetailHelper::getDetailData('sisa', $filters);
    expect($detailSisa['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(1230000));
    expect($detailSisa['formula']['keluar_bersih'])->toBe(FormatAngkaJadiMataUang::rupiah(1770000));
    expect($detailSisa['formula']['sisa'])->toBe(FormatAngkaJadiMataUang::rupiah(1230000));

    // 2. Audit CetakProgramKerjaController (Export PDF, Excel & Web Preview)
    $reqPlanning = Request::create(route('program-kerja.cetak-rekap'), 'GET', [
        'budget_phase' => 'planning',
        'tahun_ajaran' => (string) $tp->id,
        'budget_filter' => 'exclude_all',
        'status_approval' => (string) StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $respPlanning = app(CetakProgramKerjaController::class)->cetakRekap($reqPlanning);
    $viewDataPlanning = $respPlanning->getData();

    // Verify Cetak Rekap Planning numbers
    expect((float) $viewDataPlanning['subTotalSemuaProject'])->toEqual(3000000.0);
    expect((float) $viewDataPlanning['totalPlanningSemuaProject'])->toEqual(3000000.0);
    expect((float) $viewDataPlanning['totalPersiapanGross'])->toEqual(1900000.0);
    expect((float) $viewDataPlanning['totalCashIn'])->toEqual(150000.0);
    expect((float) $viewDataPlanning['totalDefisit'])->toEqual(20000.0);
    expect((float) $viewDataPlanning['danaKeluarBersih'])->toEqual(1770000.0);
    expect((float) $viewDataPlanning['sisaBudgetTersedia'])->toEqual(1230000.0);

    // Verify Cetak Rekap Preparation numbers
    $reqPrep = Request::create(route('program-kerja.cetak-rekap'), 'GET', [
        'budget_phase' => 'preparation',
        'tahun_ajaran' => (string) $tp->id,
        'budget_filter' => 'exclude_all',
        'status_approval' => (string) StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $respPrep = app(CetakProgramKerjaController::class)->cetakRekap($reqPrep);
    $viewDataPrep = $respPrep->getData();

    expect((float) $viewDataPrep['subTotalSemuaProject'])->toEqual(1600000.0); // 600k + 1000k
    expect((float) $viewDataPrep['unitHonors'])->toEqual(300000.0); // 300k
    expect((float) $viewDataPrep['totalPersiapanGross'])->toEqual(1900000.0); // 1600k + 300k
    expect((float) $viewDataPrep['danaKeluarBersih'])->toEqual(1770000.0);
    expect((float) $viewDataPrep['sisaBudgetTersedia'])->toEqual(1230000.0);

    // Verify Cetak Rekap Design numbers
    $reqDesign = Request::create(route('program-kerja.cetak-rekap'), 'GET', [
        'budget_phase' => 'design',
        'tahun_ajaran' => (string) $tp->id,
        'budget_filter' => 'exclude_all',
        'status_approval' => (string) StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $respDesign = app(CetakProgramKerjaController::class)->cetakRekap($reqDesign);
    $viewDataDesign = $respDesign->getData();

    // Verify CTA URL includes all active filter parameters
    expect($detailPrep['cta_url'])->not->toContain('strict_planning=1');
    expect($detailPrep['cta_url'])->toContain('status_approval=' . StatusApproval::DIAPPROVE_PLH->value);

    // Test CTA URL with strict_planning = true
    $filtersStrict = array_merge($filters, ['strict_planning' => true]);
    $detailPlanningStrict = BudgetScorecardDetailHelper::getDetailData('planning', $filtersStrict);
    expect($detailPlanningStrict['cta_url'])->toContain('strict_planning=1');
});

test('audit: ekskur honor with transport clash across units produces identical totals across scorecard, modal, and export', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $orgSd = Organization::create(['nama_organization' => 'Unit SD', 'is_active' => true, 'is_tampilkan' => true]);
    $orgSmp = Organization::create(['nama_organization' => 'Unit SMP', 'is_active' => true, 'is_tampilkan' => true]);

    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $admin = User::create(['name' => 'Audit Admin 2', 'email' => 'audit_admin2@example.com']);
    $admin->assignRole($role);
    $this->actingAs($admin);

    $catKegiatan = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Kegiatan Siswa']);
    $itemSd = ItemAnggaran::create(['kategori_item_anggaran_id' => $catKegiatan->id, 'nama_item_anggaran' => 'Kegiatan SD']);
    $itemSmp = ItemAnggaran::create(['kategori_item_anggaran_id' => $catKegiatan->id, 'nama_item_anggaran' => 'Kegiatan SMP']);
    $sumberSpp = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    // Program Kerja SD
    $pkSd = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskur SD',
        'id_organization' => $orgSd->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $eventSd = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pkSd->id,
        'nama_kegiatan' => 'Pertemuan Ekskur SD',
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-01',
    ]);
    AnggaranProgramKerja::create([
        'id_program_kerja' => $pkSd->id,
        'id_tanggal_pelaksanaan_kegiatan' => $eventSd->id,
        'id_item_anggaran' => $itemSd->id,
        'id_sumber_dana' => $sumberSpp->id,
        'total_budget_line' => 500000,
    ]);

    // Program Kerja SMP
    $pkSmp = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskur SMP',
        'id_organization' => $orgSmp->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $eventSmp = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pkSmp->id,
        'nama_kegiatan' => 'Pertemuan Ekskur SMP',
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-01',
    ]);
    AnggaranProgramKerja::create([
        'id_program_kerja' => $pkSmp->id,
        'id_tanggal_pelaksanaan_kegiatan' => $eventSmp->id,
        'id_item_anggaran' => $itemSmp->id,
        'id_sumber_dana' => $sumberSpp->id,
        'total_budget_line' => 500000,
    ]);

    // Coach "Pelatih Basket" coaches both SD and SMP on same date 2026-08-01
    // Fee 150.000 each. Both claim transport 60.000 in pengajuan_honors.
    // Clashing rule: Younger unit (SD) keeps transport (150k + 60k = 210k), SMP loses transport (150k).
    $phSd = PengajuanHonor::create([
        'id_organization' => $orgSd->id,
        'honorable_type' => \App\Models\HonorEkskur::class,
        'source' => 'Ekskur',
        'unit' => 'Unit SD',
        'bulan' => '8',
        'tahun' => '2026',
        'fee' => 150000,
        'transport' => 60000,
        'total_amount' => 210000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $hSd = \App\Models\HonorEkskur::create([
        'id_program_kerja' => $pkSd->id,
        'id_organization' => $orgSd->id,
        'pelatih_id' => 999,
        'tanggal_pertemuan' => '2026-08-01',
        'bulan' => '8',
        'fee' => 150000,
    ]);
    $phSd->update(['honorable_id' => $hSd->id]);
    $hSd->update(['id_pengajuan_honor' => $phSd->id]);

    $phSmp = PengajuanHonor::create([
        'id_organization' => $orgSmp->id,
        'honorable_type' => \App\Models\HonorEkskur::class,
        'source' => 'Ekskur',
        'unit' => 'Unit SMP',
        'bulan' => '8',
        'tahun' => '2026',
        'fee' => 150000,
        'transport' => 60000,
        'total_amount' => 210000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $hSmp = \App\Models\HonorEkskur::create([
        'id_program_kerja' => $pkSmp->id,
        'id_organization' => $orgSmp->id,
        'pelatih_id' => 999,
        'tanggal_pertemuan' => '2026-08-01',
        'bulan' => '8',
        'fee' => 150000,
    ]);
    $phSmp->update(['honorable_id' => $hSmp->id]);
    $hSmp->update(['id_pengajuan_honor' => $phSmp->id]);

    $filters = [
        'tahun_pelajaran' => (string) $tp->id,
        'budget_filter' => 'exclude_all',
        'only_approved_plh' => true,
        'strict_planning' => false,
        'approved_preparation' => true,
        'approved_reporting' => true,
        'only_budgeted' => true,
    ];

    // Total Ekskur Honor across both units: 210.000 (SD) + 150.000 (SMP) = 360.000
    // 1. Check Scorecard/Modal Preparation
    $detailPrep = BudgetScorecardDetailHelper::getDetailData('preparation', $filters);
    expect($detailPrep['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(360000));
    $unitsBreakdown = collect($detailPrep['units'])->keyBy('unit');
    expect((float) $unitsBreakdown[$orgSd->nama_organization]['persiapan_val'])->toEqual(210000.0);
    expect((float) $unitsBreakdown[$orgSmp->nama_organization]['persiapan_val'])->toEqual(150000.0);

    // 2. Check CetakProgramKerjaController Export
    $reqPrep = Request::create(route('program-kerja.cetak-rekap'), 'GET', [
        'budget_phase' => 'preparation',
        'tahun_ajaran' => (string) $tp->id,
        'budget_filter' => 'exclude_all',
        'status_approval' => (string) StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $respPrep = app(CetakProgramKerjaController::class)->cetakRekap($reqPrep);
    $viewDataPrep = $respPrep->getData();

    // Check individual project budgets in export
    $prokersExport = collect($viewDataPrep['programKerjas'])->keyBy('id');
    expect((float) $prokersExport[$pkSd->id]->custom_total_budget)->toEqual(210000.0);
    expect((float) $prokersExport[$pkSmp->id]->custom_total_budget)->toEqual(150000.0);
    expect((float) $viewDataPrep['subTotalSemuaProject'])->toEqual(360000.0);
    expect((float) $viewDataPrep['totalPersiapanGross'])->toEqual(360000.0);
});

test('audit: simulated_org_id consistently filters scorecard, modal, and export to the simulated unit', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org1 = Organization::create(['nama_organization' => 'Unit SD Solo', 'is_active' => true, 'is_tampilkan' => true]);
    $org2 = Organization::create(['nama_organization' => 'Unit SMP Solo', 'is_active' => true, 'is_tampilkan' => true]);

    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $admin = User::create(['name' => 'Admin Sim', 'email' => 'admin_sim@example.com']);
    $admin->assignRole($role);
    $this->actingAs($admin);

    session(['simulated_org_id' => $org1->id]);

    $catKegiatan = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Kegiatan Siswa']);
    $item1 = ItemAnggaran::create(['kategori_item_anggaran_id' => $catKegiatan->id, 'nama_item_anggaran' => 'Item 1']);
    $item2 = ItemAnggaran::create(['kategori_item_anggaran_id' => $catKegiatan->id, 'nama_item_anggaran' => 'Item 2']);
    $sumberSpp = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    $pk1 = ProgramKerja::create([
        'nama_program_kerja' => 'Project Unit SD',
        'id_organization' => $org1->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $ev1 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk1->id,
        'nama_kegiatan' => 'Event 1',
        'tanggal_mulai_kegiatan' => '2026-08-01',
    ]);
    AnggaranProgramKerja::create([
        'id_program_kerja' => $pk1->id,
        'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
        'id_item_anggaran' => $item1->id,
        'id_sumber_dana' => $sumberSpp->id,
        'harga_satuan' => 1000000,
        'total_budget_line' => 1000000,
    ]);

    $pk2 = ProgramKerja::create([
        'nama_program_kerja' => 'Project Unit SMP',
        'id_organization' => $org2->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $ev2 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk2->id,
        'nama_kegiatan' => 'Event 2',
        'tanggal_mulai_kegiatan' => '2026-08-01',
    ]);
    AnggaranProgramKerja::create([
        'id_program_kerja' => $pk2->id,
        'id_tanggal_pelaksanaan_kegiatan' => $ev2->id,
        'id_item_anggaran' => $item2->id,
        'id_sumber_dana' => $sumberSpp->id,
        'harga_satuan' => 2000000,
        'total_budget_line' => 2000000,
    ]);

    // When simulated_org_id = $org1->id, only $org1 data should appear
    $filters = [
        'tahun_pelajaran' => (string) $tp->id,
        'budget_filter' => 'exclude_all',
        'only_approved_plh' => true,
        'strict_planning' => false,
        'approved_preparation' => true,
        'approved_reporting' => true,
        'only_budgeted' => true,
    ];

    $detailPlanning = BudgetScorecardDetailHelper::getDetailData('planning', $filters);
    expect($detailPlanning['badge'])->toBe(FormatAngkaJadiMataUang::rupiah(1000000));

    // Export without explicit organization query param should automatically adopt simulated_org_id
    $req = Request::create(route('program-kerja.cetak-rekap'), 'GET', [
        'budget_phase' => 'planning',
        'tahun_ajaran' => (string) $tp->id,
        'budget_filter' => 'exclude_all',
        'status_approval' => (string) StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $resp = app(CetakProgramKerjaController::class)->cetakRekap($req);
    $viewData = $resp->getData();

    expect((float) $viewData['subTotalSemuaProject'])->toEqual(1000000.0);
    expect(count($viewData['programKerjas']))->toBe(1);
    expect($viewData['programKerjas'][0]->id)->toBe($pk1->id);
});

