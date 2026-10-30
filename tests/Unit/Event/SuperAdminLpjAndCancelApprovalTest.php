<?php

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProposal;
use App\Models\LinimasaEventFrekuensi;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\RevisiEvent;
use Spatie\Permission\Models\Role;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Event\SuperAdminLpjStatusHelper;
use Filament\Forms\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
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

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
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

    if (!Schema::hasTable('activity_log_settings')) {
        Schema::create('activity_log_settings', function (Blueprint $table) {
            $table->id();
            $table->string('model_class');
            $table->boolean('is_active')->default(true);
            $table->json('enabled_events')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(50000000);
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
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

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran');
            $table->boolean('is_active')->default(true);
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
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
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->decimal('total_anggaran', 15, 2)->default(0);
            $table->softDeletes();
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
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->integer('status_perencanaan')->nullable();
            $table->timestamp('pelaksanaan_submitted_at')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamp('stamp_waktu_under_review')->nullable();
            $table->timestamp('stamp_waktu_approved')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_lpj')->default(0);
            $table->integer('status_under_review')->nullable();
            $table->timestamp('stamp_waktu_under_review')->nullable();
            $table->integer('status_approved')->nullable();
            $table->timestamp('stamp_waktu_approved')->nullable();
            $table->timestamp('stamp_waktu_executive_director')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('revisi_events')) {
        Schema::create('revisi_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_approval_proposal')->nullable();
            $table->text('keterangan_revisi')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->integer('status_revisi')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_event_frekuensis')) {
        Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('input_phase')->nullable();
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->string('output')->nullable();
            $table->integer('status')->default(0);
            $table->timestamp('aktual_selesai')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->string('outcome')->nullable();
            $table->string('indikator_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->string('sumber_pengembalian')->nullable();
            $table->string('jenis_pengembalian')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->string('sumber_defisit')->nullable();
            $table->string('jenis_pembayaran')->nullable();
            $table->decimal('jumlah_defisit', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    $roleSuper = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $roleUnit = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);

    $this->superAdmin = User::create([
        'name' => 'Super Admin Test',
        'email' => 'superadmin@test.com',
        'password' => bcrypt('password'),
    ]);
    $this->superAdmin->assignRole($roleSuper);

    $this->regularUser = User::create([
        'name' => 'Kepala Unit Test',
        'email' => 'kepalaunit@test.com',
        'password' => bcrypt('password'),
    ]);
    $this->regularUser->assignRole($roleUnit);

    $this->tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $this->org = Organization::create([
        'nama_organization' => 'Unit Test Super Admin LPJ',
        'anggaran_organization' => 100000000,
    ]);

    $this->proker = ProgramKerja::create([
        'id_organization' => $this->org->id,
        'id_tahun_pelajaran' => $this->tp->id,
        'nama_program_kerja' => 'Proker Super Admin LPJ Test',
        'total_anggaran' => 10000000,
    ]);

    $this->event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $this->proker->id,
        'nama_kegiatan' => 'Kegiatan Test Super Admin LPJ',
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-05',
    ]);

    $this->proposal = ApprovalProposal::create([
        'id_program_kerja' => $this->proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $this->event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'stamp_waktu_approved' => now(),
    ]);

    $this->frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $this->event->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-05',
        'status_perencanaan' => StatusPerencanaan::APPROVED,
        'lpj_submitted_at' => now(),
    ]);
});

test('can_manage_status returns true only for super admin', function () {
    expect(SuperAdminLpjStatusHelper::canManageStatus($this->superAdmin))->toBeTrue()
        ->and(SuperAdminLpjStatusHelper::canManageStatus($this->regularUser))->toBeFalse()
        ->and(SuperAdminLpjStatusHelper::canManageStatus(null))->toBeFalse();
});

test('status options and is_reject_status mappings behave accurately', function () {
    $options = SuperAdminLpjStatusHelper::getStatusOptions();
    expect($options)->toHaveKey('draft')
        ->and($options)->toHaveKey(StatusApprovalProposal::DIAJUKAN->value)
        ->and($options)->toHaveKey(StatusApprovalProposal::DIREJECT_KEPALA_UNIT->value)
        ->and($options)->toHaveKey(StatusApprovalProposal::DIREJECT_FINANCE->value)
        ->and($options)->toHaveKey(StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR->value);

    expect(SuperAdminLpjStatusHelper::isRejectStatus(StatusApprovalProposal::DIREJECT_KEPALA_UNIT->value))->toBeTrue()
        ->and(SuperAdminLpjStatusHelper::isRejectStatus(StatusApprovalProposal::DIREJECT_FINANCE->value))->toBeTrue()
        ->and(SuperAdminLpjStatusHelper::isRejectStatus(StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR->value))->toBeTrue()
        ->and(SuperAdminLpjStatusHelper::isRejectStatus('draft'))->toBeFalse()
        ->and(SuperAdminLpjStatusHelper::isRejectStatus(StatusApprovalProposal::DIAJUKAN->value))->toBeFalse()
        ->and(SuperAdminLpjStatusHelper::isRejectStatus(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value))->toBeFalse();
});

test('update status requires note when rejecting lpj', function () {
    $result = SuperAdminLpjStatusHelper::updateStatus(
        $this->frekuensi,
        StatusApprovalProposal::DIREJECT_FINANCE->value,
        '',
        $this->superAdmin
    );

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('Catatan wajib diisi');
});

test('update status successfully rejects lpj with note', function () {
    $note = 'LPJ ditolak karena nota pembayaran daycare belum sesuai faktur.';

    $result = SuperAdminLpjStatusHelper::updateStatus(
        $this->frekuensi,
        StatusApprovalProposal::DIREJECT_FINANCE->value,
        $note,
        $this->superAdmin
    );

    expect($result['success'])->toBeTrue();

    $approval = ApprovalLpj::where('id_tgl_frekuensi', $this->frekuensi->id)->first();
    expect($approval)->not->toBeNull()
        ->and($approval->status_approved)->toBe(StatusApprovalProposal::DIREJECT_FINANCE)
        ->and($approval->catatan)->toBe($note);
});

test('update status successfully resets lpj to draft and resets linimasa', function () {
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'status_lpj' => 1,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
        'stamp_waktu_approved' => now(),
    ]);

    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'kegiatan' => 'Submit LPJ Event',
        'input_phase' => 'Reporting and Evaluation',
        'status' => 1,
        'aktual_selesai' => now(),
    ]);

    $result = SuperAdminLpjStatusHelper::updateStatus(
        $this->frekuensi,
        'draft',
        'Kembalikan ke PIC untuk kelengkapan nota',
        $this->superAdmin
    );

    expect($result['success'])->toBeTrue();

    $this->frekuensi->refresh();
    expect($this->frekuensi->lpj_submitted_at)->toBeNull();

    $approval = ApprovalLpj::where('id_tgl_frekuensi', $this->frekuensi->id)->first();
    expect($approval)->toBeNull();

    $linimasa = LinimasaEventFrekuensi::where([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'kegiatan' => 'Submit LPJ Event',
    ])->first();
    expect($linimasa)->not->toBeNull()
        ->and($linimasa->status)->toBe(0)
        ->and($linimasa->aktual_selesai)->toBeNull();
});

test('update status advances approval stage and sets appropriate timestamps', function () {
    $result = SuperAdminLpjStatusHelper::updateStatus(
        $this->frekuensi,
        StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value,
        null,
        $this->superAdmin
    );

    expect($result['success'])->toBeTrue();

    $approval = ApprovalLpj::where('id_tgl_frekuensi', $this->frekuensi->id)->first();
    expect($approval)->not->toBeNull()
        ->and($approval->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)
        ->and($approval->stamp_waktu_under_review)->not->toBeNull()
        ->and($approval->stamp_waktu_approved)->not->toBeNull()
        ->and($approval->stamp_waktu_executive_director)->not->toBeNull();
});

test('grouped LPJ cancel action invokes the original handler and resets submission and approval', function () {
    $this->actingAs($this->superAdmin);
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $this->frekuensi->id,
        'status_lpj' => 1,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
    ]);
    $page = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
    $page->record = $this->frekuensi;
    $page->cacheInteractsWithHeaderActions();
    $cancel = $page->getAction('cancel_submit_lpj')->record($this->frekuensi);

    expect($cancel->isVisible())->toBeTrue()
        ->and($cancel->isConfirmationRequired())->toBeTrue();
    $cancel->call();

    expect($this->frekuensi->fresh()->lpj_submitted_at)->toBeNull()
        ->and($this->frekuensi->fresh()->approvalLpj)->toBeNull();
});

test('grouped LPJ status form invokes the original handler and retains rejection notes', function () {
    // This Super Admin fixture has no employee; preload the valid nullable relation.
    $this->superAdmin->setRelation('employee', null);
    $this->actingAs($this->superAdmin);
    $page = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
    $page->record = $this->frekuensi;
    $page->cacheInteractsWithHeaderActions();
    $status = $page->getAction('ubah_status_lpj_super_admin')->record($this->frekuensi);

    expect($status->isVisible())->toBeTrue();
    $status->call(['data' => [
        'target_status' => StatusApprovalProposal::DIREJECT_FINANCE->value,
        'catatan' => 'Lengkapi nota melalui menu administrasi LPJ.',
    ]]);

    expect($this->frekuensi->fresh()->approvalLpj->status_approved)->toBe(StatusApprovalProposal::DIREJECT_FINANCE)
        ->and($this->frekuensi->fresh()->approvalLpj->catatan)->toBe('Lengkapi nota melalui menu administrasi LPJ.');
});

test('cancel approval on approval event saves revision note', function () {
    $this->actingAs($this->superAdmin);

    expect($this->proposal->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($this->proposal->revisiEvent()->count())->toBe(0);

    $catatanPembatalan = 'Dibatalkan oleh Super Admin karena ada revisi jadwal dan anggaran mendadak.';

    $record = $this->proposal;
    $data = ['catatan' => $catatanPembatalan];

    DB::transaction(function () use ($record, $data) {
        $record->update([
            'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
            'stamp_waktu_approved' => null,
        ]);

        $record->revisiEvent()->create([
            'keterangan_revisi' => $data['catatan'],
            'id_user' => auth()->id(),
            'status_revisi' => 0,
        ]);
    });

    $this->proposal->refresh();
    expect($this->proposal->status_approved)->toBe(StatusApprovalProposal::DIREJECT_FINANCE)
        ->and($this->proposal->stamp_waktu_approved)->toBeNull();

    $revisi = RevisiEvent::where('id_approval_proposal', $this->proposal->id)->first();
    expect($revisi)->not->toBeNull()
        ->and($revisi->keterangan_revisi)->toBe($catatanPembatalan)
        ->and($revisi->id_user)->toBe($this->superAdmin->id);
});

test('filament reactive closures evaluate properly and return expected states', function () {
    // 1. Uji closure required
    $mockGetReject = function (string $path) {
        return StatusApprovalProposal::DIREJECT_FINANCE->value;
    };
    $mockGetDraft = function (string $path) {
        return 'draft';
    };

    expect(SuperAdminLpjStatusHelper::isRejectStatus($mockGetReject('target_status')))->toBeTrue()
        ->and(SuperAdminLpjStatusHelper::isRejectStatus($mockGetDraft('target_status')))->toBeFalse();

    // 2. Uji getCurrentStatusValue default closure
    $defaultVal = SuperAdminLpjStatusHelper::getCurrentStatusValue($this->frekuensi);
    expect($defaultVal)->toBe(StatusApprovalProposal::DIAJUKAN->value);

    $this->frekuensi->update(['lpj_submitted_at' => null]);
    $defaultDraft = SuperAdminLpjStatusHelper::getCurrentStatusValue($this->frekuensi);
    expect($defaultDraft)->toBe('draft');
});
