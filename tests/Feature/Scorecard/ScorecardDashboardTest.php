<?php

namespace Tests\Feature\Scorecard;

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Filament\Widgets\Scorecard\ScorecardStatsWidget;
use App\Utils\Scorecard\ScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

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
            $table->integer('status_perencanaan')->nullable();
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
            $table->string('nama_item_anggaran')->nullable();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->double('total_budget_line')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('slug')->nullable();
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

    if (!Schema::hasTable('program_kerja_investasis')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value);
            $table->double('total_pencairan')->default(0);
            $table->double('nominal')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggaran')) {
        Schema::create('pengajuan_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->double('nominal')->default(0);
            $table->integer('status_approval')->default(0);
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
            $table->double('total')->default(0);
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

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('honorable_type')->nullable();
            $table->string('nama_employee')->nullable();
            $table->integer('bulan')->nullable();
            $table->double('total_amount')->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });
    }
});

it('mounts ScorecardStatsWidget and renders stats successfully for Super Admin', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create(['name' => 'Admin User', 'email' => 'admin@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $this->actingAs($user);

    $component = Livewire::test(ScorecardStatsWidget::class);
    $component->assertSuccessful();
});

it('has viewScorecardDetail action defined on ScorecardStatsWidget', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create(['name' => 'Admin User', 'email' => 'admin2@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $this->actingAs($user);

    $component = Livewire::test(ScorecardStatsWidget::class);
    $component->assertActionExists('viewScorecardDetail');
});

it('isolates multi-tenant data in ScorecardDetailHelper for unit restricted roles', function () {
    $org1 = Organization::create(['nama_organization' => 'Unit SD']);
    $org2 = Organization::create(['nama_organization' => 'Unit SMP']);

    Role::findOrCreate('KEPALA_UNIT');
    $user = User::create(['name' => 'Kepala Unit SD', 'email' => 'ku_sd@example.com']);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org1->id);
    $this->actingAs($user);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker SD Khusus',
        'id_organization' => $org1->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker SMP Rahasia',
        'id_organization' => $org2->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $data = ScorecardDetailHelper::getDetailData('total_project');

    // Unit SD should only see Proker SD Khusus
    expect($data['items'])->toHaveCount(1);
    expect($data['items'][0]['nama'])->toBe('Proker SD Khusus');
});
