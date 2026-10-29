<?php

namespace Tests\Feature\Scorecard;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Widgets\Anggaran\BudgetStatsOverview;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalLpj;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\RincianHonor;
use App\Models\SumberDana;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Models\User;
use App\Utils\Budget\BudgetStat;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

beforeEach(function () {
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->boolean('status_approved')->default(0);
    });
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
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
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
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('honorable_type')->nullable();
            $table->string('nama_employee')->nullable();
            $table->string('unit')->nullable();
            $table->string('kegiatan')->nullable();
            $table->double('fee', 15, 2)->default(0);
            $table->boolean('transport')->default(0);
            $table->double('total_amount')->default(0);
            $table->integer('bulan')->nullable();
            $table->integer('tahun')->nullable();
            $table->string('source')->nullable();
            $table->date('tanggal')->nullable();
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });
    } else {
        if (!Schema::hasColumn('pengajuan_honors', 'id_organization')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                $table->unsignedBigInteger('id_organization')->nullable();
            });
        }
        if (!Schema::hasColumn('pengajuan_honors', 'source')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                $table->string('source')->nullable();
            });
        }
        if (!Schema::hasColumn('pengajuan_honors', 'unit')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                $table->string('unit')->nullable();
            });
        }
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
            $table->string('unit')->nullable();
            $table->string('ekstrakurikuler')->nullable();
            $table->string('guru_pendukung_api')->nullable();
            $table->string('nama_program_api')->nullable();
            $table->string('link_absensi')->nullable();
            $table->string('monitoring_id')->nullable();
            $table->string('api_approval_status')->nullable();
            $table->text('catatan_reject_api')->nullable();
            $table->string('jenis_pelatih')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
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

    if (!Schema::hasTable('program_kerja_investasis')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }
});

it('mounts BudgetStatsOverview widget and renders stats successfully for Super Admin', function () {
    Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Admin User', 'email' => 'admin_budget@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $this->actingAs($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $component = Livewire::test(BudgetStatsOverview::class, [
        'activeTab' => '-1',
        'tahunPelajaranId' => $tp->id,
        'organizationId' => null,
        'budgetFilter' => 'exclude_all',
    ]);
    $component->assertSuccessful();
});

it('has viewBudgetDetail action defined on BudgetStatsOverview', function () {
    Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Admin User', 'email' => 'admin_budget2@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $this->actingAs($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $component = Livewire::test(BudgetStatsOverview::class, [
        'activeTab' => '-1',
        'tahunPelajaranId' => $tp->id,
        'organizationId' => null,
        'budgetFilter' => 'exclude_all',
    ]);
    $component->assertActionExists('viewBudgetDetail');
});

it('isolates multi-tenant data in BudgetScorecardDetailHelper for unit restricted roles', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org1 = Organization::create(['nama_organization' => 'Unit SD']);
    $org2 = Organization::create(['nama_organization' => 'Unit SMP']);

    $cat = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Konsumsi']);
    $item = ItemAnggaran::create(['kategori_item_anggaran_id' => $cat->id, 'nama_item_anggaran' => 'Snack Rapat']);
    $sumber = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    $role = Role::create(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Kepala Unit SD', 'email' => 'ku_sd_budget@example.com']);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org1->id);
    $this->actingAs($user);

    $proker1 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker SD Terbuka',
        'id_organization' => $org1->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event1 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker1->id,
        'nama_kegiatan' => 'Kegiatan SD 1',
        'tanggal_mulai_kegiatan' => '2026-09-10',
        'tanggal_selesai_kegiatan' => '2026-09-11',
        'frekuensi' => 0,
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker1->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event1->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $sumber->id,
        'q1_kuantitas' => 10,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 20000,
        'total_budget_line' => 200000,
    ]);

    $proker2 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker SMP Rahasia',
        'id_organization' => $org2->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event2 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker2->id,
        'nama_kegiatan' => 'Kegiatan SMP 1',
        'tanggal_mulai_kegiatan' => '2026-09-10',
        'tanggal_selesai_kegiatan' => '2026-09-11',
        'frekuensi' => 0,
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker2->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event2->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $sumber->id,
        'q1_kuantitas' => 50,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 20000,
        'total_budget_line' => 1000000,
    ]);

    $data = BudgetScorecardDetailHelper::getDetailData('planning', [
        'id_organization' => $org1->id,
        'id_tahun_pelajaran' => $tp->id,
        'budget_filter' => 'exclude_all',
    ]);

    // Unit SD should only see Kegiatan SD 1
    expect($data['items'])->toHaveCount(1);
    expect($data['items'][0]['nama'])->toBe('Kegiatan SD 1');
    expect($data['items'][0]['unit'])->toBe('Unit SD');
});

it('isolates honor and budget percentages in ScorecardCalculator and ScorecardDetailHelper for unit restricted roles and simulation', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org1 = Organization::create(['nama_organization' => 'Unit SD']);
    $org2 = Organization::create(['nama_organization' => 'Unit SMP']);

    $cat = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Honorarium Kegiatan']);
    $item = ItemAnggaran::create(['kategori_item_anggaran_id' => $cat->id, 'nama_item_anggaran' => 'Honor Ekskur']);
    $sumber = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    // Proker SD: Planning 1,000,000
    $proker1 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker SD Ekskur',
        'id_organization' => $org1->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event1 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker1->id,
        'nama_kegiatan' => 'Ekskur SD',
        'tanggal_mulai_kegiatan' => '2026-09-10',
        'tanggal_selesai_kegiatan' => '2026-09-11',
        'frekuensi' => 0,
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker1->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event1->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $sumber->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 1000000,
        'total_budget_line' => 1000000,
    ]);

    // Honor Ekskur SD: 500,000 (Approved Finance)
    $honor1 = \App\Models\HonorEkskur::create([
        'id_program_kerja' => $proker1->id,
        'id_organization' => $org1->id,
        'bulan' => '9',
        'fee' => 500000,
    ]);
    $honor1->pengajuanHonor()->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        'total_amount' => 500000,
        'fee' => 500000,
    ]);

    // Proker SMP: Planning 2,000,000
    $proker2 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker SMP Ekskur',
        'id_organization' => $org2->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event2 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker2->id,
        'nama_kegiatan' => 'Ekskur SMP',
        'tanggal_mulai_kegiatan' => '2026-09-10',
        'tanggal_selesai_kegiatan' => '2026-09-11',
        'frekuensi' => 0,
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker2->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event2->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $sumber->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 2000000,
        'total_budget_line' => 2000000,
    ]);

    // Honor Ekskur SMP: 1,500,000 (Approved Finance)
    $honor2 = \App\Models\HonorEkskur::create([
        'id_program_kerja' => $proker2->id,
        'id_organization' => $org2->id,
        'bulan' => '9',
        'fee' => 1500000,
    ]);
    $honor2->pengajuanHonor()->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        'total_amount' => 1500000,
        'fee' => 1500000,
    ]);

    // Case A: Kepala Unit SD
    $role = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $userSD = User::create(['name' => 'Kepala Unit SD Scorecard', 'email' => 'ku_sd_sc@example.com']);
    $userSD->assignRole('KEPALA_UNIT');
    $userSD->organizations()->attach($org1->id);
    $this->actingAs($userSD);

    // Scorecard Stats: Persiapan (500k) / Planning (1M) = 50.0%
    $stats = \App\Utils\Scorecard\ScorecardCalculator::getScorecardStats();
    expect($stats['budget_pelaksanaan_pct'])->toBe(50.0);
    expect($stats['budget_pelaporan_pct'])->toBe(50.0);

    // Scorecard Detail Helper: Honorarium Kegiatan should be 500,000 for SD, not 2,000,000
    $detailData = \App\Utils\Scorecard\ScorecardDetailHelper::getDetailData('budget_pelaksanaan');
    $catDetail = collect($detailData['categories'])->firstWhere('name', 'Honorarium Kegiatan');
    expect($catDetail)->not->toBeNull();
    expect($catDetail['persiapan'])->toBe('Rp 500.000');

    // Case B: Super Admin simulating Unit SMP
    $adminRole = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $admin = User::create(['name' => 'Super Admin Sim', 'email' => 'admin_sim_sc@example.com']);
    $admin->assignRole('SUPER_ADMIN');
    session(['simulated_org_id' => $org2->id]);
    $this->actingAs($admin);

    // Simulating Unit SMP: Persiapan (1.5M) / Planning (2M) = 75.0%
    $adminStats = \App\Utils\Scorecard\ScorecardCalculator::getScorecardStats();
    expect($adminStats['budget_pelaksanaan_pct'])->toBe(75.0);
    expect($adminStats['budget_pelaporan_pct'])->toBe(75.0);

    session()->forget('simulated_org_id');
});

it('isolates Total Dana Dicairkan and Total Honor in BudgetStatsOverview for Kepala Unit and simulated roles', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org1 = Organization::create(['nama_organization' => 'Unit SD']);
    $org2 = Organization::create(['nama_organization' => 'Unit SMP']);

    $cat = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Honorarium Kegiatan']);
    $item = ItemAnggaran::create(['kategori_item_anggaran_id' => $cat->id, 'nama_item_anggaran' => 'Honor Ekskur']);
    $sumber = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    $proker1 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker SD 2',
        'id_organization' => $org1->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $honor1 = \App\Models\HonorEkskur::create([
        'id_program_kerja' => $proker1->id,
        'id_organization' => $org1->id,
        'bulan' => '9',
        'fee' => 300000,
    ]);
    $honor1->pengajuanHonor()->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        'total_amount' => 300000,
        'fee' => 300000,
    ]);

    $proker2 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker SMP 2',
        'id_organization' => $org2->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $honor2 = \App\Models\HonorEkskur::create([
        'id_program_kerja' => $proker2->id,
        'id_organization' => $org2->id,
        'bulan' => '9',
        'fee' => 700000,
    ]);
    $honor2->pengajuanHonor()->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        'total_amount' => 700000,
        'fee' => 700000,
    ]);

    // Test with Kepala Unit SD with blank organization_id filter (simulating DashboardAnggaran default)
    $role = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $userSD = User::create(['name' => 'KU SD Test Overview', 'email' => 'ku_sd_ov@example.com']);
    $userSD->assignRole('KEPALA_UNIT');
    $userSD->organizations()->attach($org1->id);
    $this->actingAs($userSD);

    $detailPrep = BudgetScorecardDetailHelper::getDetailData('preparation', [
        'organization_id' => '', // blank string from form
        'tahun_pelajaran' => $tp->id,
        'budget_filter' => 'exclude_all',
    ]);

    expect($detailPrep['badge'])->toBe('Rp 300.000');
    expect($detailPrep['summary'][0]['value'])->toBe('Rp 300.000'); // Total Dana Dicairkan
    expect($detailPrep['summary'][2]['value'])->toBe('Rp 300.000'); // Honorarium Disetujui
});

it('uses the same approved honor submission total in preparation and reporting modals', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit Honor Konsisten']);

    $admin = User::create(['name' => 'Admin Honor Konsisten', 'email' => 'admin_honor_konsisten@example.com']);
    $admin->assignRole(Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']));
    $this->actingAs($admin);

    $catHonor = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Honorarium Kegiatan']);
    $catOps = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Konsumsi Test']);
    $itemHonor = ItemAnggaran::create(['kategori_item_anggaran_id' => $catHonor->id, 'nama_item_anggaran' => 'Honor Event']);
    $itemOps = ItemAnggaran::create(['kategori_item_anggaran_id' => $catOps->id, 'nama_item_anggaran' => 'Konsumsi Event']);
    $sumber = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Honor Konsisten',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Honor Konsisten',
        'tanggal_mulai_kegiatan' => '2026-10-10',
        'tanggal_selesai_kegiatan' => '2026-10-11',
        'frekuensi' => 0,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-10-10',
        'tanggal_selesai' => '2026-10-11',
    ]);

    $lineHonor = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $itemHonor->id,
        'id_sumber_dana' => $sumber->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 500000,
        'total_budget_line' => 500000,
    ]);

    $lineOps = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $itemOps->id,
        'id_sumber_dana' => $sumber->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 500000,
        'total_budget_line' => 500000,
    ]);

    $honor = HonorNonEkskur::create([
        'id_anggaran_program_kerja' => $lineHonor->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'jumlah_honor' => 500000,
    ]);

    $honor->pengajuanHonor()->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        'total_amount' => 500000,
        'fee' => 500000,
    ]);

    // Pencairan hanya pada line operasional; tidak ada realisasi LPJ honor.
    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
        'total_pencairan' => 400000,
        'total_amount' => 400000,
    ]);

    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $lineOps->id,
        'jumlah_pengajuan' => 400000,
    ]);

    $filters = [
        'organization_id' => $org->id,
        'tahun_pelajaran' => $tp->id,
        'budget_filter' => 'exclude_all',
    ];

    $preparation = BudgetScorecardDetailHelper::getDetailData('preparation', $filters);
    $reporting = BudgetScorecardDetailHelper::getDetailData('reporting', $filters);

    expect($preparation['summary'][2]['label'])->toBe('Pengajuan Honor (selain ditolak Finance)')
        ->and($reporting['summary'][2]['label'])->toBe('Pengajuan Honor (Approved Finance)')
        ->and($preparation['summary'][2]['value'])->toBe('Rp 500.000')
        ->and($reporting['summary'][2]['value'])->toBe('Rp 500.000')
        ->and($preparation['summary'][2]['value'])->toBe($reporting['summary'][2]['value']);

    $honorUrl = $preparation['summary'][2]['url'] ?? null;
    expect($honorUrl)->not->toBeNull()
        ->and($reporting['summary'][2]['url'] ?? null)->toContain('status=approved_finance')
        ->and($preparation['secondary_cta_url'] ?? null)->toBe($honorUrl)
        ->and($reporting['secondary_cta_url'] ?? null)->toContain('status=approved_finance')
        ->and($honorUrl)->toContain('/honor/cetak-rekap');

    parse_str((string) parse_url($honorUrl, PHP_URL_QUERY), $honorQuery);

    expect($honorQuery)->toMatchArray([
        'format' => 'per-kegiatan',
        'organization' => (string) $org->id,
        'bulan' => 'all',
        'status' => 'not_rejected_finance',
        'in_out' => 'all',
        'source' => 'all',
    ]);
});

it('includes finance-approved honor ekskur in scorecard honor totals when honor_ekskurs table is absent', function () {
    // Simulasikan skema produksi: model HonorEkskur memakai tabel `honor`, bukan `honor_ekskurs`.
    Schema::dropIfExists('honor_ekskurs');

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit Ekskur Regression']);

    $admin = User::create(['name' => 'Admin Ekskur Regression', 'email' => 'admin_ekskur_regression@example.com']);
    $admin->assignRole(Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']));
    $this->actingAs($admin);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Ekskur Regression',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $honor = HonorEkskur::create([
        'id_program_kerja' => $proker->id,
        'id_organization' => $org->id,
        'bulan' => '9',
        'fee' => 800000,
        'ekstrakurikuler' => 'Ekskur Regression',
        'unit' => 'Unit Ekskur Regression',
    ]);

    $honor->pengajuanHonor()->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        'total_amount' => 800000,
        'fee' => 800000,
    ]);

    $filters = [
        'organization_id' => $org->id,
        'tahun_pelajaran' => $tp->id,
        'budget_filter' => 'exclude_all',
    ];

    $resolved = BudgetStat::getResolvedHonorEkskurs($filters);
    expect($resolved)->toHaveCount(1)
        ->and((float) $resolved->sum('calculated_amount'))->toBe(800000.0);

    expect(BudgetStat::getHonorSubmissionsTotal($filters))->toBe(800000.0);

    $preparation = BudgetScorecardDetailHelper::getDetailData('preparation', $filters);
    $reporting = BudgetScorecardDetailHelper::getDetailData('reporting', $filters);

    expect($preparation['summary'][2]['value'])->toBe('Rp 800.000')
        ->and($reporting['summary'][2]['value'])->toBe('Rp 800.000');
});

it('renders budget modal blade view with total unit data and replaces recent project tables for all keys', function (string $key) {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit Test Modal SMA']);
    $admin = User::create(['name' => 'Admin Modal Test', 'email' => 'admin_modal@example.com']);
    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $admin->assignRole($role);
    $this->actingAs($admin);

    $cat = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Konsumsi Test']);
    $item = ItemAnggaran::create(['kategori_item_anggaran_id' => $cat->id, 'nama_item_anggaran' => 'Makan Test']);
    $sumber = SumberDana::create(['nama' => 'SPP', 'nama_sumber_dana' => 'SPP', 'slug' => 'spp']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Modal Test',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Modal Test',
        'tanggal_mulai_kegiatan' => '2026-10-10',
        'tanggal_selesai_kegiatan' => '2026-10-11',
        'frekuensi' => 0,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-10-10',
        'tanggal_selesai' => '2026-10-11',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $sumber->id,
        'q1_kuantitas' => 10,
        'harga_satuan' => 10000,
        'total_budget_line' => 100000,
    ]);

    UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tgl_event' => $event->id,
        'id_item_anggaran' => $item->id,
        'id_sumber_dana' => $sumber->id,
        'q1_kuantitas' => 10,
        'harga_satuan' => 12000,
        'total_budget_line' => 120000,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
        'total_pencairan' => 80000,
        'total_amount' => 80000,
    ]);

    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_item_anggaran' => $item->id,
        'total' => 70000,
    ]);

    ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq->id,
        'id_pengajuan_pencairan_anggaran' => $pencairan->id,
        'jumlah_yang_dikembalikan' => 10000,
        'jenis_pengembalian' => JenisPengembalian::CASH->value,
    ]);

    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq->id,
        'id_pengajuan_pencairan_anggaran' => $pencairan->id,
        'jumlah_defisit' => 5000,
        'jenis_pembayaran' => JenisPengembalian::TRANSFER->value,
    ]);

    $data = BudgetScorecardDetailHelper::getDetailData($key, [
        'tahun_pelajaran' => $tp->id,
        'budget_filter' => 'exclude_all',
    ]);

    $rendered = view('filament.widgets.anggaran.budget-scorecard-detail-modal', ['data' => $data])->render();

    // Verify modal renders with subtitle without errors
    expect($rendered)->toContain($data['subtitle']);

    // Kartu honorarium pada Preparation/Reporting harus dapat diklik ke Rekap Honor.
    if (in_array($key, ['preparation', 'reporting'], true)) {
        expect($data['secondary_cta_url'] ?? null)->not->toBeNull()
            ->and($data['summary'][2]['url'] ?? null)->toBe($data['secondary_cta_url'])
            ->and($rendered)->toContain('honor/cetak-rekap')
            ->and($rendered)->toContain($key === 'preparation' ? 'Buka Rekap Honor (selain ditolak Finance)' : 'Buka Rekap Honor (Approved Finance)')
            ->and($rendered)->toContain('Buka Rekap Honor');
    }

    // Verify total unit tables are present
    expect($rendered)->toContain('Unit / Organisasi')
        ->and($rendered)->toContain('Unit Test Modal SMA');

    // Verify old recent projects tables do NOT exist in the view
    expect($rendered)->not->toContain('10 Pencairan Anggaran Disetujui Terbaru');
    expect($rendered)->not->toContain('10 Realisasi LPJ Disetujui Terbaru');
    expect($rendered)->not->toContain('Daftar Transaksi Pengembalian Sisa Dana (Cash In)');
    expect($rendered)->not->toContain('Daftar Transaksi Penggantian Defisit LPJ');
})->with([
    'design',
    'planning',
    'preparation',
    'reporting',
    'cash_in',
    'defisit',
    'sisa',
]);

it('renders budget scorecard modal without error when string organization_id is passed', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => 1]);
    $org = Organization::create(['nama_organization' => 'Unit String Filter Test']);

    foreach (['design', 'planning', 'preparation', 'reporting', 'cash_in', 'defisit', 'sisa'] as $metricKey) {
        // String organization ID (e.g. from Filament Select component)
        $dataString = BudgetScorecardDetailHelper::getDetailData($metricKey, [
            'organization_id' => (string) $org->id,
            'tahun_pelajaran' => (string) $tp->id,
            'budget_filter' => 'exclude_all',
        ]);
        $rendered = view('filament.widgets.anggaran.budget-scorecard-detail-modal', ['data' => $dataString])->render();
        expect($rendered)->not->toBeEmpty();

        // 'all' organization ID
        $dataAll = BudgetScorecardDetailHelper::getDetailData($metricKey, [
            'organization_id' => 'all',
            'tahun_pelajaran' => 'all',
            'budget_filter' => 'exclude_all',
        ]);
        $renderedAll = view('filament.widgets.anggaran.budget-scorecard-detail-modal', ['data' => $dataAll])->render();
        expect($renderedAll)->not->toBeEmpty();
    }
});


