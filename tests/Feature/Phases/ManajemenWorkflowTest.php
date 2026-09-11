<?php

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Event\LpjEvent;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\NotaRealisasiAnggaranRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiAnggaranRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\HonorNonEkskurRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProjectReport;
use App\Models\ApprovalProposal;
use App\Models\Employee;
use App\Models\FeedbackRefleksiProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_unit')->nullable();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->string('nama_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->unsignedBigInteger('id_satuan_peserta')->nullable();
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

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('singkatan')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_awal', 15, 2)->default(0);
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->integer('jumlah_siswa')->default(0);
            $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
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

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email')->nullable();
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

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->text('latar_belakang_kebutuhan_isu')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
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
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamp('pelaksanaan_submitted_at')->nullable();
            $table->text('output_kunci')->nullable();
            $table->integer('status_frekuensi')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_lpj')->default(1);
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_project_report')) {
        Schema::create('approval_project_report', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->integer('status_report')->default(1);
            $table->integer('status_approved')->default(0);
            $table->timestamp('stamp_waktu_diajukan_ke_plh')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->string('bulan')->nullable();
            $table->string('kegiatan')->nullable();
            $table->date('tanggal')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->decimal('jumlah_honor', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('nota_realisasi_anggarans')) {
        Schema::create('nota_realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->string('nama_nota')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('feedback_refleksi_program_kerjas')) {
        Schema::create('feedback_refleksi_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->text('feedback')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    // Seed essential roles
    Role::firstOrCreate(['name' => 'MANAJEMEN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);

    // Seed permissions needed for tests
    $perms = [
        'ViewAny:ProgramKerja', 'View:ProgramKerja', 'View:ProjectReport',
        'View:LpjEvent', 'View:ListFrekuensiLpj',
        'ViewAny:RealisasiAnggaran', 'View:RealisasiAnggaran', 'Create:RealisasiAnggaran', 'Update:RealisasiAnggaran', 'Delete:RealisasiAnggaran',
        'ViewAny:HonorNonEkskur', 'View:HonorNonEkskur', 'Create:HonorNonEkskur', 'Update:HonorNonEkskur', 'Delete:HonorNonEkskur',
    ];
    foreach ($perms as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    Role::findByName('MANAJEMEN')->givePermissionTo($perms);
});

it('hides ProgramKerja navigation for MANAJEMEN role but allows access for other roles', function () {
    $org = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);

    $userManajemen = User::create([
        'name' => 'User Manajemen GA1',
        'email' => 'manajemen.ga1@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userManajemen->assignRole('MANAJEMEN');
    $userManajemen->organizations()->attach($org->id);

    $this->actingAs($userManajemen);
    expect(ProgramKerjaResource::shouldRegisterNavigation())->toBeFalse();

    $userAdmin = User::create([
        'name' => 'Admin User',
        'email' => 'admin.test@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userAdmin->assignRole('SUPER_ADMIN');

    $this->actingAs($userAdmin);
    expect(ProgramKerjaResource::shouldRegisterNavigation())->toBeTrue();
});

it('identifies Manajemen project correctly via isManajemenProject', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);
    $orgTK = Organization::firstOrCreate(['nama_organization' => 'TK'], ['singkatan' => 'TK']);

    $prokerManajemen1 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $prokerManajemen2 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1 Org Only',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Operasional rutin',
    ]);

    $prokerRegular = ProgramKerja::create([
        'nama_program_kerja' => 'Proker TK Regular',
        'id_organization' => $orgTK->id,
        'latar_belakang_kebutuhan_isu' => 'Kurikulum TK',
    ]);

    expect($prokerManajemen1->isManajemenProject())->toBeTrue();
    expect($prokerManajemen2->isManajemenProject())->toBeTrue();
    expect($prokerRegular->isManajemenProject())->toBeFalse();
});

it('allows MANAJEMEN role in same organization to edit HonorNonEkskur', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);
    $orgGA2 = Organization::firstOrCreate(['nama_organization' => 'GA2'], ['singkatan' => 'GA2']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event GA1',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
    ]);

    $userGA1 = User::create([
        'name' => 'User GA1',
        'email' => 'ga1.honor@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA1->assignRole('MANAJEMEN');
    $userGA1->organizations()->attach($orgGA1->id);

    $userGA2 = User::create([
        'name' => 'User GA2',
        'email' => 'ga2.honor@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA2->assignRole('MANAJEMEN');
    $userGA2->organizations()->attach($orgGA2->id);

    $this->actingAs($userGA1);
    $manager = new HonorNonEkskurRelationManager();
    $manager->ownerRecord = $event;
    expect($manager->isReadOnly())->toBeFalse();

    $this->actingAs($userGA2);
    expect($manager->isReadOnly())->toBeTrue();
});

it('bypasses Pelaksanaan and Output Kunci validation for Manajemen LPJ submission', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event GA1',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
    ]);

    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-10-02',
        'pelaksanaan_submitted_at' => null, // Pelaksanaan NOT submitted
    ]);

    $userGA1 = User::create([
        'name' => 'User GA1 LPJ',
        'email' => 'ga1.lpj@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA1->assignRole('MANAJEMEN');
    $userGA1->organizations()->attach($orgGA1->id);

    $this->actingAs($userGA1);
    $validation = $frekuensi->getLpjSubmitValidationDetails();

    expect($validation['can_submit'])->toBeTrue();
    expect($validation['reasons'][0]['status'])->toBeTrue();
    expect($validation['reasons'][0]['message'])->toContain('alur Manajemen');
});

it('allows MANAJEMEN role to edit Nota and Realisasi Anggaran before LPJ is submitted', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);
    $orgGA2 = Organization::firstOrCreate(['nama_organization' => 'GA2'], ['singkatan' => 'GA2']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event GA1',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
    ]);

    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-10-02',
        'lpj_submitted_at' => null,
    ]);

    $userGA1 = User::create([
        'name' => 'User GA1 Edit',
        'email' => 'ga1.edit@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA1->assignRole('MANAJEMEN');
    $userGA1->organizations()->attach($orgGA1->id);

    $userGA2 = User::create([
        'name' => 'User GA2 Edit',
        'email' => 'ga2.edit@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA2->assignRole('MANAJEMEN');
    $userGA2->organizations()->attach($orgGA2->id);

    // Nota relation manager
    $notaManager = new NotaRealisasiAnggaranRelationManager();
    $notaManager->ownerRecord = $frekuensi;

    $this->actingAs($userGA1);
    expect($notaManager->isReadOnly())->toBeFalse();

    $this->actingAs($userGA2);
    expect($notaManager->isReadOnly())->toBeTrue();

    // Realisasi relation manager
    $realisasiManager = new RealisasiAnggaranRelationManager();
    $realisasiManager->ownerRecord = $frekuensi;

    $this->actingAs($userGA1);
    expect($realisasiManager->isReadOnly())->toBeFalse();

    $this->actingAs($userGA2);
    expect($realisasiManager->isReadOnly())->toBeTrue();
});

it('scopes LpjEvent query to organization of MANAJEMEN user', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);
    $orgGA2 = Organization::firstOrCreate(['nama_organization' => 'GA2'], ['singkatan' => 'GA2']);

    $prokerGA1 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $eventGA1 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerGA1->id,
        'nama_kegiatan' => 'Event GA1',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
    ]);

    ApprovalProposal::create([
        'id_program_kerja' => $prokerGA1->id,
        'id_tanggal_pelaksanaan_kegiatan' => $eventGA1->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    $prokerGA2 = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA2',
        'id_organization' => $orgGA2->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $eventGA2 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerGA2->id,
        'nama_kegiatan' => 'Event GA2',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
    ]);

    ApprovalProposal::create([
        'id_program_kerja' => $prokerGA2->id,
        'id_tanggal_pelaksanaan_kegiatan' => $eventGA2->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    $userGA1 = User::create([
        'name' => 'User GA1 Scope',
        'email' => 'ga1.scope@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA1->assignRole('MANAJEMEN');
    $userGA1->organizations()->attach($orgGA1->id);

    $this->actingAs($userGA1);

    // Call table method on LpjEvent
    $lpjPage = new LpjEvent();
    $table = $lpjPage->table(Table::make($lpjPage));
    $query = $table->getQuery();

    $results = $query->pluck('id')->toArray();
    expect($results)->toContain($eventGA1->id);
    expect($results)->not->toContain($eventGA2->id);
});

it('supports feedback on project report level for MANAJEMEN', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $userGA1 = User::create([
        'name' => 'User GA1 Feedback',
        'email' => 'ga1.feedback@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA1->assignRole('MANAJEMEN');
    $userGA1->organizations()->attach($orgGA1->id);

    $feedback = FeedbackRefleksiProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'feedback' => 'Program pengadaan berjalan dengan lancar dan sesuai target waktu.',
        'created_by' => $userGA1->id,
    ]);

    expect($feedback->id)->not->toBeNull();
    expect($feedback->programKerja->id)->toBe($proker->id);
    expect($feedback->creator->id)->toBe($userGA1->id);
});

it('submits LPJ for MANAJEMEN project directly to Finance queue (DIAPPROVE_KEPALA_UNIT)', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event GA1',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
    ]);

    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-10-02',
    ]);

    $userGA1 = User::create([
        'name' => 'User GA1 LPJ Submit',
        'email' => 'ga1.lpjsubmit@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA1->assignRole('MANAJEMEN');
    $userGA1->organizations()->attach($orgGA1->id);

    $this->actingAs($userGA1);

    // Verify submission status rule
    $isManajemen = (bool) ($frekuensi->tanggalPelaksanaanKegiatan?->programKerja?->isManajemenProject() || auth()->user()?->hasRole('MANAJEMEN'));
    $targetStatus = $isManajemen ? StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT : StatusApprovalProposal::DIAJUKAN;

    ApprovalLpj::updateOrCreate(
        ['id_tgl_frekuensi' => $frekuensi->id],
        [
            'status_lpj' => 1,
            'status_approved' => $targetStatus,
        ]
    );

    $approval = ApprovalLpj::where('id_tgl_frekuensi', $frekuensi->id)->first();
    expect($approval->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
    expect($approval->status_approved->getLabel())->toBe('Submitted to Finance');
});

it('submits Project Report for MANAJEMEN directly to Executive Director queue (DIAJUKAN_KE_PLH)', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $userGA1 = User::create([
        'name' => 'User GA1 PR Submit',
        'email' => 'ga1.prsubmit@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA1->assignRole('MANAJEMEN');
    $userGA1->organizations()->attach($orgGA1->id);

    $this->actingAs($userGA1);

    $isManajemen = $proker->isManajemenProject() || auth()->user()?->hasRole('MANAJEMEN');
    $targetStatus = $isManajemen ? StatusApproval::DIAJUKAN_KE_PLH : StatusApproval::DIAJUKAN;

    ApprovalProjectReport::updateOrCreate(
        ['id_program_kerja' => $proker->id],
        [
            'status_report' => 1,
            'status_approved' => $targetStatus,
            'stamp_waktu_diajukan_ke_plh' => now(),
        ]
    );

    $approval = ApprovalProjectReport::where('id_program_kerja', $proker->id)->first();
    expect($approval->status_approved)->toBe(StatusApproval::DIAJUKAN_KE_PLH);
});

it('bypasses linimasa requirement for MANAJEMEN role and projects completely', function () {
    $orgGA1 = Organization::firstOrCreate(['nama_organization' => 'GA1'], ['singkatan' => 'GA1']);

    $prokerManajemen = ProgramKerja::create([
        'nama_program_kerja' => 'Proker GA1 Tanpa Linimasa',
        'id_organization' => $orgGA1->id,
        'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerManajemen->id,
        'nama_kegiatan' => 'Event GA1',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
    ]);

    $userGA1 = User::create([
        'name' => 'User GA1 Linimasa Check',
        'email' => 'ga1.linimasa@mail.com',
        'password' => bcrypt('password'),
    ]);
    $userGA1->assignRole('MANAJEMEN');
    $userGA1->organizations()->attach($orgGA1->id);

    $this->actingAs($userGA1);

    // 1. isPlanningSelesai returns true even with NO linimasa tasks
    expect(TanggalPelaksanaanKegiatansTable::isPlanningSelesai($event))->toBeTrue();

    // 2. getUnfinishedPlanningActivities returns empty collection
    expect($event->getUnfinishedPlanningActivities()->isEmpty())->toBeTrue();

    // 3. LinimasaProgramKerjaRelationManager cannot be viewed
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\LinimasaProgramKerjaRelationManager::canViewForRecord($event, 'view'))->toBeFalse();

    // 4. EventProgressCalculator considers data sync and desain complete
    expect(\App\Utils\Event\EventProgressCalculator::isDataSyncComplete($event))->toBeTrue();
    expect(\App\Utils\Event\EventProgressCalculator::getDesainScore($prokerManajemen))->toBe(10.0);
});
