<?php

use App\Enums\StatusApproval;
use App\Jobs\PushSsoNotificationJob;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\SsoNotificationPush;
use App\Models\TahunPelajaran;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config([
        'sso.portal_url' => 'https://sso-portal.test',
        'sso.application_code' => 'WS1',
        'sso.client_token' => 'ws1-secret-token-123',
        'sso.notification_client_id' => '',
        'sso.notification_push_enabled' => true,
        'sso.notification_push_endpoint' => '/api/integration/v1/notifications',
        'sso.notification_push_auth_header' => 'X-API-Key',
        'sso.action_base_url' => 'https://ws1.example.com',
    ]);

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

    if (! Schema::hasTable('users')) {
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

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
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

    if (! Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->unique()->nullable();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(false);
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

    if (! Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->date('tanggal_mulai_rentang_program')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_project')->default(1);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sso_linked_accounts')) {
        Schema::create('sso_linked_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('local_user_id');
            $table->string('application_code', 50)->default('WS1');
            $table->string('subject', 100)->nullable();
            $table->string('status', 30)->default('ACTIVE');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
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

    if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->integer('status_perencanaan')->default(1);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->string('status_approval')->default('0');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi');
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_honors')) {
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

    if (! Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sso_notification_pushes')) {
        $migration = require database_path('migrations/2026_11_25_000001_create_sso_notification_pushes_table.php');
        $migration->up();
    }

    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'YAYASAN', 'guard_name' => 'web']);
});

it('skips push execution when feature flag is disabled and does not perform network calls on dry-run', function () {
    Model::unguarded(function () {
        $org = Organization::create(['nama_organization' => 'SMP']);
        $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $ku = User::create(['name' => 'KU', 'email' => 'ku_flag@yakobus.sch.id', 'password' => bcrypt('secret')]);
        $ku->assignRole('KEPALA_UNIT');
        $ku->organizations()->attach($org->id);

        ProgramKerja::create([
            'nama_program_kerja' => 'Proker Flag Test',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $year->id,
            'status_approval' => StatusApproval::DIAJUKAN->value,
        ]);
    });

    Http::fake();

    config(['sso.notification_push_enabled' => false]);
    $this->artisan('sso:sync-notifications --sync')
        ->assertExitCode(0);
    Http::assertNothingSent();
    expect(SsoNotificationPush::count())->toBe(0);

    $this->artisan('sso:sync-notifications --dry-run')
        ->assertExitCode(0);
    Http::assertNothingSent();
    expect(SsoNotificationPush::count())->toBe(0);
});

it('pushes one notification per request, remains idempotent, bumps version on change, and marks resolved when inactive', function () {
    $proker = null;
    $amy = null;

    Model::unguarded(function () use (&$proker, &$amy) {
        $org = Organization::create(['nama_organization' => 'SMP']);
        $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

        $amy = User::create(['name' => 'AMY DIAZ ABITRIA', 'email' => 'amy_push@yakobus.sch.id', 'password' => bcrypt('secret')]);
        $amy->assignRole('KEPALA_UNIT');
        $amy->organizations()->attach($org->id);

        DB::table('employee')->insert([
            'employee_id' => 'EMP-00020',
            'nama' => 'AMY DIAZ ABITRIA',
            'user_id' => $amy->id,
        ]);
        DB::table('sso_linked_accounts')->insert([
            'local_user_id' => $amy->id,
            'application_code' => 'WS1',
            'subject' => 'sso-user-67d85e27-bad7-4237-b3bb-5f5269f56078',
            'status' => 'ACTIVE',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'LDKS SMP',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $year->id,
            'status_approval' => StatusApproval::DIAJUKAN->value,
        ]);
    });

    Http::fake([
        'https://sso-portal.test/api/integration/v1/notifications' => Http::response([
            'success' => true,
            'id' => 101,
        ], 201),
    ]);

    // Run 1: push awal (tanpa version)
    $this->artisan('sso:sync-notifications --sync')
        ->assertExitCode(0);

    Http::assertSentCount(1);
    Http::assertSent(function ($request) use ($amy, $proker) {
        $body = json_decode($request->body(), true);

        return $request->url() === 'https://sso-portal.test/api/integration/v1/notifications'
            && $request->hasHeader('X-API-Key', 'ws1-secret-token-123')
            && ! array_is_list($body)
            && ($body['external_id'] ?? null) === "NOTIF-WS1-PK-{$proker->id}-{$amy->id}"
            && ($body['notification_type'] ?? null) === 'approval'
            && ($body['recipient']['employee_id'] ?? null) === 'EMP-00020'
            && ($body['recipient']['sso_subject'] ?? null) === 'sso-user-67d85e27-bad7-4237-b3bb-5f5269f56078'
            && ($body['recipient']['local_user_id'] ?? null) === (string) $amy->id
            && ! empty($body['content']['summary'])
            && ! array_key_exists('version', $body);
    });

    $record = SsoNotificationPush::where('external_id', "NOTIF-WS1-PK-{$proker->id}-{$amy->id}")->first();
    expect($record)->not->toBeNull();
    expect($record->status)->toBe(SsoNotificationPush::STATUS_SENT);
    expect($record->version)->toBe(1);
    // Pastikan tabel tracking internal tidak mencemari activity_log
    expect(Activity::where('subject_type', SsoNotificationPush::class)->count())->toBe(0);

    // Run 2: tidak ada perubahan -> di-skip tanpa HTTP request tambahan
    $this->artisan('sso:sync-notifications --sync')
        ->assertExitCode(0);
    Http::assertSentCount(1);

    // Run 3: judul berubah -> push ulang dengan version = 2
    $proker->update(['nama_program_kerja' => 'LDKS SMP Revisi']);
    $this->artisan('sso:sync-notifications --sync')
        ->assertExitCode(0);

    Http::assertSentCount(2);
    $record->refresh();
    expect($record->version)->toBe(2);
    expect($record->status)->toBe(SsoNotificationPush::STATUS_SENT);

    // Run 4: approval selesai -> ditandai RESOLVED
    $proker->update(['status_approval' => StatusApproval::DIAPPROVE_KEPALA_UNIT->value]);
    $this->artisan('sso:sync-notifications --sync')
        ->assertExitCode(0);

    Http::assertSentCount(2);
    $record->refresh();
    expect($record->status)->toBe(SsoNotificationPush::STATUS_RESOLVED);
    expect($record->resolved_at)->not->toBeNull();
});

it('handles portal validation/auth failures without crashing the rest of the batch', function () {
    $u1 = null;
    $u2 = null;

    Model::unguarded(function () use (&$u1, &$u2) {
        $org = Organization::create(['nama_organization' => 'SMP']);
        $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

        $u1 = User::create(['name' => 'KU Fail', 'email' => 'ku_fail@yakobus.sch.id', 'password' => bcrypt('secret')]);
        $u1->assignRole('KEPALA_UNIT');
        $u1->organizations()->attach($org->id);

        $u2 = User::create(['name' => 'KU Ok', 'email' => 'ku_ok@yakobus.sch.id', 'password' => bcrypt('secret')]);
        $u2->assignRole('KEPALA_UNIT');
        $u2->organizations()->attach($org->id);

        ProgramKerja::create([
            'nama_program_kerja' => 'Proker Batch Fail Isolation',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $year->id,
            'status_approval' => StatusApproval::DIAJUKAN->value,
        ]);
    });

    Http::fake([
        'https://sso-portal.test/api/integration/v1/notifications' => Http::sequence()
            ->push(['success' => false, 'error_code' => 'VALIDATION_ERROR', 'message' => 'Invalid payload'], 422)
            ->push(['success' => true], 201),
    ]);

    $this->artisan('sso:sync-notifications --sync')
        ->assertExitCode(1);

    expect(SsoNotificationPush::where('recipient_user_id', $u1->id)->first()?->status)
        ->toBe(SsoNotificationPush::STATUS_FAILED);
    expect(SsoNotificationPush::where('recipient_user_id', $u2->id)->first()?->status)
        ->toBe(SsoNotificationPush::STATUS_SENT);
});

it('dispatches queued PushSsoNotificationJob when running without --sync and registers schedule', function () {
    Queue::fake();

    Model::unguarded(function () {
        $org = Organization::create(['nama_organization' => 'SMA']);
        $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

        $ku = User::create(['name' => 'KU Queue', 'email' => 'ku_queue@yakobus.sch.id', 'password' => bcrypt('secret')]);
        $ku->assignRole('KEPALA_UNIT');
        $ku->organizations()->attach($org->id);

        ProgramKerja::create([
            'nama_program_kerja' => 'Proker Queue Test',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $year->id,
            'status_approval' => StatusApproval::DIAJUKAN->value,
        ]);
    });

    $this->artisan('sso:sync-notifications')
        ->assertExitCode(0);

    Queue::assertPushed(PushSsoNotificationJob::class, 1);

    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains((string) $event->command, 'sso:sync-notifications'));
    expect($events)->not->toBeEmpty();
});
