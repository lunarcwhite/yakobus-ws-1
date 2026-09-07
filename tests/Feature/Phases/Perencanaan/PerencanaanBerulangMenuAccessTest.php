<?php

use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\Role;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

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

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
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

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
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

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
            $table->unique(['id_user', 'id_organization']);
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

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_program_organization')->nullable();
            $table->unsignedBigInteger('id_kategori_outcome')->nullable();
            $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
            $table->unsignedBigInteger('id_kategori_program_kerja')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(1);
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

    if (!Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta')) {
        Schema::create('sasaran_peserta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->unsignedBigInteger('id_satuan_peserta')->nullable();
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
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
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
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('status_perencanaan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->nullable();
            $table->integer('status_under_review')->nullable();
            $table->timestamp('stamp_waktu_under_review')->nullable();
            $table->timestamp('stamp_waktu_approved')->nullable();
            $table->timestamp('stamp_diajukan_ke_kepala_unit')->nullable();
            $table->timestamp('stamp_diapprove_kepala_unit')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('quartal_dates')) {
        Schema::create('quartal_dates', function (Blueprint $table) {
            $table->id();
            $table->string('nama_quartal')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    foreach (['SUPER_ADMIN', 'PIC', 'PIC_EVENT', 'KEPALA_UNIT', 'GURU'] as $roleName) {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    }
});

test('navigation registration matches authorized roles for Perencanaan Berulang menu', function () {
    $picUser = User::create(['name' => 'PIC User', 'email' => 'pic@example.com', 'password' => 'password']);
    $picUser->assignRole('PIC');

    $picEventUser = User::create(['name' => 'PIC Event User', 'email' => 'picevent@example.com', 'password' => 'password']);
    $picEventUser->assignRole('PIC_EVENT');

    $kuUser = User::create(['name' => 'KU User', 'email' => 'ku@example.com', 'password' => 'password']);
    $kuUser->assignRole('KEPALA_UNIT');

    $adminUser = User::create(['name' => 'Admin User', 'email' => 'admin@example.com', 'password' => 'password']);
    $adminUser->assignRole('SUPER_ADMIN');

    $unauthorizedUser = User::create(['name' => 'Guru User', 'email' => 'guru@example.com', 'password' => 'password']);
    $unauthorizedUser->assignRole('GURU');

    // Test PIC
    Auth::login($picUser);
    expect(TanggalFrekuensiPelaksanaanProjectResource::shouldRegisterNavigation())->toBeTrue();

    // Test PIC_EVENT
    Auth::login($picEventUser);
    expect(TanggalFrekuensiPelaksanaanProjectResource::shouldRegisterNavigation())->toBeTrue();

    // Test KEPALA_UNIT
    Auth::login($kuUser);
    expect(TanggalFrekuensiPelaksanaanProjectResource::shouldRegisterNavigation())->toBeTrue();

    // Test SUPER_ADMIN
    Auth::login($adminUser);
    expect(TanggalFrekuensiPelaksanaanProjectResource::shouldRegisterNavigation())->toBeTrue();

    // Test Unauthorized
    Auth::login($unauthorizedUser);
    expect(TanggalFrekuensiPelaksanaanProjectResource::shouldRegisterNavigation())->toBeFalse();
});

test('perencanaan berulang navigation group, label, and icon are properly configured', function () {
    expect(TanggalFrekuensiPelaksanaanProjectResource::getNavigationGroup())->toBe('Perencanaan Project')
        ->and(TanggalFrekuensiPelaksanaanProjectResource::getNavigationSort())->toBe(91)
        ->and(TanggalFrekuensiPelaksanaanProjectResource::getNavigationLabel())->toBe('Perencanaan Berulang')
        ->and(TanggalFrekuensiPelaksanaanProjectResource::getPluralModelLabel())->toBe('Perencanaan Berulang');
});

test('query scoping excludes unapproved proposals, first frequency, and single-date frequencies', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMP']);
    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Program Bulanan',
    ]);

    // 1. Event Bulanan Approved
    $eventBulananApproved = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Rapat Bulanan Disetujui',
        'frekuensi' => StatusFrekuensi::Bulanan->value,
    ]);
    \App\Models\ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulananApproved->id,
        'id_program_kerja' => $proker->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $freq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulananApproved->id,
        'nama_sub_kegiatan' => 'Bulan 1 (Utama)',
        'tanggal_mulai' => '2026-01-10',
    ]);
    $freq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulananApproved->id,
        'nama_sub_kegiatan' => 'Bulan 2 (Berulang)',
        'tanggal_mulai' => '2026-02-10',
    ]);
    $freq3 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulananApproved->id,
        'nama_sub_kegiatan' => 'Bulan 3 (Berulang)',
        'tanggal_mulai' => '2026-03-10',
    ]);

    // 2. Event Bulanan Draft/Unapproved
    $eventBulananDraft = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Rapat Bulanan Belum Approve',
        'frekuensi' => StatusFrekuensi::Bulanan->value,
    ]);
    \App\Models\ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulananDraft->id,
        'id_program_kerja' => $proker->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAJUKAN->value,
    ]);
    $freqDraft = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulananDraft->id,
        'nama_sub_kegiatan' => 'Bulan 2 (Draft)',
        'tanggal_mulai' => '2026-02-15',
    ]);

    // 3. Event Sekali (single-tanggal) Approved
    $eventSekali = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Seminar Sekali Disetujui',
        'frekuensi' => StatusFrekuensi::Sekali->value,
    ]);
    \App\Models\ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventSekali->id,
        'id_program_kerja' => $proker->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $freqSekali = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventSekali->id,
        'nama_sub_kegiatan' => 'Seminar Tunggal',
        'tanggal_mulai' => '2026-04-10',
    ]);

    // Super Admin login to bypass ACL for scoping check
    $admin = User::create(['name' => 'Super', 'email' => 'super@example.com', 'password' => 'password']);
    $admin->assignRole('SUPER_ADMIN');
    Auth::login($admin);

    $multiTanggalStatuses = [
        StatusFrekuensi::Bulanan,
        StatusFrekuensi::Bulan2,
        StatusFrekuensi::Kuartal,
    ];

    $query = TanggalFrekuensiPelaksanaanProject::query()
        ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($multiTanggalStatuses) {
            $q->whereIn('frekuensi', $multiTanggalStatuses)
                ->whereHas('approvalProposal', function ($aq) {
                    $aq->whereIn('status_approved', \App\Enums\StatusApprovalProposal::values(\App\Enums\StatusApprovalProposal::readyForPersiapan()));
                });
        })
        ->whereRaw('tanggal_frekuensi_pelaksanaan_projects.id != (
            SELECT MIN(sub.id) 
            FROM tanggal_frekuensi_pelaksanaan_projects AS sub 
            WHERE sub.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
        )');

    $results = $query->get();

    // Only freq2 and freq3 from approved recurring event should be included
    expect($results->pluck('id')->all())->toEqualCanonicalizing([$freq2->id, $freq3->id]);
});

test('quartal filter filters recurring frequencies by start date range', function () {
    $q1 = \App\Models\QuartalDate::create([
        'nama_quartal' => 'Quartal 1',
        'tanggal_mulai' => '2026-01-01',
        'tanggal_selesai' => '2026-03-31',
    ]);
    $q2 = \App\Models\QuartalDate::create([
        'nama_quartal' => 'Quartal 2',
        'tanggal_mulai' => '2026-04-01',
        'tanggal_selesai' => '2026-06-30',
    ]);

    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker SMA']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Berkala',
        'frekuensi' => StatusFrekuensi::Bulanan->value,
    ]);

    $freqQ1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'nama_sub_kegiatan' => 'Event di Q1',
        'tanggal_mulai' => '2026-02-15',
    ]);
    $freqQ2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'nama_sub_kegiatan' => 'Event di Q2',
        'tanggal_mulai' => '2026-05-10',
    ]);

    $filteredQ1 = TanggalFrekuensiPelaksanaanProject::query()
        ->whereBetween('tanggal_mulai', [$q1->tanggal_mulai, $q1->tanggal_selesai])
        ->get();

    expect($filteredQ1->pluck('id')->all())->toEqualCanonicalizing([$freqQ1->id]);

    $filteredQ2 = TanggalFrekuensiPelaksanaanProject::query()
        ->whereBetween('tanggal_mulai', [$q2->tanggal_mulai, $q2->tanggal_selesai])
        ->get();

    expect($filteredQ2->pluck('id')->all())->toEqualCanonicalizing([$freqQ2->id]);
});

test('isRecurringPerencanaanEligible returns true only for 2nd+ frequencies of multi-tanggal events', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker SMA']);

    // 1. Single-Tanggal event (Harian)
    $eventHarian = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Pekan Ekstensi Harian',
        'frekuensi' => StatusFrekuensi::Harian->value,
    ]);
    $harianFreq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventHarian->id,
        'tanggal_mulai' => '2026-07-13',
    ]);
    $harianFreq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventHarian->id,
        'tanggal_mulai' => '2026-07-14',
    ]);

    expect($harianFreq1->isRecurringPerencanaanEligible())->toBeFalse()
        ->and($harianFreq2->isRecurringPerencanaanEligible())->toBeFalse();

    // 2. Multi-Tanggal event (Bulanan)
    $eventBulanan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Pertemuan Bulanan',
        'frekuensi' => StatusFrekuensi::Bulanan->value,
    ]);
    $bulananFreq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulanan->id,
        'tanggal_mulai' => '2026-01-10',
    ]);
    $bulananFreq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulanan->id,
        'tanggal_mulai' => '2026-02-10',
    ]);

    expect($bulananFreq1->isRecurringPerencanaanEligible())->toBeFalse()
        ->and($bulananFreq2->isRecurringPerencanaanEligible())->toBeTrue();
});

test('ApprovalPerencanaan tabs and badge exclude single-tanggal submitted frequencies and first frequency', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Proker SMA']);

    // Admin login
    $admin = User::create(['name' => 'Super Admin', 'email' => 'admin@example.com', 'password' => 'password']);
    $admin->assignRole('SUPER_ADMIN');
    Auth::login($admin);

    // 1. Single-Tanggal (Harian) event submitted
    $eventHarian = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Pekan Ekstensi',
        'frekuensi' => StatusFrekuensi::Harian->value,
    ]);
    \App\Models\ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventHarian->id,
        'id_program_kerja' => $proker->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $harianFreq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventHarian->id,
        'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
    ]);
    $harianFreq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventHarian->id,
        'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
    ]);

    // 2. Multi-Tanggal (Bulanan) event: freq1 submitted (should be excluded), freq2 submitted (should be INCLUDED)
    $eventBulanan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Bazar Bulanan',
        'frekuensi' => StatusFrekuensi::Bulanan->value,
    ]);
    \App\Models\ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulanan->id,
        'id_program_kerja' => $proker->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    $bulananFreq1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulanan->id,
        'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
    ]);
    $bulananFreq2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventBulanan->id,
        'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
    ]);

    $page = new \App\Filament\Pages\Event\ApprovalPerencanaan();
    $tabs = $page->getTabs();

    // Submitted badge should ONLY count bulananFreq2 (total 1), ignoring harianFreq1, harianFreq2, and bulananFreq1
    expect($tabs['Submitted']->getBadge())->toBe(1)
        ->and(\App\Filament\Pages\Event\ApprovalPerencanaan::getNavigationBadge())->toBe('1');
});


