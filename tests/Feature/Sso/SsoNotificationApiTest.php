<?php

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config(['sso.notification_api_key' => '']);
    Model::unguard();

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

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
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

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->unique()->nullable();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_approval')->default(1);
            $table->integer('status_project')->default(1);
            $table->integer('status_input_project')->default(1);
            $table->integer('is_active')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sso_linked_accounts')) {
        Schema::create('sso_linked_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('local_user_id');
            $table->string('application_code', 50)->default('WS1');
            $table->string('linked_account_id', 100)->nullable();
            $table->string('issuer')->nullable();
            $table->string('subject', 100)->nullable();
            $table->string('sso_name')->nullable();
            $table->string('sso_email')->nullable();
            $table->string('status', 30)->default('ACTIVE');
            $table->timestamp('linked_at')->nullable();
            $table->timestamp('unlinked_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->integer('status_approved')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->integer('status_perencanaan')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->string('status_approval')->default('pending');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_tgl_frekuensi')->constrained('tanggal_frekuensi_pelaksanaan_projects');
            $table->integer('status_approved')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('unit')->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('bulan')->nullable();
            $table->integer('status_approval')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_defisit')->nullable();
            $table->tinyInteger('jenis_pembayaran')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
            $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
            $table->string('sumber_defisit')->default('lpj');
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->integer('frekuensi')->nullable();
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
});

it('returns valid payload format on sso notifications endpoint', function () {
    $org = Organization::create([
        'nama_organization' => 'SMP',
        'deskripsi' => 'SMP Santo Yakobus',
    ]);

    $tahun = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $kuUser = User::create([
        'name' => 'Kepala Unit SMP',
        'email' => 'ku.smp@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $kuUser->assignRole('KEPALA_UNIT');
    $kuUser->organizations()->attach($org->id);

    ProgramKerja::create([
        'nama_program_kerja' => 'LDKS SMP 2026',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tahun->id,
        'id_user' => $kuUser->id,
        'status_approval' => StatusApproval::DIAJUKAN->value,
        'status_project' => 1,
        'is_active' => 1,
    ]);

    $response = $this->getJson('/admin/api/v1/sso/notifications');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        '*' => [
            'external_id',
            'application_code',
            'notification_type',
            'recipient' => [
                'sso_subject',
                'employee_id',
                'local_user_id',
                'role_code',
                'role_label',
                'unit_scope',
            ],
            'content' => [
                'title',
                'summary',
            ],
            'schedule' => [
                'due_at',
            ],
            'action' => [
                'label',
                'url',
            ],
        ],
    ]);

    $items = $response->json();
    expect($items)->not->toBeEmpty();
    $first = $items[0];
    expect($first['application_code'])->toBe('WS1');
    expect($first['notification_type'])->toBe('approval');
    expect($first['recipient']['local_user_id'])->toBe((string) $kuUser->id);
    expect($first['recipient']['role_code'])->toBe('KEPALA_UNIT');
    expect($first['recipient']['unit_scope'])->toBe('SMP');
    expect($first['content']['title'])->toContain('LDKS SMP 2026');
});

it('filters sso notifications by user id parameter', function () {
    $org = Organization::create([
        'nama_organization' => 'SMA',
    ]);
    $tahun = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $ku1 = User::create(['name' => 'KU 1', 'email' => 'ku1@yakobus.sch.id', 'password' => bcrypt('password')]);
    $ku1->assignRole('KEPALA_UNIT');
    $ku1->organizations()->attach($org->id);

    ProgramKerja::create([
        'nama_program_kerja' => 'Proker SMA 1',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tahun->id,
        'id_user' => $ku1->id,
        'status_approval' => StatusApproval::DIAJUKAN->value,
        'status_project' => 1,
        'is_active' => 1,
    ]);

    $response = $this->getJson("/api/v1/sso/notifications?user_id={$ku1->id}");

    $response->assertStatus(200);
    $items = $response->json();
    expect($items)->toHaveCount(1);
    expect($items[0]['recipient']['local_user_id'])->toBe((string) $ku1->id);
});

it('routes submitted work programs and pending LPJ to the correct SSO recipients', function () {
    $organization = Organization::create(['nama_organization' => 'SMP']);
    $otherOrganization = Organization::create(['nama_organization' => 'SMA']);
    $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $unitHead = User::factory()->create();
    $unitHead->assignRole('KEPALA_UNIT');
    $unitHead->organizations()->attach($organization->id);
    $otherUnitHead = User::factory()->create();
    $otherUnitHead->assignRole('KEPALA_UNIT');
    $otherUnitHead->organizations()->attach($otherOrganization->id);
    $finance = User::factory()->create();
    $finance->assignRole('KEUANGAN');
    $plh = User::factory()->create();
    $plh->assignRole('PLH');

    $program = ProgramKerja::create([
        'nama_program_kerja' => 'Program SMP',
        'id_organization' => $organization->id,
        'id_tahun_pelajaran' => $year->id,
        'id_user' => $unitHead->id,
        'status_approval' => StatusApproval::DIAJUKAN_KE_PLH,
    ]);
    $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Kegiatan SMP',
    ]);

    $expectations = [
        "NOTIF-WS1-PK-{$program->id}-{$plh->id}" => ['PLH', (string) $plh->id],
    ];
    foreach ([
        'KEPALA_UNIT' => [StatusApprovalProposal::DIAJUKAN, $unitHead],
        'KEUANGAN' => [StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, $finance],
        'PLH' => [StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR, $plh],
    ] as $role => [$status, $recipient]) {
        $frequencyId = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId([
            'id_tanggal_pelaksanaan_kegiatan' => $eventId,
            'status_perencanaan' => StatusPerencanaan::APPROVED->value,
        ]);
        $lpjId = DB::table('approval_lpj')->insertGetId([
            'id_tgl_frekuensi' => $frequencyId,
            'status_approved' => $status->value,
        ]);
        $expectations["NOTIF-WS1-LPJ-{$lpjId}-{$recipient->id}"] = [$role, (string) $recipient->id];
    }

    $response = $this->getJson('/api/sso/v1/notifications')->assertOk()->assertJsonCount(4);
    foreach ($response->json() as $item) {
        expect($item['external_id'])->toBeIn(array_keys($expectations));
        expect([$item['recipient']['role_code'], $item['recipient']['local_user_id']])
            ->toBe($expectations[$item['external_id']]);
        expect($item['recipient']['unit_scope'])->toBe('SMP');

        if (str_starts_with($item['external_id'], 'NOTIF-WS1-LPJ-')) {
            expect($item['content']['title'])->toContain('Kegiatan SMP');
            expect(parse_url($item['action']['url'], PHP_URL_PATH))
                ->toBe(route('filament.admin.pages.approval-lpj', absolute: false));
        }
    }
    expect(array_column($response->json(), 'external_id'))
        ->toEqualCanonicalizing(array_keys($expectations));
});

it('enforces api key protection on notifications endpoint when configured', function () {
    config(['sso.notification_api_key' => 'secret-notification-key-999']);

    // Tanpa Header -> 401
    $responseNoKey = $this->getJson('/admin/api/v1/sso/notifications');
    $responseNoKey->assertStatus(401);

    // Dengan X-API-Key Header -> 200
    $responseWithKey = $this->getJson('/admin/api/v1/sso/notifications', [
        'X-API-Key' => 'secret-notification-key-999',
    ]);
    $responseWithKey->assertStatus(200);
});

it('routes pencairan notifications without relation not found exception', function () {
    $organization = Organization::create(['nama_organization' => 'Unit SMA']);
    $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $finance = User::factory()->create();
    $finance->assignRole('KEUANGAN');

    $program = ProgramKerja::create([
        'nama_program_kerja' => 'Study Tour SMA',
        'id_organization' => $organization->id,
        'id_tahun_pelajaran' => $year->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);
    $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Study Tour Bali',
    ]);

    $pencairanId = DB::table('pengajuan_pencairan_anggarans')->insertGetId([
        'id_tanggal_pelaksanaan_kegiatan' => $eventId,
        'status_approval' => \App\Enums\StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
    ]);

    $response = $this->getJson('/api/sso/v1/notifications')->assertOk();
    $items = collect($response->json());
    $pencairanNotif = $items->firstWhere('external_id', "NOTIF-WS1-PENCAIRAN-{$pencairanId}-{$finance->id}");

    expect($pencairanNotif)->not->toBeNull();
    expect($pencairanNotif['recipient']['role_code'])->toBe('KEUANGAN');
    expect($pencairanNotif['recipient']['unit_scope'])->toBe('Unit SMA');
    expect($pencairanNotif['content']['title'])->toContain('Study Tour SMA');
});

it('routes defisit notifications with proper relations without column error', function () {
    $organization = Organization::create(['nama_organization' => 'Unit TK']);
    $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $finance = User::factory()->create();
    $finance->assignRole('KEUANGAN');

    $program = ProgramKerja::create([
        'nama_program_kerja' => 'Pentas Budaya TK',
        'id_organization' => $organization->id,
        'id_tahun_pelajaran' => $year->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);
    $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Pentas Seni TK',
    ]);
    $frequencyId = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId([
        'id_tanggal_pelaksanaan_kegiatan' => $eventId,
        'status_perencanaan' => StatusPerencanaan::APPROVED->value,
    ]);

    $defisitId = DB::table('defisits')->insertGetId([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frequencyId,
        'jumlah_defisit' => 350000,
        'no_lpj' => 'LPJ/TK/2026/001',
        'tanggal_pembayaran' => null,
    ]);

    $response = $this->getJson('/api/sso/v1/notifications')->assertOk();
    $items = collect($response->json());
    $defisitNotif = $items->firstWhere('external_id', "NOTIF-WS1-DEFISIT-{$defisitId}-{$finance->id}");

    expect($defisitNotif)->not->toBeNull();
    expect($defisitNotif['recipient']['role_code'])->toBe('KEUANGAN');
    expect($defisitNotif['recipient']['unit_scope'])->toBe('Unit TK');
    expect($defisitNotif['content']['title'])->toContain('LPJ/TK/2026/001');
});

it('populates employee_id, sso_subject, content summary, and supports X-Client-ID / Bearer headers', function () {
    config(['sso.notification_api_key' => 'oidc-client-secret-123']);

    $org = Organization::create(['nama_organization' => 'SMP']);
    $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $kuUser = User::create([
        'name' => 'AMY DIAZ ABITRIA',
        'email' => 'amy@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $kuUser->assignRole('KEPALA_UNIT');
    $kuUser->organizations()->attach($org->id);

    DB::table('employee')->insert([
        'employee_id' => 'EMP-00020',
        'nama' => 'AMY DIAZ ABITRIA',
        'user_id' => $kuUser->id,
    ]);

    DB::table('sso_linked_accounts')->insert([
        'local_user_id' => $kuUser->id,
        'application_code' => 'WS1',
        'subject' => 'sso-user-67d85e27-bad7-4237-b3bb-5f5269f56078',
        'status' => 'ACTIVE',
    ]);

    ProgramKerja::create([
        'nama_program_kerja' => 'LDKS SMP',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $year->id,
        'id_user' => $kuUser->id,
        'status_approval' => StatusApproval::DIAJUKAN->value,
    ]);

    // X-Client-ID & Authorization Bearer diterima
    $this->getJson('/api/v1/sso/notifications', ['X-Client-ID' => 'oidc-client-secret-123'])
        ->assertOk()
        ->assertJsonPath('0.recipient.employee_id', 'EMP-00020')
        ->assertJsonPath('0.recipient.sso_subject', 'sso-user-67d85e27-bad7-4237-b3bb-5f5269f56078')
        ->assertJsonPath('0.recipient.local_user_id', (string) $kuUser->id);

    $this->getJson('/api/v1/sso/notifications', ['Authorization' => 'Bearer oidc-client-secret-123'])
        ->assertOk();

    // Header salah ditolak 401
    $this->getJson('/api/v1/sso/notifications', ['X-Client-ID' => 'salah'])
        ->assertStatus(401)
        ->assertJsonPath('error_code', 'UNAUTHORIZED_CLIENT');

    // Parameter user_id non-numerik ditolak 422 (tanpa silent filter bypass)
    $this->getJson('/api/v1/sso/notifications?user_id=abc', ['X-API-Key' => 'oidc-client-secret-123'])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'VALIDATION_ERROR');
});

it('routes honor notifications with accurate statuses and admin approval urls and reads parent frekuensi', function () {
    $org = Organization::create(['nama_organization' => 'SMA']);
    $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $kuUser = User::factory()->create();
    $kuUser->assignRole('KEPALA_UNIT');
    $kuUser->organizations()->attach($org->id);

    $financeUser = User::factory()->create();
    $financeUser->assignRole('KEUANGAN');

    // Draft honor (submitted_at null) tidak dikirim
    DB::table('pengajuan_honors')->insert([
        'id_organization' => $org->id,
        'kegiatan' => 'Honor Draft',
        'bulan' => 'November',
        'status_approval' => StatusApprovalProposal::DIAJUKAN->value,
        'submitted_at' => null,
    ]);

    // Honor diajukan ke Kepala Unit
    $kuHonorId = DB::table('pengajuan_honors')->insertGetId([
        'id_organization' => $org->id,
        'kegiatan' => 'Olimpiade Fisika',
        'bulan' => 'November',
        'status_approval' => StatusApprovalProposal::DIAJUKAN->value,
        'submitted_at' => now(),
    ]);

    // Honor disetujui Kepala Unit -> menunggu Keuangan
    $finHonorId = DB::table('pengajuan_honors')->insertGetId([
        'id_organization' => $org->id,
        'kegiatan' => 'Ekskur Basket',
        'bulan' => 'November',
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
        'submitted_at' => now(),
    ]);

    // Frekuensi perencanaan submitted membaca frekuensi dari parent event
    $program = ProgramKerja::create([
        'nama_program_kerja' => 'Program Rutin SMA',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $year->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);
    $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $program->id,
        'nama_kegiatan' => 'Koordinasi Bulanan',
        'frekuensi' => \App\Enums\StatusFrekuensi::Bulanan->value,
        'is_active' => \App\Enums\StatusActiveEvent::ACTIVE->value,
    ]);
    $freqId = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId([
        'id_tanggal_pelaksanaan_kegiatan' => $eventId,
        'nama_sub_kegiatan' => 'Rapat November',
        'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
    ]);

    $response = $this->getJson('/api/v1/sso/notifications')->assertOk();
    $items = collect($response->json());

    expect($items)->toHaveCount(3);

    $kuNotif = $items->firstWhere('external_id', "NOTIF-WS1-HONOR-{$kuHonorId}-{$kuUser->id}");
    expect($kuNotif)->not->toBeNull();
    expect(parse_url($kuNotif['action']['url'], PHP_URL_PATH))->toBe('/admin/approval-honor-kepala-unit');

    $finNotif = $items->firstWhere('external_id', "NOTIF-WS1-HONOR-{$finHonorId}-{$financeUser->id}");
    expect($finNotif)->not->toBeNull();
    expect(parse_url($finNotif['action']['url'], PHP_URL_PATH))->toBe('/admin/approval-honor-keuangan');

    $freqNotif = $items->firstWhere('external_id', "NOTIF-WS1-FREQ-{$freqId}-{$kuUser->id}");
    expect($freqNotif)->not->toBeNull();
    expect($freqNotif['content']['title'])->toContain('Bulanan');
    expect($freqNotif['content']['title'])->toContain('Rapat November');
    expect($freqNotif['content']['summary'])->not->toBeEmpty();
});

