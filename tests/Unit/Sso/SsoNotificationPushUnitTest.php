<?php

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Services\Sso\SsoNotificationService;
use App\Services\Sso\SsoPortalClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

uses(Tests\TestCase::class);

beforeEach(function () {
    config([
        'sso.portal_url' => 'https://sso-portal.test',
        'sso.application_code' => 'WS1',
        'sso.client_token' => 'ws1-secret-token-123',
        'sso.notification_client_id' => '',
        'sso.notification_push_endpoint' => '/api/integration/v1/notifications',
        'sso.notification_push_auth_header' => 'X-API-Key',
        'sso.action_base_url' => '',
    ]);
});

it('pushes a single notification payload using X-API-Key, Authorization Bearer, or X-Client-ID', function (string $configuredHeader, string $expectedHeaderName, string $expectedHeaderValue) {
    config([
        'sso.notification_push_auth_header' => $configuredHeader,
    ]);

    Http::fake([
        'https://sso-portal.test/api/integration/v1/notifications' => Http::response([
            'success' => true,
            'message' => 'Notification ingested.',
        ], 201),
    ]);

    $client = new SsoPortalClient();
    $result = $client->pushNotification([
        'external_id' => 'NOTIF-WS1-LPJ-17-AMY',
        'application_code' => 'WS1',
        'notification_type' => 'approval',
        'recipient' => [
            'sso_subject' => 'sso-user-67d85e27-bad7-4237-b3bb-5f5269f56078',
            'employee_id' => 'EMP-00020',
            'local_user_id' => '128',
            'role_code' => 'KEUANGAN',
            'role_label' => 'Staf Keuangan',
            'unit_scope' => 'SMP',
        ],
        'content' => [
            'title' => "Laporan Pertanggungjawaban (LPJ) 'LDKS SMP' menunggu persetujuan",
            'summary' => 'Pengajuan LPJ membutuhkan review dan persetujuan.',
        ],
        'schedule' => [
            'due_at' => null,
        ],
        'action' => [
            'label' => 'Tinjau',
            'url' => 'https://ws1.example.com/admin/approval-lpj',
        ],
    ]);

    expect($result['success'])->toBeTrue();
    expect($result['status'])->toBe(201);

    Http::assertSent(function ($request) use ($expectedHeaderName, $expectedHeaderValue) {
        $decoded = json_decode($request->body(), true);

        return $request->url() === 'https://sso-portal.test/api/integration/v1/notifications'
            && $request->hasHeader($expectedHeaderName, $expectedHeaderValue)
            && is_array($decoded)
            && ! array_is_list($decoded)
            && ($decoded['external_id'] ?? null) === 'NOTIF-WS1-LPJ-17-AMY';
    });
})->with([
    'X-API-Key header' => ['X-API-Key', 'X-API-Key', 'ws1-secret-token-123'],
    'Authorization Bearer header' => ['Authorization: Bearer', 'Authorization', 'Bearer ws1-secret-token-123'],
    'X-Client-ID header' => ['X-Client-ID', 'X-Client-ID', 'ws1-secret-token-123'],
]);

it('rejects batch arrays, invalid notification_type, missing recipient identifiers, and unsupported auth headers', function () {
    $client = new SsoPortalClient();

    expect(fn () => $client->pushNotification([
        [
            'external_id' => 'NOTIF-BATCH-01',
            'notification_type' => 'info',
            'recipient' => ['local_user_id' => '1'],
            'content' => ['title' => 'Item 1'],
        ],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $client->pushNotification([
        'external_id' => 'NOTIF-BAD-TYPE',
        'notification_type' => 'TIDAK_VALID',
        'recipient' => ['local_user_id' => '1'],
        'content' => ['title' => 'Test'],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $client->pushNotification([
        'external_id' => 'NOTIF-EMPTY-REC-ID',
        'notification_type' => 'approval',
        'recipient' => ['role_label' => 'Staf Keuangan'],
        'content' => ['title' => 'Test'],
    ]))->toThrow(InvalidArgumentException::class);

    config(['sso.notification_push_auth_header' => 'X-Unknown-Auth']);
    $badHeaderClient = new SsoPortalClient();
    expect(fn () => $badHeaderClient->pushNotification([
        'external_id' => 'NOTIF-HEADER',
        'notification_type' => 'info',
        'recipient' => ['local_user_id' => '1'],
        'content' => ['title' => 'Test'],
    ]))->toThrow(InvalidArgumentException::class);
});

it('fails fast without sending HTTP request when OIDC client token is not configured', function () {
    config([
        'sso.client_token' => '',
        'sso.notification_client_id' => '',
    ]);

    Http::fake();

    $client = new SsoPortalClient();
    $result = $client->pushNotification([
        'external_id' => 'NOTIF-NO-TOKEN',
        'notification_type' => 'approval',
        'recipient' => ['local_user_id' => '1'],
        'content' => ['title' => 'Test'],
    ]);

    expect($result['success'])->toBeFalse();
    expect($result['message'])->toContain('SSO_CLIENT_TOKEN');
    Http::assertNothingSent();
});

it('builds action urls from SSO_ACTION_BASE_URL and omits action when url is empty', function () {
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
    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->nullable();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }
    if (! Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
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
    if (! Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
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
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->date('tanggal_mulai_rentang_program')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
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
            $table->integer('status_perencanaan')->default(1);
            $table->timestamps();
        });
    }
    if (! Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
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
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    config(['sso.action_base_url' => 'https://ws1-staging.theprime.id']);

    Model::unguarded(function () {
        $org = Organization::create(['nama_organization' => 'SMP']);
        $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $user = User::create([
            'name' => 'Test KU',
            'email' => 'testku@yakobus.sch.id',
            'password' => bcrypt('secret'),
        ]);
        $user->assignRole('KEPALA_UNIT');
        $user->organizations()->attach($org->id);

        DB::table('employee')->insert([
            'employee_id' => 'EMP-900',
            'nama' => 'Test KU',
            'user_id' => $user->id,
        ]);

        ProgramKerja::create([
            'nama_program_kerja' => 'Proker Action Base',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $year->id,
            'status_approval' => StatusApproval::DIAJUKAN->value,
        ]);
    });

    $service = new class extends SsoNotificationService {
        public function exposePayloadWithoutAction(User $user): array
        {
            return $this->buildPayload(
                id: 'NOTIF-INFO-NO-ACTION',
                type: 'info',
                recipient: $user,
                roleCode: 'KEPALA_UNIT',
                roleLabel: 'Kepala Unit',
                unitScope: 'SMP',
                title: 'Pemeliharaan Sistem Selesai',
                summary: 'Sistem dapat diakses kembali.',
                dueAt: null,
                actionUrl: null
            );
        }
    };

    $items = $service->getActiveNotifications();
    expect($items)->toHaveCount(1);
    expect($items[0]['action']['url'])->toStartWith('https://ws1-staging.theprime.id/admin/program-kerjas/');
    expect($items[0]['recipient']['employee_id'])->toBe('EMP-900');

    $noActionPayload = $service->exposePayloadWithoutAction(User::first());
    expect($noActionPayload)->not->toHaveKey('action');
    expect($noActionPayload['notification_type'])->toBe('info');
    expect($noActionPayload['content']['summary'])->toBe('Sistem dapat diakses kembali.');
});
