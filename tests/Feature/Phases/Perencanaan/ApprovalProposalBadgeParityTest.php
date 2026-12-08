<?php

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ApprovalProposals\ApprovalProposalResource;
use App\Filament\Resources\ApprovalProposals\Pages\ListApprovalProposals;
use App\Models\ApprovalProposal;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    foreach ([
        'revisi_events',
        'review_notes',
        'bi_weekly_dates',
        'tanggal_frekuensi_pelaksanaan_projects',
        'sasaran_peserta_program_kerja',
        'sasaran_peserta',
        'kelas',
        'jenjang',
        'siswas',
        'update_anggaran_program_kerja',
        'anggaran_program_kerja',
        'sumber_danas',
        'program_kerja_investasis',
        'approval_proposal',
        'tanggal_pelaksanaan_kegiatan',
        'output_outcome',
        'indikator_outcome',
        'outcome',
        'program_kerja',
        'quartal_dates',
        'holidays',
        'user_organization',
        'employee',
        'organization',
        'bidang',
        'tahun_pelajaran',
        'role_has_permissions',
        'model_has_permissions',
        'model_has_roles',
        'permissions',
        'roles',
        'users',
        'activity_log',
    ] as $table) {
        Schema::dropIfExists($table);
    }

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

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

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

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password')->default('password');
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('user_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_user');
        $table->unsignedBigInteger('id_organization');
        $table->timestamps();
        $table->unique(['id_user', 'id_organization']);
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('unit')->nullable();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });

    Schema::create('permissions', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });

    Schema::create('model_has_roles', function (Blueprint $table) {
        $table->unsignedBigInteger('role_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['role_id', 'model_id', 'model_type']);
    });

    Schema::create('model_has_permissions', function (Blueprint $table) {
        $table->unsignedBigInteger('permission_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['permission_id', 'model_id', 'model_type']);
    });

    Schema::create('role_has_permissions', function (Blueprint $table) {
        $table->unsignedBigInteger('permission_id');
        $table->unsignedBigInteger('role_id');
        $table->primary(['permission_id', 'role_id']);
    });

    Schema::create('quartal_dates', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->string('nama_quartal')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->boolean('status_active')->default(0);
        $table->timestamps();
    });

    Schema::create('holidays', function (Blueprint $table) {
        $table->id();
        $table->date('tanggal_libur')->nullable();
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->integer('status_approval')->default(StatusApproval::DIAPPROVE_PLH->value);
        $table->integer('status_input_project')->default(1);
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('indikator_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja_investasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->integer('frekuensi')->default(StatusFrekuensi::Harian->value);
        $table->boolean('is_active')->default(StatusActiveEvent::ACTIVE->value);
        $table->boolean('is_event_tambahan')->default(false);
        $table->timestamps();
    });

    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->boolean('status_under_review')->default(0);
        $table->dateTime('stamp_waktu_under_review')->nullable();
        $table->integer('status_approved')->default(StatusApprovalProposal::DIAJUKAN->value);
        $table->dateTime('stamp_waktu_approved')->nullable();
        $table->timestamp('stamp_diajukan_ke_kepala_unit')->nullable();
        $table->timestamp('stamp_diapprove_kepala_unit')->nullable();
        $table->timestamps();
    });

    Schema::create('sumber_danas', function (Blueprint $table) {
        $table->id();
        $table->string('nama_sumber_dana')->nullable();
        $table->string('slug')->nullable();
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->string('nama_lengkap')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('jenjang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->string('nama_kelas')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->unsignedBigInteger('id_satuan_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('bi_weekly_dates', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->date('tanggal')->nullable();
        $table->timestamps();
    });

    Schema::create('review_notes', function (Blueprint $table) {
        $table->id();
        $table->nullableMorphs('notable');
        $table->unsignedBigInteger('parent_id')->nullable();
        $table->timestamps();
    });

    Schema::create('revisi_events', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_approval_proposal');
        $table->text('keterangan_revisi')->nullable();
        $table->unsignedBigInteger('id_user')->nullable();
        $table->integer('status_revisi')->default(0);
        $table->timestamps();
    });

    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $viewAnyPerm = Permission::firstOrCreate(['name' => 'ViewAny:ApprovalProposal', 'guard_name' => 'web']);
    $viewPerm = Permission::firstOrCreate(['name' => 'View:ApprovalProposal', 'guard_name' => 'web']);

    foreach (['KEPALA_UNIT', 'SUPER_ADMIN'] as $roleName) {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $role->givePermissionTo([$viewAnyPerm, $viewPerm]);
    }
});

test('ApprovalProposalResource navigation badge matches Submitted tab and excludes non-active events for KEPALA_UNIT', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $orgCcd = Organization::create(['nama_organization' => 'CCD', 'anggaran_awal' => 100000000, 'is_active' => true]);
    $orgSma = Organization::create(['nama_organization' => 'SMA', 'anggaran_awal' => 100000000, 'is_active' => true]);

    $kuCcd = User::create(['name' => 'Head of CCD', 'email' => 'hd_ccd@test.com']);
    $kuCcd->assignRole('KEPALA_UNIT');
    $kuCcd->organizations()->attach($orgCcd->id);

    $empCcd = Employee::create(['nama' => 'PIC CCD']);

    $prokerCcd = ProgramKerja::create([
        'id_organization' => $orgCcd->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Pendalaman Iman BKSN / APP',
    ]);
    $prokerSma = ProgramKerja::create([
        'id_organization' => $orgSma->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Proker SMA',
    ]);

    // 2 proposals on CCD whose events were deactivated (NON_ACTIVE)
    $nonActiveEvent1 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerCcd->id,
        'id_employee' => $empCcd->id,
        'nama_kegiatan' => 'BKSN Murid Nonaktif',
        'tanggal_mulai_kegiatan' => '2026-09-01',
        'tanggal_selesai_kegiatan' => '2026-09-30',
        'is_active' => StatusActiveEvent::NON_ACTIVE->value,
    ]);
    $nonActiveEvent2 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerCcd->id,
        'id_employee' => $empCcd->id,
        'nama_kegiatan' => 'BKSN Guru Nonaktif',
        'tanggal_mulai_kegiatan' => '2026-09-10',
        'tanggal_selesai_kegiatan' => '2026-09-10',
        'is_active' => StatusActiveEvent::NON_ACTIVE->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $prokerCcd->id,
        'id_tanggal_pelaksanaan_kegiatan' => $nonActiveEvent1->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        'stamp_diajukan_ke_kepala_unit' => now(),
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $prokerCcd->id,
        'id_tanggal_pelaksanaan_kegiatan' => $nonActiveEvent2->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        'stamp_diajukan_ke_kepala_unit' => now(),
    ]);

    // 1 active proposal in another unit (SMA) must not appear for CCD
    $activeSmaEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerSma->id,
        'nama_kegiatan' => 'Event SMA Aktif',
        'tanggal_mulai_kegiatan' => '2026-09-15',
        'tanggal_selesai_kegiatan' => '2026-09-15',
        'is_active' => StatusActiveEvent::ACTIVE->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $prokerSma->id,
        'id_tanggal_pelaksanaan_kegiatan' => $activeSmaEvent->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        'stamp_diajukan_ke_kepala_unit' => now(),
    ]);

    Auth::login($kuCcd);

    $page = new ListApprovalProposals();
    $tabs = $page->getTabs();

    expect(ApprovalProposalResource::getNavigationBadge())->toBeNull()
        ->and($tabs['Submitted']->getBadge())->toBe(0);

    Livewire::test(ListApprovalProposals::class)
        ->assertCountTableRecords(0);

    // Add 1 active DIAJUKAN proposal on CCD -> badge, tab, and table must all show 1
    $activeCcdEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerCcd->id,
        'id_employee' => $empCcd->id,
        'nama_kegiatan' => 'Event CCD Aktif',
        'tanggal_mulai_kegiatan' => '2026-09-20',
        'tanggal_selesai_kegiatan' => '2026-09-20',
        'is_active' => StatusActiveEvent::ACTIVE->value,
    ]);
    $activeProposal = ApprovalProposal::create([
        'id_program_kerja' => $prokerCcd->id,
        'id_tanggal_pelaksanaan_kegiatan' => $activeCcdEvent->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        'stamp_diajukan_ke_kepala_unit' => now(),
    ]);

    $tabsAfterAdd = (new ListApprovalProposals())->getTabs();

    expect(ApprovalProposalResource::getNavigationBadge())->toBe('1')
        ->and($tabsAfterAdd['Submitted']->getBadge())->toBe(1);

    Livewire::test(ListApprovalProposals::class)
        ->assertCountTableRecords(1)
        ->assertCanSeeTableRecords([$activeProposal]);

    // Deactivating the active event immediately clears the badge without stale memoization
    $activeCcdEvent->update(['is_active' => StatusActiveEvent::NON_ACTIVE->value]);

    expect(ApprovalProposalResource::getNavigationBadge())->toBeNull()
        ->and((new ListApprovalProposals())->getTabs()['Submitted']->getBadge())->toBe(0);

    Livewire::test(ListApprovalProposals::class)
        ->assertCountTableRecords(0);
});

test('ApprovalProposalResource navigation badge matches Submitted tab for SUPER_ADMIN including simulated unit', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $orgCcd = Organization::create(['nama_organization' => 'CCD', 'anggaran_awal' => 100000000, 'is_active' => true]);
    $orgSma = Organization::create(['nama_organization' => 'SMA', 'anggaran_awal' => 100000000, 'is_active' => true]);

    $admin = User::create(['name' => 'Super Admin', 'email' => 'admin@test.com']);
    $admin->assignRole('SUPER_ADMIN');

    $prokerCcd = ProgramKerja::create([
        'id_organization' => $orgCcd->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Proker CCD',
    ]);
    $prokerSma = ProgramKerja::create([
        'id_organization' => $orgSma->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Proker SMA',
    ]);

    $ccdNonActive = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerCcd->id,
        'nama_kegiatan' => 'CCD Nonaktif',
        'is_active' => StatusActiveEvent::NON_ACTIVE->value,
    ]);
    $smaActive = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerSma->id,
        'nama_kegiatan' => 'SMA Aktif',
        'is_active' => StatusActiveEvent::ACTIVE->value,
    ]);

    ApprovalProposal::create([
        'id_program_kerja' => $prokerCcd->id,
        'id_tanggal_pelaksanaan_kegiatan' => $ccdNonActive->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $prokerSma->id,
        'id_tanggal_pelaksanaan_kegiatan' => $smaActive->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);

    Auth::login($admin);
    session()->forget('simulated_org_id');

    $tabs = (new ListApprovalProposals())->getTabs();
    expect(ApprovalProposalResource::getNavigationBadge())->toBe((string) $tabs['Submitted']->getBadge());

    // Simulate CCD -> badge and Submitted tab must both drop to 0/null
    session(['simulated_org_id' => $orgCcd->id]);
    $tabsSimCcd = (new ListApprovalProposals())->getTabs();

    expect(ApprovalProposalResource::getNavigationBadge())->toBeNull()
        ->and($tabsSimCcd['Submitted']->getBadge())->toBe(0);

    // Simulate SMA -> badge and Submitted tab must both be 1
    session(['simulated_org_id' => $orgSma->id]);
    $tabsSimSma = (new ListApprovalProposals())->getTabs();

    expect(ApprovalProposalResource::getNavigationBadge())->toBe('1')
        ->and($tabsSimSma['Submitted']->getBadge())->toBe(1);
});
