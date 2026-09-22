<?php

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalProposal;
use App\Models\HonorNonEkskur;
use App\Models\Organization;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RevisiEvent;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Event\EventPlanningHelper;
use App\Utils\Event\SuperAdminEventProposalRollbackHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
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

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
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

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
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
            $table->string('lokasi_kegiatan')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->integer('status_perencanaan')->nullable();
            $table->integer('status_persiapan')->nullable();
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
            $table->integer('status_approved')->nullable();
            $table->timestamp('stamp_diajukan_ke_kepala_unit')->nullable();
            $table->timestamp('stamp_diapprove_kepala_unit')->nullable();
            $table->timestamp('stamp_waktu_under_review')->nullable();
            $table->timestamp('stamp_waktu_approved')->nullable();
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

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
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

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->double('jumlah_pengajuan')->nullable();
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

    if (!Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('kegiatan')->nullable();
            $table->decimal('jumlah_honor', 15, 2)->default(0);
            $table->decimal('total_honor', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('honorable_type')->nullable();
            $table->string('bulan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('unit')->nullable();
            $table->string('kegiatan')->nullable();
            $table->double('fee', 15, 2)->default(0);
            $table->string('source')->nullable();
            $table->date('tanggal')->nullable();
            $table->boolean('transport')->default(0);
            $table->double('total_amount', 15, 2)->default(0);
            $table->string('tahun')->nullable();
            $table->unsignedTinyInteger('status_approval')->default(0);
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
});

test('canRollbackToPerencanaan returns true only for SUPER_ADMIN when proposal is approved and has no disbursement', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Non-Budget Selesai Desain',
    ]);

    $proposal = ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $superAdmin = User::create(['name' => 'Admin', 'email' => 'admin@test.com']);
    $superAdmin->assignRole('SUPER_ADMIN');

    $pic = User::create(['name' => 'PIC User', 'email' => 'pic@test.com']);
    $pic->assignRole('PIC');

    $ku = User::create(['name' => 'Kepala Unit', 'email' => 'ku@test.com']);
    $ku->assignRole('KEPALA_UNIT');

    // 1. Super Admin with DIAPPROVE_KEPALA_UNIT -> TRUE
    expect(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $superAdmin))->toBeTrue();

    // 2. Non-Super-Admin -> FALSE
    expect(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $pic))->toBeFalse()
        ->and(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $ku))->toBeFalse();

    // 3. Super Admin with DIAPPROVE_FINANCE -> TRUE
    $proposal->update(['status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
    $event->refresh();
    expect(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $superAdmin))->toBeTrue();

    // 4. Non-approved proposal (e.g. DIAJUKAN) -> FALSE
    $proposal->update(['status_approved' => StatusApprovalProposal::DIAJUKAN]);
    $event->refresh();
    expect(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $superAdmin))->toBeFalse();
});

test('canRollbackToPerencanaan returns false if event already has active disbursement or honor', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Dengan Pencairan',
    ]);

    ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    $superAdmin = User::create(['name' => 'Admin 2', 'email' => 'admin2@test.com']);
    $superAdmin->assignRole('SUPER_ADMIN');

    // Awalnya true
    expect(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $superAdmin))->toBeTrue();

    // Tambahkan pengajuan pencairan anggaran
    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'total_pencairan' => 1000000,
    ]);

    $event->refresh();
    expect(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $superAdmin))->toBeFalse();

    // Hapus pencairan -> kembali true
    $pencairan->delete();
    $event->refresh();
    expect(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $superAdmin))->toBeTrue();

    // Tambahkan honor -> false
    $honor = HonorNonEkskur::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'kegiatan' => 'Honor Test',
        'jumlah_honor' => 500000,
    ]);
    $event->refresh();
    expect(SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($event, $superAdmin))->toBeFalse();
});

test('rollbackToPerencanaan successfully resets status, creates revision record, and unlocks budget for PIC', function () {
    $proker = ProgramKerja::create([
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Lomba Pramuka',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_perencanaan' => StatusPerencanaan::APPROVED,
        'status_persiapan' => 1,
    ]);

    $proposal = ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $superAdmin = User::create(['name' => 'Admin 3', 'email' => 'admin3@test.com']);
    $superAdmin->assignRole('SUPER_ADMIN');

    $pic = User::create(['name' => 'PIC 3', 'email' => 'pic3@test.com']);
    $pic->assignRole('PIC');

    // Sebelum rollback: proposal ready for persiapan
    expect($proposal->status_approved->isReadyForPersiapan())->toBeTrue();

    // Eksekusi rollback
    $result = SuperAdminEventProposalRollbackHelper::rollbackToPerencanaan(
        $event,
        'Penambahan pos anggaran kegiatan yang sebelumnya tanpa anggaran',
        $superAdmin
    );

    expect($result['success'])->toBeTrue()
        ->and($result['message'])->toContain('Event berhasil dikembalikan ke fase Perencanaan');

    // Cek perubahan data:
    $proposal->refresh();
    $freq->refresh();
    $event->refresh();

    // 1. Status proposal menjadi DIREJECT_KEPALA_UNIT
    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIREJECT_KEPALA_UNIT)
        ->and($proposal->status_approved->isRejected())->toBeTrue()
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeFalse();

    // 2. Status frekuensi di-reset
    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::REJECTED)
        ->and($freq->status_persiapan)->toBeNull();

    // 3. Catatan revisi tersimpan di revisi_event
    $revisi = RevisiEvent::where('id_approval_proposal', $proposal->id)->first();
    expect($revisi)->not->toBeNull()
        ->and($revisi->keterangan_revisi)->toBe('Penambahan pos anggaran kegiatan yang sebelumnya tanpa anggaran')
        ->and($revisi->id_user)->toBe($superAdmin->id);

    // 4. Di sisi PIC: form budget terbuka untuk input baru
    auth()->login($pic);
    expect(EventPlanningHelper::canEdit($event))->toBeTrue();

    // 5. PIC menambahkan pos anggaran baru
    $anggaran = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 2500000,
        'total_budget_line' => 2500000,
    ]);

    expect($event->anggaranProgramKerja()->exists())->toBeTrue()
        ->and((float) $event->anggaranProgramKerja()->sum('total_budget_line'))->toBe(2500000.0);

    // 6. PIC melakukan resubmit proposal
    $proposal->update([
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
        'stamp_diajukan_ke_kepala_unit' => now(),
    ]);

    // 7. Kepala Unit approve: karena sekarang sudah beranggaran, status otomatis ke DIAJUKAN_KE_FINANCE
    $statusKU = StatusApprovalProposal::DIAJUKAN_KE_FINANCE;
    if (!$event->anggaranProgramKerja()->exists()) {
        $statusKU = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
    }
    $proposal->update([
        'status_approved' => $statusKU,
        'stamp_diapprove_kepala_unit' => now(),
    ]);

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN_KE_FINANCE);

    // 8. Finance approve: status menjadi DIAPPROVE_FINANCE dan event kembali sah di Persiapan
    $proposal->update([
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'stamp_waktu_approved' => now(),
    ]);

    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($proposal->status_approved->isReadyForPersiapan())->toBeTrue();
});

test('rollbackToPerencanaan cleans up preparation data and reverts organization baseline if escalated', function () {
    $org = Organization::create([
        'nama_organization' => 'Unit Test Clean',
        'anggaran_organization' => 10000000,
    ]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Dengan Linimasa & Baseline',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_perencanaan' => StatusPerencanaan::APPROVED,
        'status_persiapan' => 1,
        'lokasi_kegiatan' => 'Gedung Serbaguna',
        'nama_sub_kegiatan' => 'Sesi 1',
    ]);

    // Tambahkan anggaran 2.000.000
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 2000000,
    ]);

    // Simulasi proposal yang sempat dieskalasi ke Yayasan (stamp_waktu_under_review ada dan baseline bertambah)
    $org->anggaran_organization += 2000000;
    $org->save();

    $proposal = ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'stamp_waktu_under_review' => now()->subDay(),
        'stamp_waktu_approved' => now(),
    ]);

    $superAdmin = User::create(['name' => 'Admin 4', 'email' => 'admin4@test.com']);
    $superAdmin->assignRole('SUPER_ADMIN');

    $result = SuperAdminEventProposalRollbackHelper::rollbackToPerencanaan(
        $event,
        'Batalkan approval dan bersihkan data persiapan',
        $superAdmin
    );

    expect($result['success'])->toBeTrue();

    $org->refresh();
    $freq->refresh();
    $proposal->refresh();

    // Plafon organisasi kembali berkurang 2.000.000 (dari 12.000.000 ke 10.000.000)
    expect((float) $org->anggaran_organization)->toBe(10000000.0);

    // Status proposal menjadi DIREJECT_KEPALA_UNIT dan stamp_waktu_approved direset ke null
    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIREJECT_KEPALA_UNIT)
        ->and($proposal->stamp_waktu_approved)->toBeNull();

    // Frekuensi direset
    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::REJECTED)
        ->and($freq->status_persiapan)->toBeNull()
        ->and($freq->lokasi_kegiatan)->toBeNull()
        ->and($freq->nama_sub_kegiatan)->toBeNull();
});

