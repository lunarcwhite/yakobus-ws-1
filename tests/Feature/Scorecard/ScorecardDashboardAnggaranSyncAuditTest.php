<?php

namespace Tests\Feature\Scorecard;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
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
use App\Models\RincianItemPencairanAnggaran;
use App\Models\SumberDana;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Models\User;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

function budgetSyncFixture(string $roleName = 'SUPER_ADMIN'): array
{
    return Model::unguarded(function () use ($roleName) {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit Rekonsiliasi', 'is_active' => true, 'is_tampilkan' => true]);
        $otherOrg = Organization::create(['nama_organization' => 'Unit Pembanding', 'is_active' => true, 'is_tampilkan' => true]);
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user = User::create(['name' => 'Budget Auditor', 'email' => 'budget-auditor@example.com']);
        $user->organizations()->attach($otherOrg->id);
        $user->assignRole($role);
        $pk = ProgramKerja::create(['nama_program_kerja' => 'Project Rekonsiliasi', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'status_approval' => StatusApproval::DIAPPROVE_PLH->value]);
        $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Event Rekonsiliasi', 'tanggal_mulai_kegiatan' => '2026-09-10', 'tanggal_selesai_kegiatan' => '2026-09-10', 'frekuensi' => 0]);
        $freq = TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $event->id, 'tanggal_mulai' => '2026-09-10', 'tanggal_selesai' => '2026-09-10']);
        $category = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Kegiatan Siswa']);
        $lines = [];
        foreach (['spp' => 1000.12345, 'bos' => 2000.54321] as $slug => $amount) {
            $source = SumberDana::create(['sumber_dana' => strtoupper($slug), 'slug' => $slug]);
            $item = ItemAnggaran::create(['nama_item_anggaran' => 'Item '.$slug, 'kategori_item_anggaran_id' => $category->id]);
            $lines[$slug] = AnggaranProgramKerja::create(['id_program_kerja' => $pk->id, 'id_tanggal_pelaksanaan_kegiatan' => $event->id, 'id_item_anggaran' => $item->id, 'id_sumber_dana' => $source->id, 'harga_satuan' => $amount, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1]);
        }

        return compact('tp', 'org', 'otherOrg', 'user', 'pk', 'event', 'freq', 'lines');
    });
}

beforeEach(function () {
    Cache::flush();
    Schema::create('program_kerja_investasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->boolean('status_approved')->default(0);
    });

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });
    }

    if (! Schema::hasTable('activity_log')) {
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

    if (! Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('organization_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('organization')) {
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

    if (! Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('darci')) {
        Schema::create('darci', function (Blueprint $table) {
            $table->id();
            $table->string('darci')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja_aktor')) {
        Schema::create('program_kerja_aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('aktor')) {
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

    if (! Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja')) {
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

    if (! Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('outcome')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('indikator_outcomes')) {
        Schema::create('indikator_outcomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('indikator_outcome')->nullable();
            $table->string('aktual')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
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

    if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('sumber_dana');
            $table->string('nama')->nullable();
            $table->string('nama_sumber_dana')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('anggaran_program_kerja')) {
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

    if (! Schema::hasTable('update_anggaran_program_kerja')) {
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

    if (! Schema::hasTable('pengajuan_pencairan_anggarans')) {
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

    if (! Schema::hasTable('rincian_item_pencairan_anggarans')) {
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
    if (! Schema::hasTable('pengajuan_anggaran_diambil')) {
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_anggaran_yang_diambil')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('penggunaan_anggarans')) {
        Schema::create('penggunaan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->double('jumlah')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('realisasi_anggarans')) {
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

    if (! Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->default(1);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('cash_ins')) {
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

    if (! Schema::hasTable('defisits')) {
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

    if (! Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->float('jumlah_honor')->nullable();
            $table->string('bulan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_honors')) {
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

    if (! Schema::hasTable('honor_non_ekskurs')) {
        Schema::create('honor_non_ekskurs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_pengajuan_honor')->nullable();
            $table->double('jumlah_honor')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('honor')) {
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

    if (! Schema::hasTable('honor_ekskurs')) {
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

    if (! Schema::hasTable('fee_transports')) {
        Schema::create('fee_transports', function (Blueprint $table) {
            $table->id();
            $table->double('jumlah')->default(60000);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('bi_weekly_dates')) {
        Schema::create('bi_weekly_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('bi_weekly_dates_desains')) {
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

    $sumberSpp = SumberDana::create(['sumber_dana' => 'SPP', 'slug' => 'spp']);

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
    expect($detailPrep['cta_url'])->toContain('status_approval='.StatusApproval::DIAPPROVE_PLH->value);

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
    $sumberSpp = SumberDana::create(['sumber_dana' => 'SPP', 'slug' => 'spp']);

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
    $sumberSpp = SumberDana::create(['sumber_dana' => 'SPP', 'slug' => 'spp']);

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

test('strict planning requires approved proposals rather than snapshots across calculator modal chart and rekap', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all', 'strict_planning' => true];
    expect(BudgetPhaseCalculator::getPlanningBudget($f['event'], true, true))->toBe(0.0);
    $detail = BudgetScorecardDetailHelper::getDetailData('planning', $filters);
    expect($detail['badge'])->toBe('Rp 0')->and($detail['sources_total'])->toBe(0.0);
    $chart = new BudgetPhaseChartWidget;
    $chart->pageFilters = $filters;
    $options = (new \ReflectionMethod($chart, 'getOptions'))->invoke($chart);
    expect(collect($options['series'][1]['data'])->sum('y'))->toEqual(0.0);
    $view = app(CetakProgramKerjaController::class)->cetakRekap(Request::create($detail['cta_url']));
    expect((float) $view->getData()['subTotalSemuaProject'])->toBe(0.0);

    $line = $f['lines']['spp'];
    $line->update(['input_phase' => 'Planning']);
    expect(BudgetPhaseCalculator::getPlanningBudget($f['event'], true, true))->toBe(0.0);
    \Illuminate\Support\Facades\DB::table('approval_proposal')->insert([
        'id_program_kerja' => $f['pk']->id,
        'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $newPlanning = BudgetScorecardDetailHelper::getDetailData('planning', $filters);
    expect($newPlanning['sources_total'])->toEqualWithDelta(1000.12345, 0.000001)
        ->and(BudgetPhaseCalculator::getPlanningBudget($f['event'], true, true))->toEqualWithDelta(1000.12345, 0.000001);
    $newPlanningView = app(CetakProgramKerjaController::class)->cetakRekap(Request::create($newPlanning['cta_url']));
    expect((float) $newPlanningView->getData()['subTotalSemuaProject'])->toEqualWithDelta(1000.12345, 0.000001);
    $options = (new \ReflectionMethod($chart, 'getOptions'))->invoke($chart);
    expect(collect($options['series'][1]['data'])->sum('y'))->toEqualWithDelta(1000.12345, 0.000001);
    $line->update(['input_phase' => null]);
    UpdateAnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id, 'id_anggaran_program_kerja' => $line->id, 'id_item_anggaran' => $line->id_item_anggaran, 'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 1200.12345]);
    $spp = BudgetScorecardDetailHelper::getDetailData('planning', $filters);
    expect($spp['sources_total'])->toEqualWithDelta(1000.12345, 0.000001)
        ->and(BudgetPhaseCalculator::getPlanningBudget($f['event'], true, true))->toEqualWithDelta(1000.12345, 0.000001);
    $bos = BudgetScorecardDetailHelper::getDetailData('planning', array_merge($filters, ['budget_filter' => 'only_bos']));
    expect($bos['sources_total'])->toEqualWithDelta(2000.54321, 0.000001)
        ->and(BudgetPhaseCalculator::getPlanningBudget($f['event'], false, true, true))->toEqualWithDelta(2000.54321, 0.000001);
});

test('approved planning toggle updates real widgets monitoring and exported amounts while off preserves all planning', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $line = $f['lines']['spp'];
    UpdateAnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id,
        'id_anggaran_program_kerja' => $line->id, 'id_item_anggaran' => $line->id_item_anggaran,
        'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 9000]);
    $other = Model::unguarded(function () use ($f, $line) {
        $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $f['pk']->id,
            'nama_kegiatan' => 'Belum Disetujui', 'tanggal_mulai_kegiatan' => '2026-09-10',
            'tanggal_selesai_kegiatan' => '2026-09-10', 'frekuensi' => 0]);
        AnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id,
            'id_tanggal_pelaksanaan_kegiatan' => $event->id, 'id_item_anggaran' => $line->id_item_anggaran,
            'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 7000,
            'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1]);

        return $event;
    });
    $db = \Illuminate\Support\Facades\DB::class;
    $db::table('approval_proposal')->insert([
        ['id_program_kerja' => $f['pk']->id, 'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value],
        ['id_program_kerja' => $f['pk']->id, 'id_tanggal_pelaksanaan_kegiatan' => $other->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN->value],
    ]);
    $charts = [new BudgetPhaseChartWidget,
        new \App\Filament\Widgets\Anggaran\AnggaranPerBulanChart,
        new \App\Filament\Widgets\Anggaran\AnggaranPerKategoriChart];
    $donut = new \App\Filament\Widgets\Anggaran\SumberDanaDonutChart;
    $top = new \App\Filament\Widgets\Anggaran\TopProjectsChart;
    $stats = new BudgetStatsOverview;
    foreach ([false, true, false] as $strict) {
        $expected = $strict ? 1000.12345 : 8000.12345;
        $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all', 'strict_planning' => $strict];
        $summary = \App\Utils\Budget\BudgetReconciliation::summarize(\App\Utils\Budget\BudgetReconciliation::dashboardFilters($filters));
        expect($summary['approved_planning']['total'])->toEqualWithDelta(1000.12345, 0.000001)
            ->and($summary['planning']['total'])->toEqualWithDelta($expected, 0.000001);
        $stats->pageFilters = $filters;
        $cards = (new \ReflectionMethod($stats, 'getStats'))->invoke($stats);
        expect($cards[1]->getValue())->toBe(FormatAngkaJadiMataUang::rupiah($expected));
        foreach ($charts as $chart) {
            $chart->pageFilters = $filters;
            $options = (new \ReflectionMethod($chart, 'getOptions'))->invoke($chart);
            expect(collect($options['series'][1]['data'])->sum('y'))->toEqualWithDelta($expected, 0.000001);
        }
        $donut->pageFilters = $filters;
        expect(array_sum((new \ReflectionMethod($donut, 'getOptions'))->invoke($donut)['series']))
            ->toEqualWithDelta($expected, 0.000001);
        $top->pageFilters = $filters;
        $topOptions = (new \ReflectionMethod($top, 'getOptions'))->invoke($top);
        expect(array_sum($topOptions['series'][0]['data']))->toEqualWithDelta($expected, 0.000001);
        $monitor = new \App\Filament\Widgets\Anggaran\MonitoringBudget;
        $monitor->pageFilters = $filters;
        $rows = $monitor->getTable()->getQuery()->withoutEagerLoads()->get();
        expect((float) $rows->sum('budget_perencanaan'))->toEqualWithDelta($expected, 0.000001);
        $monitor->pageFilters = array_merge($filters, ['selisih_budget' => true]);
        $differentRows = $monitor->getTable()->getQuery()->withoutEagerLoads()->get();
        expect($differentRows->pluck('id')->all())->toContain($f['event']->id);
        $detail = BudgetScorecardDetailHelper::getDetailData('planning', $filters);
        expect($detail['sources_total'])->toEqualWithDelta($expected, 0.000001);
        $request = Request::create($detail['cta_url']);
        $controller = app(CetakProgramKerjaController::class);
        $data = $controller->cetakRekap($request)->getData();
        expect((float) $data['subTotalSemuaProject'])->toEqualWithDelta($expected, 0.000001);
        $path = storage_path('framework/testing/budget-sync/planning-proposal.xlsx');
        \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapProgramKerjaExport($data), \Maatwebsite\Excel\Excel::XLSX));
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
        $reconciliationTotal = collect($sheet->toArray(null, true, false))->first(fn ($row) => $row[0] === 'Total empat bagian');
        expect((float) $reconciliationTotal[3])->toEqualWithDelta(1000.12345, 0.000001)
            ->and($data['budgetReconciliation']['approved_planning']['total'])->toEqualWithDelta(1000.12345, 0.000001)
            ->and(view('pdf.budget-reconciliation', $data)->render())->toContain('Approved Planning');
        $row = collect($sheet->toArray(null, true, false))->first(fn ($row) => $row[2] === $f['pk']->nama_program_kerja);
        expect((float) $row[3])->toEqualWithDelta($expected, 0.000001);
        expect(view('pdf.rekap-program-kerja', $data)->render())->toContain(FormatAngkaJadiMataUang::rupiah($expected, false));
        $request->merge(['cetak' => 'pdf']);
        expect($controller->cetakRekap($request)->getContent())->toStartWith('%PDF-');
    }
    // Approval changes must be read live; a Design snapshot never grants approval.
    $db::table('approval_proposal')->where('id_tanggal_pelaksanaan_kegiatan', $f['event']->id)
        ->update(['status_approved' => StatusApprovalProposal::DIREJECT_FINANCE->value]);
    expect(BudgetPhaseCalculator::getPlanningBudget($f['event'], true, true))->toBe(0.0)
        ->and(BudgetPhaseCalculator::getPlanningBudget($f['event'], true, false))->toEqualWithDelta(1000.12345, 0.000001);
});

test('finance rekap keeps the selected cross-unit context and rejects unavailable units', function () {
    $f = budgetSyncFixture('KEUANGAN');
    $this->actingAs($f['user']);
    $request = Request::create(route('program-kerja.cetak-rekap'), 'GET', ['organization' => $f['org']->id, 'tahun_ajaran' => $f['tp']->id, 'budget_phase' => 'design']);
    $data = app(CetakProgramKerjaController::class)->cetakRekap($request)->getData();
    expect($data['filterOrganization'])->toBe((string) $f['org']->id)
        ->and($data['selectedOrganizationLabel'])->toBe('Unit Rekonsiliasi')
        ->and($data['programKerjas']->pluck('id')->all())->toBe([$f['pk']->id])
        ->and((float) $data['subTotalSemuaProject'])->toEqualWithDelta(1000.12345, 0.000001);
    $request->merge(['organization' => 999999]);
    try {
        app(CetakProgramKerjaController::class)->cetakRekap($request);
        $this->fail('Unavailable unit must not be replaced with another unit.');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }
});

test('source rows include all events and reconcile with the scorecard beyond ten events', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    Model::unguarded(function () use ($f) {
        for ($index = 1; $index <= 11; $index++) {
            $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $f['pk']->id, 'nama_kegiatan' => 'Tambahan '.$index, 'tanggal_mulai_kegiatan' => '2026-09-10', 'frekuensi' => 0]);
            AnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tanggal_pelaksanaan_kegiatan' => $event->id, 'id_item_anggaran' => $f['lines']['spp']->id_item_anggaran, 'id_sumber_dana' => $f['lines']['spp']->id_sumber_dana, 'harga_satuan' => 100]);
        }
    });
    $data = BudgetScorecardDetailHelper::getDetailData('design', ['tahun_pelajaran' => $f['tp']->id]);
    expect($data['sources'])->toHaveCount(12)
        ->and(collect($data['sources'])->sum('amount'))->toEqualWithDelta(2100.12345, 0.000001)
        ->and($data['badge'])->toBe(FormatAngkaJadiMataUang::rupiah($data['sources_total']));
    $html = view('filament.widgets.anggaran.budget-scorecard-detail-modal', ['data' => $data])->render();
    expect($html)->toContain('Sumber Pembentuk Total')->toContain('Tambahan 11')->toContain($data['badge']);
});

test('rekap and source totals preserve source filters and partial cash for every phase', function (string $phase, string $sourceFilter) {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    Model::unguarded(function () use ($f) {
        $p = PengajuanPencairanAnggaran::create(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'id_tgl_frekuensi' => $f['freq']->id, 'jenis_pencairan_anggaran' => 'Cash', 'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value, 'total_pencairan' => 1500]);
        \Illuminate\Support\Facades\DB::table('pengajuan_anggaran_diambil')->insert(['id_pengajuan_pencairan_anggaran' => $p->id, 'jumlah_anggaran_yang_diambil' => 750]);
        foreach (['spp' => 500, 'bos' => 1000] as $slug => $amount) {
            RincianItemPencairanAnggaran::create(['id_pencairan_anggaran' => $p->id, 'id_anggaran' => $f['lines'][$slug]->id, 'jumlah_pengajuan' => $amount]);
            RealisasiAnggaran::create(['id_tgl_frekuensi' => $f['freq']->id, 'id_item_anggaran' => $f['lines'][$slug]->id_item_anggaran, 'harga_satuan' => $amount - 100, 'total' => $amount - 100]);
        }
        ApprovalLpj::create(['id_tgl_frekuensi' => $f['freq']->id, 'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value]);
    });
    $detail = BudgetScorecardDetailHelper::getDetailData($phase, ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => $sourceFilter]);
    $data = app(CetakProgramKerjaController::class)->cetakRekap(Request::create($detail['cta_url']))->getData();
    expect((float) $data['subTotalSemuaProject'])->toEqualWithDelta($detail['sources_total'], 0.000001)
        ->and((float) $data['totalSppSemuaProject'] + (float) $data['totalBosSemuaProject'])->toEqualWithDelta($detail['sources_total'], 0.000001);
    if ($phase === 'reporting') {
        expect(view('excel.rekap-program-kerja', $data)->render())->toContain('FASE BUDGET: REPORTING');
        expect(view('pdf.rekap-program-kerja', $data)->render())->toContain('FASE BUDGET: REPORTING');
    }
    if ($sourceFilter === 'only_bos') {
        expect((float) $data['totalSppSemuaProject'])->toBe(0.0);
    } elseif ($sourceFilter === 'exclude_all') {
        expect((float) $data['totalBosSemuaProject'])->toBe(0.0);
    }
    if ($phase === 'preparation') {
        $expected = match ($sourceFilter) {
            'only_bos' => 500.0, 'exclude_all' => 250.0, 'show_all' => 750.0
        };
        expect($detail['sources_total'])->toEqualWithDelta($expected, 0.000001)
            ->and($detail['sources'][0]['url'])->toContain('/pencairan');
    }
})->with(['design', 'planning', 'preparation', 'reporting'])->with(['exclude_all', 'only_bos', 'show_all']);

test('zero preparation keeps planning and remaining budget in the rekap', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $detail = BudgetScorecardDetailHelper::getDetailData('preparation', ['tahun_pelajaran' => $f['tp']->id]);
    $data = app(CetakProgramKerjaController::class)->cetakRekap(Request::create($detail['cta_url']))->getData();
    expect($data['programKerjas'])->toHaveCount(1)
        ->and((float) $data['totalPlanningSemuaProject'])->toEqualWithDelta(1000.12345, 0.000001)
        ->and((float) $data['sisaBudgetTersedia'])->toEqualWithDelta(1000.12345, 0.000001);
});

test('honor uses the full submission amount consistently with independent approval toggles', function (bool $approvedPreparation, bool $approvedReporting) {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $honorId = \Illuminate\Support\Facades\DB::table('rincian_honor')->insertGetId([
        'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id,
        'id_anggaran_program_kerja' => $f['lines']['spp']->id,
        'jumlah_honor' => 100,
        'bulan' => '9',
    ]);
    PengajuanHonor::create(['honorable_type' => \App\Models\HonorNonEkskur::class, 'honorable_id' => $honorId, 'id_organization' => $f['org']->id, 'bulan' => '9', 'tahun' => 2026, 'total_amount' => 135, 'status_approval' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value]);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'approved_preparation' => $approvedPreparation, 'approved_reporting' => $approvedReporting];
    foreach (['preparation', 'reporting'] as $phase) {
        $expected = $phase === 'preparation' || ! $approvedReporting ? 135.0 : 0.0;
        $detail = BudgetScorecardDetailHelper::getDetailData($phase, $filters);
        expect($detail['sources_total'])->toEqual($expected)
            ->and($detail['summary'][2]['value'])->toBe(FormatAngkaJadiMataUang::rupiah($expected));
        $data = app(CetakProgramKerjaController::class)->cetakRekap(Request::create($detail['cta_url']))->getData();
        expect((float) $data['subTotalSemuaProject'])->toEqual($expected);
    }
    $chart = new BudgetPhaseChartWidget;
    $chart->pageFilters = $filters;
    $options = (new \ReflectionMethod($chart, 'getOptions'))->invoke($chart);
    foreach ([2, 3] as $seriesIndex) {
        expect(collect($options['series'][$seriesIndex]['data'])->sum('y'))->toEqual($seriesIndex === 2 || ! $approvedReporting ? 135.0 : 0.0);
    }
})->with([[true, true], [true, false], [false, true], [false, false]]);

test('preparation separates partial cash and Finance recorded transfers from submissions across outputs', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $db = \Illuminate\Support\Facades\DB::class;
    foreach ([['Cash', 1000, 250, true], ['Transfer PIC', 300, 0, true], ['Transfer Langsung', 400, 0, false]] as [$kind, $amount, $taken, $paid]) {
        $id = $db::table('pengajuan_pencairan_anggarans')->insertGetId([
            'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id,
            'jenis_pencairan_anggaran' => $kind, 'total_pencairan' => $amount,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
        ]);
        $db::table('rincian_item_pencairan_anggarans')->insert([
            'id_pencairan_anggaran' => $id, 'id_anggaran' => $f['lines']['spp']->id, 'jumlah_pengajuan' => $amount,
        ]);
        if ($kind === 'Cash') {
            $db::table('pengajuan_anggaran_diambil')->insert(['id_pengajuan_pencairan_anggaran' => $id, 'jumlah_anggaran_yang_diambil' => $taken]);
        } else {
            $transfer = $db::table('transfer_pencairan_anggaran')->insertGetId(['id_pencairan_anggaran' => $id]);
            $db::table('pengajuan_anggaran_transfer')->insert(['id_transfer_pencairan_anggaran' => $transfer, 'tanggal_pembayaran' => $paid ? '2026-09-10' : null]);
        }
    }
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all'];
    $detail = BudgetScorecardDetailHelper::getDetailData('preparation', $filters);
    expect($detail['payments'])->toBe(['cash_taken' => 250.0, 'transfer_recorded' => 300.0]);
    $widget = new BudgetStatsOverview;
    $widget->pageFilters = $filters;
    $stats = (new \ReflectionMethod($widget, 'getStats'))->invoke($widget);
    expect($stats[2]->getDescription())->toContain('Rp 250')->toContain('Rp 300');
    $controller = app(CetakProgramKerjaController::class);
    $request = Request::create($detail['cta_url']);
    $view = $controller->cetakRekap($request);
    $data = $view->getData();
    expect($data['recordedDisbursements'])->toBe($detail['payments'])
        ->and($view->render())->toContain('Cash Sudah Diambil')->toContain('Rp 250')->toContain('Rp 300');
    $xlsx = \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapProgramKerjaExport($data), \Maatwebsite\Excel\Excel::XLSX);
    expect($xlsx)->toStartWith('PK');
    $directory = storage_path('framework/testing/budget-sync');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    file_put_contents($directory.'/preparation-payments.xlsx', $xlsx);
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($directory.'/preparation-payments.xlsx')->getActiveSheet();
    $exportText = collect($sheet->toArray())->flatten()->filter()->implode(' ');
    expect($exportText)->toContain('Cash Sudah Diambil (Non-Honor): Rp 250')->toContain('Catatan Finance, Non-Honor): Rp 300');
    $request->merge(['cetak' => 'pdf']);
    $pdf = $controller->cetakRekap($request)->getContent();
    expect($pdf)->toStartWith('%PDF-');
    file_put_contents($directory.'/preparation-payments.pdf', $pdf);
    $bos = BudgetScorecardDetailHelper::getDetailData('preparation', [...$filters, 'budget_filter' => 'only_bos']);
    expect($bos['payments'])->toBe(['cash_taken' => 0.0, 'transfer_recorded' => 0.0]);
    $otherUnit = BudgetScorecardDetailHelper::getDetailData('preparation', [...$filters, 'organization_id' => $f['otherOrg']->id]);
    expect($otherUnit['payments'])->toBe(['cash_taken' => 0.0, 'transfer_recorded' => 0.0]);
});

test('pattern two labels follow approval filters without claiming honor is receipt realization', function (bool $approved) {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'strict_planning' => $approved, 'approved_reporting' => $approved];
    $widget = new BudgetStatsOverview;
    $widget->pageFilters = $filters;
    $stats = (new \ReflectionMethod($widget, 'getStats'))->invoke($widget);
    expect($stats[2]->getLabel())->toBe('Total Cash Diambil & Pengajuan Non-Cash/Honor (Preparation)')
        ->and($stats[1]->getDescription())->toContain($approved ? 'Approved Planning aktif' : 'terkini sesuai filter aktif');
    foreach (['planning', 'preparation', 'reporting', 'sisa'] as $phase) {
        $detail = BudgetScorecardDetailHelper::getDetailData($phase, $filters);
        $html = html_entity_decode(view('filament.widgets.anggaran.budget-scorecard-detail-modal', ['data' => $detail, 'key' => $phase])->render());
        expect($html)->not->toContain('Kepatuhan LPJ')->not->toContain('Realisasi Honorarium')->not->toContain('Planning Terkunci');
        if ($phase === 'reporting') {
            expect($html)->toContain($approved ? 'Pengajuan Honor (Approved Finance)' : 'Pengajuan Honor (selain ditolak Finance)')
                ->toContain('bukan realisasi nota')->toContain('Rasio Reporting / Preparation');
        }
        if ($phase === 'preparation') {
            expect($html)->toContain('selain ditolak Finance')->toContain('Preparation / Planning')
                ->and($detail['secondary_cta_url'])->toContain('status=not_rejected_finance');
        }
    }
})->with([true, false]);

test('preparation includes pending event and central honors but excludes rejected submissions across every budget channel', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    foreach ([StatusApprovalProposal::DIAJUKAN_KE_FINANCE, StatusApprovalProposal::DIAPPROVE_FINANCE, StatusApprovalProposal::DIREJECT_FINANCE] as $status) {
        $honorId = \Illuminate\Support\Facades\DB::table('rincian_honor')->insertGetId([
            'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id,
            'id_anggaran_program_kerja' => $f['lines']['spp']->id,
            'jumlah_honor' => 100, 'bulan' => '10',
        ]);
        PengajuanHonor::create(['honorable_type' => \App\Models\HonorNonEkskur::class, 'honorable_id' => $honorId, 'id_organization' => $f['org']->id, 'bulan' => '10', 'tahun' => 2026, 'total_amount' => 135, 'status_approval' => $status->value]);
        PengajuanHonor::create(['source' => 'Bina Prestasi Akademik', 'id_organization' => $f['org']->id, 'bulan' => '10', 'tahun' => 2026, 'fee' => 200, 'total_amount' => 200, 'status_approval' => $status->value]);
    }
    $filters = ['tahun_pelajaran' => $f['tp']->id];
    foreach (['preparation' => 670.0, 'reporting' => 335.0] as $phase => $expected) {
        $detail = BudgetScorecardDetailHelper::getDetailData($phase, $filters);
        expect($detail['sources_total'])->toBe($expected)
            ->and(array_sum(array_column($detail['units'], $phase === 'preparation' ? 'persiapan_val' : 'pelaporan_val')))->toBe($expected);
        $data = app(CetakProgramKerjaController::class)->cetakRekap(Request::create($detail['cta_url']))->getData();
        expect((float) $data['subTotalSemuaProject'] + (float) $data['unitHonors'])->toBe($expected)
            ->and((float) $data['totalPersiapanGross'])->toBe(670.0);
        $sheetBytes = \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapProgramKerjaExport($data), \Maatwebsite\Excel\Excel::XLSX);
        $directory = storage_path('framework/testing/pola2-labels');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
        $path = $directory.'/'.$phase.'.xlsx';
        file_put_contents($path, $sheetBytes);
        $rows = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet()->toArray();
        expect(implode(' ', array_map(fn ($row) => implode(' ', $row), $rows)))->toContain('Sumber Bukan BOS');
        $request = Request::create($detail['cta_url'], 'GET', ['cetak' => 'pdf']);
        $bytes = app(CetakProgramKerjaController::class)->cetakRekap($request)->getContent();
        expect($bytes)->toStartWith('%PDF-');
        file_put_contents($directory.'/'.$phase.'.pdf', $bytes);
    }
    $chart = new BudgetPhaseChartWidget;
    $chart->pageFilters = $filters;
    $options = (new \ReflectionMethod($chart, 'getOptions'))->invoke($chart);
    expect(collect($options['series'][2]['data'])->sum('y'))->toBe(670.0)
        ->and(collect($options['series'][3]['data'])->sum('y'))->toBe(335.0);
    $widget = new \App\Filament\Widgets\Anggaran\MonitoringBudget;
    $widget->pageFilters = $filters;
    $event = $widget->getTable()->getQuery()->setEagerLoads([])->where('tanggal_pelaksanaan_kegiatan.id', $f['event']->id)->firstOrFail();
    expect($widget->getTable()->getColumn('budget_persiapan')->record($event)->getState())->toBe(270.0)
        ->and($widget->getTable()->getColumn('budget_pelaporan')->record($event)->getState())->toBe(135.0);
});

test('pending ekskur submissions contribute only to preparation while rejected and unsubmitted honors do not', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    foreach ([StatusApprovalProposal::DIAJUKAN_KE_FINANCE, StatusApprovalProposal::DIAPPROVE_FINANCE, StatusApprovalProposal::DIREJECT_FINANCE, null] as $status) {
        $honor = \Illuminate\Database\Eloquent\Model::unguarded(fn () => \App\Models\HonorEkskur::withoutEvents(fn () => \App\Models\HonorEkskur::create([
            'id_program_kerja' => $f['pk']->id, 'id_organization' => $f['org']->id, 'bulan' => 9, 'fee' => 100,
        ])));
        if ($status !== null) {
            PengajuanHonor::create(['honorable_type' => \App\Models\HonorEkskur::class, 'honorable_id' => $honor->id, 'source' => 'Ekskur', 'id_organization' => $f['org']->id, 'bulan' => '9', 'tahun' => 2026, 'fee' => 100, 'total_amount' => 100, 'status_approval' => $status->value]);
        }
    }
    $filters = ['tahun_pelajaran' => $f['tp']->id];
    foreach (['preparation' => 200.0, 'reporting' => 100.0] as $phase => $expected) {
        $detail = BudgetScorecardDetailHelper::getDetailData($phase, $filters);
        expect($detail['sources_total'])->toBe($expected);
        $data = app(CetakProgramKerjaController::class)->cetakRekap(Request::create($detail['cta_url']))->getData();
        expect((float) $data['subTotalSemuaProject'])->toBe($expected)
            ->and((float) $data['totalPersiapanGross'])->toBe(200.0);
    }
    $chart = new BudgetPhaseChartWidget;
    $chart->pageFilters = $filters;
    $options = (new \ReflectionMethod($chart, 'getOptions'))->invoke($chart);
    expect(collect($options['series'][2]['data'])->sum('y'))->toBe(200.0)
        ->and(collect($options['series'][3]['data'])->sum('y'))->toBe(100.0);
});

test('RKT table description executes its closure using Design and the filtered project scope', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $line = $f['lines']['spp'];
    UpdateAnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id, 'id_anggaran_program_kerja' => $line->id, 'id_item_anggaran' => $line->id_item_anggaran, 'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 1200.12345]);
    $page = new class extends \App\Filament\Resources\ProgramKerjas\Pages\ListProgramKerjas
    {
        public array $selectedProjectIds = [];

        public function getFilteredTableQuery(): ?\Illuminate\Database\Eloquent\Builder
        {
            return ProgramKerja::query()->whereIn('id', $this->selectedProjectIds);
        }
    };
    $page->selectedProjectIds = [$f['pk']->id];
    $table = \App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable::configure(\Filament\Tables\Table::make($page));
    $description = $table->getDescription()->toHtml();
    expect($description)->toContain('Total Design')->toContain('Rp 1.200,12')->toContain('Total Planning');
    $page->selectedProjectIds = [];
    expect($table->getDescription()->toHtml())->toContain('Rp 0')->not->toContain('Rp 1.200,12');
});

test('cash in sources include every transaction and explain display rounding without changing raw amounts', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    Model::unguarded(function () use ($f) {
        for ($index = 0; $index < 17; $index++) {
            CashIn::create(['id_tanggal_frekuensi_pelaksanaan_project' => $f['freq']->id, 'jumlah_yang_dikembalikan' => 10.004, 'jenis_pengembalian' => JenisPengembalian::CASH->value]);
        }
    });
    $data = BudgetScorecardDetailHelper::getDetailData('cash_in', ['tahun_pelajaran' => $f['tp']->id]);
    expect($data['sources'])->toHaveCount(17)
        ->and($data['sources_total'])->toEqualWithDelta(170.068, 0.000001)
        ->and($data['sources_rounding'])->toBe(0.07)
        ->and($data['badge'])->toBe('Rp 170,07');
    $html = view('filament.widgets.anggaran.budget-scorecard-detail-modal', ['data' => $data])->render();
    expect($html)->toContain('Selisih pembulatan tampilan')->toContain('Rp 0,07');
});

test('a unit user cannot reuse finance cross-unit export context after switching active roles', function () {
    $f = budgetSyncFixture('KEUANGAN');
    $role = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $f['user']->assignRole($role);
    $this->actingAs($f['user']);
    session(['active_role' => 'KEPALA_UNIT']);
    $request = Request::create(route('program-kerja.cetak-rekap'), 'GET', ['organization' => $f['org']->id, 'tahun_ajaran' => $f['tp']->id, 'cetak' => 'excel']);
    try {
        app(CetakProgramKerjaController::class)->cetakRekap($request);
        $this->fail('Cross-unit export must be rejected for the active unit role.');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }
});

test('recap exposes editable approval filters and defaults to budgeted events', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $empty = ProgramKerja::create(['nama_program_kerja' => 'Project Tanpa Budget', 'id_organization' => $f['org']->id,
        'id_tahun_pelajaran' => $f['tp']->id, 'status_approval' => StatusApproval::DIAPPROVE_PLH]);
    $params = ['tahun_ajaran' => $f['tp']->id, 'organization' => $f['org']->id];
    $response = $this->get(route('program-kerja.cetak-rekap', $params))->assertOk();
    expect($response->viewData('filterOnlyBudgeted'))->toBe('1')
        ->and($response->viewData('programKerjas')->pluck('id')->all())->toBe([$f['pk']->id]);
    $dom = new \DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new \DOMXPath($dom);
    foreach (['strict_planning' => '0', 'approved_preparation' => '1', 'approved_reporting' => '1', 'selisih_budget' => '0'] as $field => $value) {
        expect($xpath->query("//form[@id='filterForm']//select[@name='{$field}']"))->toHaveCount(1)
            ->and($xpath->query("//select[@name='{$field}']/option[@selected]")->item(0)?->getAttribute('value'))->toBe($value)
            ->and($xpath->query("//input[@type='hidden'][@name='{$field}']"))->toHaveCount(0);
    }
    $changed = $this->get(route('program-kerja.cetak-rekap', [...$params,
        'strict_planning' => 1, 'approved_preparation' => 0, 'approved_reporting' => 0, 'only_budgeted' => 0]));
    $changed->assertOk()->assertViewHas('strictPlanning', true)->assertViewHas('approvedPreparation', false)
        ->assertViewHas('approvedReporting', false);
    expect($changed->viewData('programKerjas')->pluck('id')->all())->toContain($empty->id);
    $this->get(route('program-kerja.cetak-rekap', $params))->assertOk()->assertViewHas('strictPlanning', false)
        ->assertViewHas('approvedPreparation', true)->assertViewHas('approvedReporting', true);
});

test('recap difference filter scopes sibling events cash totals reconciliation and actual exports', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $line = $f['lines']['spp'];
    Model::unguarded(function () use ($f, $line) {
        UpdateAnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id,
            'id_anggaran_program_kerja' => $line->id, 'id_item_anggaran' => $line->id_item_anggaran,
            'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 1200.12345]);
        $equalProject = ProgramKerja::create(['nama_program_kerja' => 'Project Nominal Sama', 'id_organization' => $f['org']->id,
            'id_tahun_pelajaran' => $f['tp']->id, 'status_approval' => StatusApproval::DIAPPROVE_PLH]);
        $events = collect();
        foreach ([$f['pk'], $equalProject] as $project) {
            $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $project->id, 'nama_kegiatan' => 'Event Nominal Sama', 'frekuensi' => 0]);
            AnggaranProgramKerja::create(['id_program_kerja' => $project->id, 'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'id_item_anggaran' => $line->id_item_anggaran, 'id_sumber_dana' => $line->id_sumber_dana,
                'harga_satuan' => 777, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1]);
            $frequency = TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $event->id]);
            CashIn::create(['id_tanggal_frekuensi_pelaksanaan_project' => $frequency->id, 'jumlah_yang_dikembalikan' => 90, 'jenis_pengembalian' => JenisPengembalian::CASH->value]);
            $events->push($event);
        }
        CashIn::create(['id_tanggal_frekuensi_pelaksanaan_project' => $f['freq']->id, 'jumlah_yang_dikembalikan' => 10, 'jenis_pengembalian' => JenisPengembalian::CASH->value]);
        PengajuanHonor::create(['source' => 'Bina Prestasi Akademik', 'id_organization' => $f['org']->id,
            'bulan' => '10', 'tahun' => 2026, 'fee' => 500, 'total_amount' => 500,
            'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value]);
    });
    $params = ['tahun_ajaran' => $f['tp']->id, 'organization' => $f['org']->id, 'budget_filter' => 'exclude_all',
        'selisih_budget' => 1, 'budget_phase' => 'planning'];
    $response = $this->get(route('program-kerja.cetak-rekap', $params))->assertOk();
    $data = $response->viewData('programKerjas');
    expect($data->pluck('id')->all())->toBe([$f['pk']->id])
        ->and($data->first()->tanggalPelaksanaanKegiatan->pluck('id')->all())->toBe([$f['event']->id])
        ->and($response->viewData('subTotalSemuaProject'))->toEqualWithDelta(1000.12345, 0.000001)
        ->and($response->viewData('totalCashIn'))->toBe(10.0)
        ->and($response->viewData('unitHonors'))->toBe(0.0)
        ->and($response->viewData('budgetReconciliation')['design']['total'])->toEqualWithDelta(1200.12345, 0.000001)
        ->and($response->viewData('budgetReconciliation')['planning']['total'])->toEqualWithDelta(1000.12345, 0.000001);
    foreach (['design' => 1200.12345, 'planning' => 1000.12345, 'preparation' => 0.0, 'reporting' => 0.0] as $phase => $expected) {
        $preview = $this->get(route('program-kerja.cetak-rekap', [...$params, 'budget_phase' => $phase]))->assertOk();
        expect($preview->viewData('subTotalSemuaProject'))->toEqualWithDelta($expected, 0.000001)
            ->and($preview->viewData('unitHonors'))->toBe(0.0);
    }
    // The BOS values are equal even though non-BOS differs.
    $this->get(route('program-kerja.cetak-rekap', [...$params, 'budget_filter' => 'only_bos']))
        ->assertOk()->assertViewHas('programKerjas', fn ($projects) => $projects->isEmpty());
    $this->get(route('program-kerja.cetak-rekap', [...$params, 'strict_planning' => 1]))
        ->assertOk()->assertViewHas('subTotalSemuaProject', 0.0)
        ->assertViewHas('programKerjas', fn ($projects) => $projects->count() === 2
            && $projects->sum(fn ($project) => $project->tanggalPelaksanaanKegiatan->count()) === 3);
    $off = $this->get(route('program-kerja.cetak-rekap', [...$params, 'selisih_budget' => 0]))->assertOk();
    expect($off->viewData('programKerjas'))->toHaveCount(2)
        ->and($off->viewData('totalCashIn'))->toBe(190.0)
        ->and($off->viewData('subTotalSemuaProject'))->toEqualWithDelta(2554.12345, 0.000001);
    $this->get(route('program-kerja.cetak-rekap', [...$params, 'selisih_budget' => 0, 'budget_phase' => 'reporting']))
        ->assertOk()->assertViewHas('unitHonors', 500.0);

    $directory = storage_path('framework/testing/budget-sync');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    $excel = $this->get(route('program-kerja.cetak-rekap', [...$params, 'cetak' => 'excel']))->assertOk();
    $excelPath = $directory.'/recap-difference.xlsx';
    copy($excel->baseResponse->getFile()->getPathname(), $excelPath);
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($excelPath)->getActiveSheet();
    $rows = collect($sheet->toArray(null, true, false));
    $projectRows = $rows->filter(fn ($row) => $row[2] === $f['pk']->nama_program_kerja);
    expect($projectRows)->toHaveCount(1)
        ->and((float) $projectRows->first()[3])->toEqualWithDelta(1000.12345, 0.000001)
        ->and($rows->flatten()->implode(' '))->toContain('Selisih Design vs Planning')->not->toContain('Project Nominal Sama')->not->toContain('777');
    $pdf = $this->get(route('program-kerja.cetak-rekap', [...$params, 'cetak' => 'pdf']))->assertOk()
        ->assertHeader('content-type', 'application/pdf')->getContent();
    expect($pdf)->toStartWith('%PDF-');
    file_put_contents($directory.'/recap-difference.pdf', $pdf);
    $view = app(CetakProgramKerjaController::class)->cetakRekap(Request::create(route('program-kerja.cetak-rekap', $params)));
    $html = view('pdf.rekap-program-kerja', $view->getData())->render();
    expect($html)->toContain('Project Rekonsiliasi')->toContain('Selisih Design vs Planning')->toContain('1.000,12')->not->toContain('Project Nominal Sama')->not->toContain('777');
    file_put_contents($directory.'/recap-difference-preview.html', $response->getContent());
});

test('real excel and pdf outputs preserve filtered project values and decimal precision', function () {
    $f = budgetSyncFixture('KEUANGAN');
    $this->actingAs($f['user']);
    $params = ['budget_phase' => 'design', 'tahun_ajaran' => $f['tp']->id, 'organization' => $f['org']->id, 'budget_filter' => 'exclude_all'];
    $request = Request::create(route('program-kerja.cetak-rekap'), 'GET', $params);
    $controller = app(CetakProgramKerjaController::class);
    $data = $controller->cetakRekap($request)->getData();
    $directory = storage_path('framework/testing/budget-sync');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    $excelPath = $directory.'/design-spp.xlsx';
    file_put_contents($excelPath, \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapProgramKerjaExport($data), \Maatwebsite\Excel\Excel::XLSX));
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($excelPath)->getActiveSheet();
    $projectRows = collect($sheet->toArray(null, true, false))->filter(fn ($row) => $row[2] === $f['pk']->nama_program_kerja);
    expect($projectRows)->toHaveCount(1);
    $row = $projectRows->first();
    expect((float) $row[3])->toEqualWithDelta(1000.12345, 0.000001)
        ->and((float) $row[4])->toEqualWithDelta(1000.12345, 0.000001)
        ->and((float) $row[5])->toBe(0.0);
    $projectRowIndex = $projectRows->keys()->first() + 1;
    expect($sheet->getStyle('D'.$projectRowIndex)->getNumberFormat()->getFormatCode())->toBe('#,##0.##');
    $pdfHtml = view('pdf.rekap-program-kerja', $data)->render();
    expect($pdfHtml)->toContain('1.000,12')->not->toContain('2.000,54')
        ->not->toContain('Unit Pembanding');
    $request->merge(['cetak' => 'pdf']);
    $pdf = $controller->cetakRekap($request)->getContent();
    expect($pdf)->toStartWith('%PDF-');
    file_put_contents($directory.'/design-spp.pdf', $pdf);
});

test('four allocation buckets reconcile Design dashboard detail print and real exports including BOS investments', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $line = $f['lines']['spp'];
    Model::unguarded(function () use ($f, $line) {
        UpdateAnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id,
            'id_anggaran_program_kerja' => $line->id, 'id_item_anggaran' => $line->id_item_anggaran,
            'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 1200.12345]);
        // A deleted Planning line must still contribute to original Design.
        UpdateAnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id,
            'id_anggaran_program_kerja' => null, 'id_item_anggaran' => $line->id_item_anggaran,
            'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 50]);
        $investment = ProgramKerja::create(['nama_program_kerja' => 'Investasi BOS dan SPP', 'id_organization' => $f['org']->id,
            'id_tahun_pelajaran' => $f['tp']->id, 'status_approval' => StatusApproval::DIAPPROVE_PLH]);
        \Illuminate\Support\Facades\DB::table('program_kerja_investasis')->insert([
            ['id_program_kerja' => $investment->id], ['id_program_kerja' => $investment->id],
        ]);
        $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $investment->id, 'nama_kegiatan' => 'Event Investasi',
            'tanggal_mulai_kegiatan' => '2026-09-10', 'tanggal_selesai_kegiatan' => '2026-09-10', 'frekuensi' => 0]);
        foreach ([[$line->id_sumber_dana, 300], [$f['lines']['bos']->id_sumber_dana, 400], [null, 55.5]] as [$source, $amount]) {
            AnggaranProgramKerja::create(['id_program_kerja' => $investment->id, 'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'id_item_anggaran' => $line->id_item_anggaran, 'id_sumber_dana' => $source,
                'harga_satuan' => $amount, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1]);
        }
    });
    $directory = storage_path('framework/testing/budget-sync');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    foreach (['show_all' => 4006.16666, 'exclude_all' => 1250.12345,
        'only_bos' => 2000.54321, 'only_investasi' => 355.5, 'only_bos_investasi' => 400.0,
        'exclude_bos' => 1605.62345, 'exclude_investasi' => 3250.66666] as $filter => $expected) {
        $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => $filter];
        $summary = \App\Utils\Budget\BudgetReconciliation::summarize(\App\Utils\Budget\BudgetReconciliation::dashboardFilters($filters));
        $detail = BudgetScorecardDetailHelper::getDetailData('design', $filters);
        expect($summary['design']['total'])->toEqualWithDelta($expected, 0.000001)
            ->and($detail['sources_total'])->toEqualWithDelta($expected, 0.000001)
            ->and($detail['budget_reconciliation']['design']['total'])->toEqualWithDelta($expected, 0.000001);
        $chart = new BudgetPhaseChartWidget;
        $chart->pageFilters = $filters;
        expect(collect((new \ReflectionMethod($chart, 'getOptions'))->invoke($chart)['series'][0]['data'])->sum('y'))
            ->toEqualWithDelta($expected, 0.000001);
        $request = Request::create($detail['cta_url']);
        $controller = app(CetakProgramKerjaController::class);
        $data = $controller->cetakRekap($request)->getData();
        expect((float) $data['subTotalSemuaProject'])->toEqualWithDelta($expected, 0.000001)
            ->and($data['budgetReconciliation']['design']['total'])->toEqualWithDelta($expected, 0.000001)
            ->and((float) $data['totalSppSemuaProject'] + (float) $data['totalBosSemuaProject'])->toEqualWithDelta($expected, 0.000001);
        if ($filter === 'show_all') {
            expect($summary['design']['investasi'])->toBe(['spp' => 355.5, 'bos' => 400.0])
                ->and($summary['planning']['total'])->toEqualWithDelta(3756.16666, 0.000001);
            $path = $directory.'/reconciliation-all.xlsx';
            file_put_contents($path, \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapProgramKerjaExport($data), \Maatwebsite\Excel\Excel::XLSX));
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
            $rows = collect($sheet->toArray(null, true, false));
            $bosInvestment = $rows->first(fn ($row) => $row[0] === 'Investasi / BOS');
            $total = $rows->first(fn ($row) => $row[0] === 'Total empat bagian');
            expect((float) $bosInvestment[1])->toBe(400.0)
                ->and((float) $total[1])->toEqualWithDelta($expected, 0.000001)
                ->and((float) $total[2])->toEqualWithDelta(3756.16666, 0.000001);
            $request->merge(['cetak' => 'pdf']);
            $pdf = $controller->cetakRekap($request)->getContent();
            expect($pdf)->toStartWith('%PDF-');
            file_put_contents($directory.'/reconciliation-all.pdf', $pdf);
        }
    }
});

trait FiltersReconciliationProjects
{
    public array $selectedProjectIds = [];

    public function getFilteredTableQuery(): ?\Illuminate\Database\Eloquent\Builder
    {
        return ProgramKerja::query()->whereIn('id', $this->selectedProjectIds);
    }
}

test('budget RKT and approval table summaries use the filtered project dataset and never cache a different selection', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    foreach ([
        [new class extends \App\Filament\Resources\ProgramKerjas\Pages\ListProgramKerjas
        {
            use FiltersReconciliationProjects;
        }, \App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable::class],
        [new class extends \App\Filament\Resources\AnggaranProgramKerjas\Pages\ListAnggaranProgramKerjas
        {
            use FiltersReconciliationProjects;
        }, \App\Filament\Resources\AnggaranProgramKerjas\Tables\AnggaranProgramKerjasTable::class],
        [new class extends \App\Filament\Resources\ApprovalProgramKerjas\Pages\ListApprovalProgramKerjas
        {
            use FiltersReconciliationProjects;
        }, \App\Filament\Resources\ApprovalProgramKerjas\Tables\ApprovalProgramKerjasTable::class],
        [new class extends \App\Filament\Pages\ProgramKerja\AjukanKePlh
        {
            use FiltersReconciliationProjects;
        }, \App\Filament\Pages\ProgramKerja\AjukanKePlh::class],
    ] as [$page, $tableClass]) {
        $page->selectedProjectIds = [$f['pk']->id];
        $table = $tableClass === \App\Filament\Pages\ProgramKerja\AjukanKePlh::class
            ? $tableClass::table(\Filament\Tables\Table::make($page))
            : $tableClass::configure(\Filament\Tables\Table::make($page));
        expect($table->getDescription()->toHtml())->toContain('Total Design: Rp 3.000,67')
            ->toContain('Total Planning: Rp 3.000,67')->toContain('Total Approved Planning: Rp 0')->toContain('empat sel');
        $page->selectedProjectIds = [];
        expect($table->getDescription()->toHtml())->toContain('Total Design: Rp 0')->not->toContain('Rp 3.000,67');
    }
});

test('budget charts reuse actual SQL results for heading and options but refresh on the next Livewire request', function (string $chartClass) {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all'];
    $chart = new $chartClass;
    $chart->pageFilters = $filters;
    $chart->dropdownOpen = true;
    $db = \Illuminate\Support\Facades\DB::class;
    $db::enableQueryLog();
    $db::flushQueryLog();
    $start = hrtime(true);
    $chart->mount();
    $chart->rendering();
    $options = (new \ReflectionMethod($chart, 'getOptions'))->invoke($chart);
    $queriesBeforeHeading = count($db::getQueryLog());
    $heading = (new \ReflectionMethod($chart, 'getHeading'))->invoke($chart);
    expect(count($db::getQueryLog()))->toBe($queriesBeforeHeading)
        ->and($heading)->toContain('Budget Overview')
        ->and($queriesBeforeHeading)->toBeGreaterThan(0);
    $profile = ['chart' => $chartClass, 'queries' => $queriesBeforeHeading,
        'sql_ms' => array_sum(array_column($db::getQueryLog(), 'time')),
        'mount_render_heading_ms' => (hrtime(true) - $start) / 1000000];
    $db::disableQueryLog();
    \Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path('framework/testing/pola6'));
    file_put_contents(storage_path('framework/testing/pola6/'.class_basename($chartClass).'.json'), json_encode($profile, JSON_PRETTY_PRINT));

    $chart->pageFilters = array_merge($filters, ['budget_filter' => 'only_bos']);
    $bos = (new \ReflectionMethod($chart, 'getOptions'))->invoke($chart);
    expect($bos)->not->toBe($options);
    $component = \Livewire\Livewire::test($chartClass, ['pageFilters' => $filters])->assertSuccessful();
    $f['lines']['spp']->update(['harga_satuan' => 3000]);
    $component->call('$refresh')->assertSuccessful()->assertDispatched('updateOptions');
    expect($component->get('options'))->not->toBe($options);
})->with([
    [\App\Filament\Widgets\Anggaran\AnggaranPerBulanChart::class],
    [\App\Filament\Widgets\Anggaran\AnggaranPerKategoriChart::class],
]);

class BudgetModalPerformanceProbe extends BudgetStatsOverview
{
    protected static bool $isDiscovered = false;

    public static int $statBuilds = 0;

    protected function getStats(): array
    {
        self::$statBuilds++;

        return parent::getStats();
    }
}

function budgetPerformanceTimelineSchema(): void
{
    foreach ([
        '2025_12_02_192734_create_linimasa_program_kerjas_table.php',
        '2026_04_19_193915_add_field_on_linimasa_program_kerja_table.php',
        '2026_04_20_000911_alter_table_linimasa_program_kerja.php',
        '2026_04_22_151127_add_slug_url_on_linimasa_event.php',
        '2026_05_17_212221_update_tipe_data_kegiatan_linimasa_program_kerja.php',
        '2026_05_03_192946_create_linimasa_event_frekuensis_table.php',
    ] as $migration) {
        (require database_path('migrations/'.$migration))->up();
    }
}

test('monitoring evaluates real phase label and color closures with one phase lookup and no model cache attributes', function () {
    budgetPerformanceTimelineSchema();
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $widget = new \App\Filament\Widgets\Anggaran\MonitoringBudget;
    $widget->pageFilters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all'];
    $table = $widget->getTable();
    $record = $table->getQuery()->first();
    $attributes = $record->getAttributes();
    $db = \Illuminate\Support\Facades\DB::class;
    $db::enableQueryLog();
    $db::flushQueryLog();
    $phaseColumn = $table->getColumn('fase_berjalan')->record($record);
    $statusColumn = $table->getColumn('status_fase_event')->record($record);
    expect($phaseColumn->getState())->toBe('Desain');
    expect($statusColumn->getState())->toContain('Program Kerja:');
    expect($statusColumn->getColor($statusColumn->getState()))->not->toBeNull();
    $frequencyQueries = collect($db::getQueryLog())->filter(fn ($query) => str_starts_with($query['query'], 'select * from "tanggal_frekuensi_pelaksanaan_projects"'));
    $db::disableQueryLog();
    expect($frequencyQueries)->toHaveCount(1)
        ->and($record->getAttributes())->toBe($attributes);
    Model::withoutEvents(fn () => $record->update(['nama_kegiatan' => 'After phase render']));
    expect($record->fresh()->nama_kegiatan)->toBe('After phase render');
});

test('batch cash flow retains null payment totals counts and scoped event ids with two data queries', function () {
    // Production migration declares both fields nullable; the older shared fixture did not.
    Schema::table('cash_ins', function (Blueprint $table) {
        $table->integer('jenis_pengembalian')->nullable()->change();
        $table->double('jumlah_yang_dikembalikan')->nullable()->change();
    });
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $db = \Illuminate\Support\Facades\DB::class;
    foreach ([[150.12, 1], [20, 2], [70, null], [null, 1]] as [$amount, $payment]) {
        $db::table('cash_ins')->insert(['id_tanggal_frekuensi_pelaksanaan_project' => $f['freq']->id,
            'jumlah_yang_dikembalikan' => $amount, 'jenis_pengembalian' => $payment]);
    }
    $db::table('defisits')->insert(['id_tanggal_frekuensi_pelaksanaan_project' => $f['freq']->id,
        'jumlah_defisit' => 10.33, 'jenis_pembayaran' => 1]);
    $context = app(\App\Utils\Database\ReadQueryContext::class);
    $context->hasTable('cash_ins');
    $context->hasTable('defisits');
    $db::enableQueryLog();
    $db::flushQueryLog();
    $rows = BudgetPhaseCalculator::getCashFlowBreakdownByEvent([$f['event']->id]);
    expect($db::getQueryLog())->toHaveCount(2);
    $db::disableQueryLog();
    $cash = $rows['cash_in']->get($f['event']->id);
    expect((float) $cash->total)->toEqualWithDelta(240.12, 0.000001)
        ->and((float) $cash->cash)->toEqualWithDelta(150.12, 0.000001)
        ->and((float) $cash->transfer)->toBe(20.0)
        ->and((int) $cash->count)->toBe(4);
    expect((float) $rows['defisit']->get($f['event']->id)->total)->toEqualWithDelta(10.33, 0.000001);
    expect(BudgetPhaseCalculator::getTotalCashInForEvents([$f['event']->id])['total'])->toEqualWithDelta(240.12, 0.000001);
    expect(BudgetPhaseCalculator::getCashFlowBreakdownByEvent([999999])['cash_in'])->toBeEmpty();
});

test('budget modal response contains its real partial without rebuilding cards and preserves unit access', function (string $role) {
    $f = budgetSyncFixture($role);
    Model::withoutEvents(fn () => Model::unguarded(function () use ($f) {
        $pencairan = PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id,
            'id_tgl_frekuensi' => $f['freq']->id, 'jenis_pencairan_anggaran' => 'Transfer',
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            'total_pencairan' => 100, 'total_amount' => 100,
        ]);
        RincianItemPencairanAnggaran::create([
            'id_pencairan_anggaran' => $pencairan->id, 'id_anggaran' => $f['lines']['spp']->id,
            'jumlah_pengajuan' => 100,
        ]);
    }));
    $this->actingAs($f['user']);
    BudgetModalPerformanceProbe::$statBuilds = 0;
    $component = \Livewire\Livewire::test(BudgetModalPerformanceProbe::class, ['pageFilters' => [
        'tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all',
    ]])->assertSuccessful();
    $builds = BudgetModalPerformanceProbe::$statBuilds;
    $component->call('mountAction', 'viewBudgetDetail', ['key' => 'preparation', 'heading' => 'Preparation Query Audit'])
        ->assertSuccessful()->assertSet('mountedActions.0.arguments.key', 'preparation');
    $partial = implode('', $component->effects['partials'] ?? []);
    expect($partial)->toContain('Preparation Query Audit')
        ->and(BudgetModalPerformanceProbe::$statBuilds)->toBe($builds);
    if ($role === 'SUPER_ADMIN') {
        expect($partial)->toContain($f['event']->nama_kegiatan);
    } else {
        expect($partial)->not->toContain($f['event']->nama_kegiatan);
    }
    $component->call('unmountAction');
    $builds = BudgetModalPerformanceProbe::$statBuilds;
    $component->call('mountAction', 'viewBudgetDetail', ['key' => 'design', 'heading' => 'Design Query Audit'])->assertSuccessful();
    expect(implode('', $component->effects['partials'] ?? []))->toContain('Design Query Audit')
        ->and(BudgetModalPerformanceProbe::$statBuilds)->toBe($builds);
})->with([['SUPER_ADMIN'], ['KEPALA_UNIT']]);


test('inactive event planning is separated consistently from dashboard and official outputs', function () {
    $f = budgetSyncFixture('KEUANGAN');
    $this->actingAs($f['user']);
    \Illuminate\Support\Facades\DB::table('tanggal_pelaksanaan_kegiatan')->where('id', $f['event']->id)->update(['is_active' => 0]);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'show_all', 'only_approved_plh' => true];
    $domain = ['tahun_pelajaran' => $f['tp']->id, 'exclude_bos' => false, 'exclude_investasi' => false, 'status_approval' => StatusApproval::DIAPPROVE_PLH->value];
    $widget = new BudgetStatsOverview;
    $widget->pageFilters = $filters;
    $stats = (new \ReflectionMethod($widget, 'getStats'))->invoke($widget);
    expect($stats[1]->getValue())->toBe('Rp 0')->and($stats[1]->getDescription())->toContain('Event nonaktif tidak dihitung')
        ->and($stats[0]->getValue())->toBe(FormatAngkaJadiMataUang::rupiah(3000.66666));
    $summary = \App\Utils\Budget\BudgetReconciliation::summarize($domain);
    expect($summary['planning']['total'])->toBe(0.0)
        ->and($summary['planning_excluded']['total'])->toEqualWithDelta(3000.66666, 0.000001)
        ->and($summary['planning_excluded']['event_count'])->toBe(1)
        ->and($summary['planning_excluded']['events'][0]['budget_line_ids'])->toHaveCount(2);
    expect(BudgetPhaseCalculator::getPlanningBudget($f['event'], false))->toBe(0.0)
        ->and((float) \App\Utils\Budget\BudgetStat::getBudgetPhasesPerCategory($domain)->sum('perencanaan'))->toBe(0.0);
    $event = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->whereKey($f['event']->id)
        ->addSelect(['computed_planning' => BudgetPhaseCalculator::getPlanningBudgetSubquery(false)])->firstOrFail();
    expect((float) $event->computed_planning)->toBe(0.0);
    $html = view('filament.widgets.anggaran.budget-reconciliation', ['summary' => $summary, 'scope' => 'Approved Executive Director'])->render();
    expect($html)->toContain('event Non Active')->toContain('tabel Event Nonaktif')->not->toContain('Event Rekonsiliasi')->toContain('Rp 3.000,67');
    $params = ['tahun_ajaran' => $f['tp']->id, 'budget_filter' => 'show_all', 'status_approval' => StatusApproval::DIAPPROVE_PLH->value, 'budget_phase' => 'planning'];
    $preview = $this->get(route('program-kerja.cetak-rekap', $params))->assertOk();
    expect($preview->viewData('subTotalSemuaProject'))->toBe(0.0)
        ->and($preview->viewData('budgetReconciliation')['planning_excluded']['total'])->toEqualWithDelta(3000.66666, 0.000001);
    $data = $preview->baseResponse->getOriginalContent()->getData();
    $excel = \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapProgramKerjaExport($data), \Maatwebsite\Excel\Excel::XLSX);
    $dir = storage_path('framework/testing/dashboard-preparation');
    if (!is_dir($dir)) { mkdir($dir, 0777, true); }
    file_put_contents($dir.'/inactive-planning.xlsx', $excel);
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($dir.'/inactive-planning.xlsx')->getActiveSheet();
    expect(json_encode($sheet->toArray()))->toContain('Planning berjalan tidak menghitung event Non Active')->toContain('Event Rekonsiliasi');
    $pdf = $this->get(route('program-kerja.cetak-rekap', $params + ['cetak' => 'pdf']))->assertOk()->getContent();
    expect($pdf)->toStartWith('%PDF-');
    file_put_contents($dir.'/inactive-planning.pdf', $pdf);
});


test('inactive planning history follows source proposal and unit filters without granting cross-unit access', function () {
    $f = budgetSyncFixture('SUPER_ADMIN');
    $this->actingAs($f['user']);
    \Illuminate\Support\Facades\DB::table('tanggal_pelaksanaan_kegiatan')->where('id', $f['event']->id)->update(['is_active' => 0]);
    $base = ['tahun_pelajaran' => $f['tp']->id, 'exclude_investasi' => false];
    foreach ([[false, false, 3000.66666], [true, false, 1000.12345], [false, true, 2000.54321]] as [$excludeBos, $onlyBos, $expected]) {
        $summary = \App\Utils\Budget\BudgetReconciliation::summarize($base + ['exclude_bos' => $excludeBos, 'only_bos' => $onlyBos]);
        expect($summary['planning']['total'])->toBe(0.0)
            ->and($summary['planning_excluded']['total'])->toEqualWithDelta($expected, 0.000001);
    }
    $strict = $base + ['exclude_bos' => false, 'strict_planning' => true];
    expect(\App\Utils\Budget\BudgetReconciliation::summarize($strict)['planning_excluded']['total'])->toBe(0.0);
    \Illuminate\Support\Facades\DB::table('approval_proposal')->insert(['id_program_kerja' => $f['pk']->id, 'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'status_approved' => 1]);
    expect(\App\Utils\Budget\BudgetReconciliation::summarize($strict)['planning_excluded']['total'])->toEqualWithDelta(3000.66666, 0.000001);
    session(['simulated_role' => 'KEPALA_UNIT', 'simulated_org_id' => $f['otherOrg']->id]);
    expect(\App\Utils\Budget\BudgetReconciliation::summarize($base + ['exclude_bos' => false])['planning_excluded']['event_count'])->toBe(0);
    session(['simulated_org_id' => $f['org']->id]);
    expect(\App\Utils\Budget\BudgetReconciliation::summarize($base + ['exclude_bos' => false])['planning_excluded']['event_count'])->toBe(1);
});


test('the actual project Planning column excludes inactive events with loaded and unloaded budget relations', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    \Illuminate\Support\Facades\DB::table('tanggal_pelaksanaan_kegiatan')->where('id', $f['event']->id)->update(['is_active' => 0]);
    $page = new class extends \App\Filament\Resources\ProgramKerjas\Pages\ListProgramKerjas {
        use FiltersReconciliationProjects;
    };
    $page->selectedProjectIds = [$f['pk']->id];
    $page->bootedInteractsWithTable();
    $table = $page->getTable();
    $f['pk']->load('anggaranProgramKerja');
    expect($table->getColumn('anggaran_project')->record($f['pk'])->getState()->toHtml())->toContain('Rp 0')->not->toContain('Rp 3.000,67');
    $f['pk']->unsetRelation('anggaranProgramKerja');
    expect(\App\Utils\Budget\DisplayBudgetProjectHelper::make($f['pk'])->toHtml())->toContain('Rp 0');
    expect((float) \Illuminate\Support\Facades\DB::table('anggaran_program_kerja')->where('id_program_kerja', $f['pk']->id)->sum('total_budget_line'))->toEqualWithDelta(3000.66666, 0.000001);
});


test('inactive history widget renders actual scoped records and opens the original source modal', function () {
    $f = budgetSyncFixture('SUPER_ADMIN');
    $this->actingAs($f['user']);
    \Illuminate\Support\Facades\DB::table('tanggal_pelaksanaan_kegiatan')->where('id', $f['event']->id)->update(['is_active' => 0]);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'show_all', 'only_approved_plh' => true];
    $component = \Livewire\Livewire::withoutLazyLoading()->test(\App\Filament\Widgets\Anggaran\InactiveBudgetEvents::class, ['pageFilters' => $filters])
        ->assertSuccessful()->assertSee('Event Rekonsiliasi')->assertSee('Project Rekonsiliasi')->assertSee('Rp 3.000,67')->assertSee('Rincian Anggaran');
    $component->mountTableAction('inactive_sources', 'event:'.$f['event']->id);
    $action = $component->instance()->getMountedAction();
    expect($action->getRecord()['event_id'])->toBe($f['event']->id);
    $modal = $action->getModalContent()->render();
    expect($modal)->toContain('tidak masuk Planning berjalan')->toContain('Item spp')->toContain('Item bos')->toContain('Rp 3.000,67');
    session(['simulated_role' => 'KEPALA_UNIT', 'simulated_org_id' => $f['otherOrg']->id]);
    $other = new \App\Filament\Widgets\Anggaran\InactiveBudgetEvents;
    $other->pageFilters = $filters;
    expect($other->history()['rows'])->toBe([]);
});
