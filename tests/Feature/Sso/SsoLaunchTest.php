<?php

use App\Models\Organization;
use App\Models\SsoLinkedAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    // Samakan dengan kondisi produksi yang benar: klien SSO selalu terkonfigurasi.
    // Guard di SsoPortalClient::exchangeCode() menolak request bila token kosong.
    // portal_url dipatok nilai test agar Http::fake selalu match tanpa bergantung
    // pada isi .env lokal (URL portal asli boleh berubah kapan saja).
    config([
        'sso.client_token' => 'test-ws1-client-token',
        'sso.callback_secret' => 'test-callback-secret',
        'sso.portal_url' => 'https://sso-portal.test',
    ]);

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
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('id_employee')->nullable();
            $table->string('nama')->nullable();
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

    if (!Schema::hasTable('sso_callback_events')) {
        Schema::create('sso_callback_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique();
            $table->string('event_type', 50);
            $table->string('payload_hash', 64)->nullable();
            $table->string('status', 30)->default('RECEIVED');
            $table->text('error_message')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
});

it('executes successful SSO code exchange and auto login', function () {
    $org = Organization::create([
        'nama_organization' => 'SMP',
        'deskripsi' => 'SMP Santo Yakobus',
    ]);

    $user = User::create([
        'name' => 'Ignatius Budi',
        'email' => 'budi@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'PIC']);
    $user->organizations()->attach($org->id);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'message' => 'Kode SSO berhasil ditukarkan.',
            'data' => [
                'code' => 'valid_sso_code_123',
                'user_id' => 'sso-uuid-999',
                'sso_email' => 'budi@yakobus.sch.id',
                'sso_name' => 'Ignatius Budi',
                'local_user_id' => (string) $user->id,
                'linked_account_id' => 'link-uuid-888',
                'selected_role' => 'KEPALA_UNIT',
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $response = $this->get('/sso/launch?code=valid_sso_code_123');

    $response->assertRedirect('/admin');
    expect(Auth::check())->toBeTrue();
    expect(Auth::id())->toBe($user->id);
    expect(session()->has('active_role'))->toBeFalse();

    $this->assertDatabaseHas('sso_linked_accounts', [
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'linked_account_id' => 'link-uuid-888',
        'status' => 'ACTIVE',
    ]);

    expect(session('filament.notifications'))->toBeArray();
    expect(session('filament.notifications')[0]['title'])->toBe('Login SSO Berhasil');
    expect(session('filament.notifications')[0]['body'])->toBe('Selamat datang kembali, Ignatius Budi! Anda berhasil masuk melalui Portal SSO.');
    expect(session('filament.notifications')[0]['status'])->toBe('success');
    expect(session('filament.notifications')[0]['duration'])->toBe(6000);
});

it('redirects to login with error when launch code is missing', function () {
    $response = $this->get('/sso/launch');

    $response->assertRedirect('/admin/login');
    $response->assertSessionHasErrors(['sso']);
    expect(Auth::check())->toBeFalse();
});

it('redirects with error when launch code is invalid or expired', function () {
    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => false,
            'message' => 'Kode SSO kadaluwarsa atau tidak valid.',
        ], 400),
    ]);

    $response = $this->get('/sso/launch?code=expired_code');

    $response->assertRedirect('/admin/login');
    $response->assertSessionHasErrors(['sso']);
    expect(Auth::check())->toBeFalse();
});

it('redirects with error when local user from SSO is not found', function () {
    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'local_user_id' => '99999',
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $response = $this->get('/sso/launch?code=valid_code_ghost_user');

    $response->assertRedirect('/admin/login');
    $response->assertSessionHasErrors(['sso']);
    expect(Auth::check())->toBeFalse();
});

it('supports POST launch request and route aliases', function () {
    $user = User::create([
        'name' => 'Alias User',
        'email' => 'alias@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'post_code_123',
                'local_user_id' => (string) $user->id,
                'sso_email' => 'alias@yakobus.sch.id',
                'sso_name' => 'Alias User',
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    // Test POST /sso/launch
    $response = $this->post('/sso/launch', ['code' => 'post_code_123']);
    $response->assertRedirect('/admin');
    expect(Auth::check())->toBeTrue();
    expect(Auth::id())->toBe($user->id);

    // Test alias GET /sso/v1/launch
    $response2 = $this->get('/sso/v1/launch?code=post_code_123');
    $response2->assertRedirect('/admin');

    // Test alias GET /launch
    $response3 = $this->get('/launch?code=post_code_123');
    $response3->assertRedirect('/admin');
});

it('initiates account linking request successfully', function () {
    $user = User::create([
        'name' => 'Link Init User',
        'email' => 'linkinit@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    Http::fake([
        'https://sso-portal.test/api/integration/v1/link-requests' => Http::response([
            'success' => true,
            'data' => [
                'authorization_url' => 'https://sso-portal.test/link/auth-12345',
            ],
        ], 200),
    ]);

    $response = $this->actingAs($user)->get('/sso/link/initiate');
    $response->assertRedirect('https://sso-portal.test/link/auth-12345');

    // Test alias POST /initiate-sso-link
    $responsePost = $this->actingAs($user)->post('/initiate-sso-link');
    $responsePost->assertRedirect('https://sso-portal.test/link/auth-12345');
});

it('sends an absolute callback_url when SSO_CALLBACK_BASE_URL is not configured', function () {
    // Simulasikan .env tanpa SSO_CALLBACK_BASE_URL (config key ada, nilainya kosong).
    config(['sso.callback_base_url' => '']);

    $user = User::create([
        'name' => 'Link Fallback User',
        'email' => 'linkfallback@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    Http::fake([
        'https://sso-portal.test/api/integration/v1/link-requests' => Http::response([
            'success' => true,
            'data' => [
                'authorization_url' => 'https://sso-portal.test/link/auth-xyz',
            ],
        ], 200),
    ]);

    $response = $this->actingAs($user)->get('/sso/link/initiate');

    // callback_url wajib URL absolut yang valid — bila fallback url() tidak
    // berjalan, nilai yang terkirim "/link-callback" (relatif) dan ditolak
    // validasi portal ("The callback url field must be a valid URL.").
    Http::assertSent(function ($request) {
        $callbackUrl = json_decode($request->body(), true)['callback_url'] ?? null;

        return !empty($callbackUrl)
            && filter_var($callbackUrl, FILTER_VALIDATE_URL) !== false
            && str_ends_with($callbackUrl, '/api/sso/v1/link-callback');
    });
});

it('rejects launch when linked account status is not ACTIVE', function () {
    $user = User::create([
        'name' => 'Unlinked User',
        'email' => 'unlinked@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    SsoLinkedAccount::create([
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'linked_account_id' => 'link-unlinked-001',
        'status' => 'UNLINKED',
        'unlinked_at' => now(),
    ]);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'unlink_code_123',
                'user_id' => 'sso-uuid-777',
                'sso_email' => 'unlinked@yakobus.sch.id',
                'sso_name' => 'Unlinked User',
                'local_user_id' => (string) $user->id,
                'linked_account_id' => 'link-unlinked-001',
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $response = $this->get('/sso/launch?code=unlink_code_123');

    $response->assertRedirect('/admin/login');
    $response->assertSessionHasErrors(['sso']);
    expect(Auth::check())->toBeFalse();

    // Status tidak boleh ikut ter-update oleh upsert di balik guard.
    expect($user->fresh()->ssoLinkedAccounts()->where('status', 'ACTIVE')->exists())->toBeFalse();
});

it('clears stale switcher and impersonation session state during sso launch', function () {
    $user = User::create([
        'name' => 'User SSO Clean',
        'email' => 'clean@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('KEPALA_UNIT');

    // Simulasikan session lama yang kotor dari impersonasi atau simulasi sebelumnya
    session([
        'impersonator_id' => 999,
        'impersonator_name' => 'Old Admin',
        'simulated_role' => 'SUPER_ADMIN',
        'simulated_org_id' => 45,
    ]);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'clean_sso_code',
                'user_id' => 'sso-clean-1',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=clean_sso_code');

    expect(session()->has('impersonator_id'))->toBeFalse();
    expect(session()->has('impersonator_name'))->toBeFalse();
    expect(session()->has('simulated_role'))->toBeFalse();
    expect(session()->has('simulated_org_id'))->toBeFalse();
});

it('forces ALL mode even when sso sends selected_role and comma-separated roles', function () {
    $user = User::create([
        'name' => 'User Multi Role SSO',
        'email' => 'multi_sso@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'PIC']);

    // SSO mengirim roles comma-separated string dan selected_role
    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'comma_role_code',
                'user_id' => 'sso-multi-1',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
                'roles' => 'KEPALA_UNIT,PIC',
                'selected_role' => 'PIC',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=comma_role_code');
    expect(session()->has('active_role'))->toBeFalse();
});

it('forces ALL mode even when sso sends single role string without selected_role', function () {
    $user = User::create([
        'name' => 'User Single Role SSO',
        'email' => 'single_sso@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'PIC']);

    // SSO mengirim single role string tanpa selected_role
    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'single_comma_role_code',
                'user_id' => 'sso-multi-2',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
                'roles' => 'KEPALA_UNIT',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=single_comma_role_code');
    expect(session()->has('active_role'))->toBeFalse();
});

it('forces ALL mode for executive director even when portal sends YAYASAN on notification launch', function () {
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'YAYASAN', 'guard_name' => 'web']);

    $user = User::create([
        'name' => 'Executive Director SSO',
        'email' => 'ed_sso@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['PLH', 'YAYASAN']);

    session(['active_role' => 'YAYASAN']);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'ed_notif_code',
                'user_id' => 'sso-ed-1',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
                'roles' => ['PLH', 'YAYASAN'],
                'selected_role' => 'YAYASAN',
            ],
        ], 200),
    ]);

    $response = $this->get('/sso/launch?code=ed_notif_code&redirect=/admin/program-kerjas/1/edit');

    $response->assertRedirect('/admin/program-kerjas/1/edit');
    expect(session()->has('active_role'))->toBeFalse();
    expect($user->fresh()->hasRole('PLH'))->toBeTrue();
    expect($user->fresh()->hasActiveRole('PLH'))->toBeTrue();
});

it('applies selected_role when force_all_role_on_launch is disabled', function () {
    config(['sso.force_all_role_on_launch' => false]);

    $user = User::create([
        'name' => 'User Toggle Role SSO',
        'email' => 'toggle_sso@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole(['KEPALA_UNIT', 'PIC']);

    // Simulasikan sesi lama masih menyimpan active_role berbeda
    session(['active_role' => 'KEPALA_UNIT']);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'toggle_role_code',
                'user_id' => 'sso-toggle-1',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
                'roles' => 'KEPALA_UNIT,PIC',
                'selected_role' => 'PIC',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=toggle_role_code');
    expect(session('active_role'))->toBe('PIC');
});

it('sends filament notification alert on successful sso launch', function () {
    $user = User::create([
        'name' => 'Maria Kristina',
        'email' => 'kristina@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('PIC');

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'message' => 'Kode SSO berhasil ditukarkan.',
            'data' => [
                'code' => 'valid_sso_code_999',
                'user_id' => 'sso-uuid-777',
                'sso_email' => 'kristina@yakobus.sch.id',
                'sso_name' => 'Maria Kristina',
                'local_user_id' => (string) $user->id,
                'linked_account_id' => 'link-uuid-777',
                'selected_role' => 'PIC',
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $response = $this->get('/sso/launch?code=valid_sso_code_999');

    $response->assertRedirect('/admin');
    $notifications = session('filament.notifications');
    expect($notifications)->toBeArray()->not->toBeEmpty();
    $latestNotification = end($notifications);
    expect($latestNotification['title'])->toBe('Login SSO Berhasil');
    expect($latestNotification['body'])->toBe('Selamat datang kembali, Maria Kristina! Anda berhasil masuk melalui Portal SSO.');
    expect($latestNotification['status'])->toBe('success');
    expect($latestNotification['duration'])->toBe(6000);
});

it('records info log and user activity log on successful sso launch', function () {
    Log::spy();

    $user = User::create([
        'name' => 'Hendrikus Anton',
        'email' => 'hendrikus@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('KEPALA_UNIT');

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'message' => 'Kode SSO berhasil ditukarkan.',
            'data' => [
                'code' => 'success_log_code_123',
                'user_id' => 'sso-uuid-555',
                'sso_email' => 'hendrikus@yakobus.sch.id',
                'sso_name' => 'Hendrikus Anton',
                'local_user_id' => (string) $user->id,
                'linked_account_id' => 'link-uuid-555',
                'selected_role' => 'KEPALA_UNIT',
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=success_log_code_123');

    // 1. Verifikasi Laravel System Log (dapat dilihat di Opcodes Log Viewer /admin/logs)
    Log::shouldHaveReceived('info')->withArgs(function ($message, $context) use ($user) {
        return str_contains($message, 'Login SSO Berhasil')
            && str_contains($message, $user->name)
            && str_contains($message, $user->email)
            && ($context['event'] ?? null) === 'sso_login_success'
            && ($context['user_id'] ?? null) === $user->id
            && ($context['email'] ?? null) === $user->email
            && ($context['active_role'] ?? null) === 'ALL';
    });

    // 2. Verifikasi Activity Log (tabel activity_log, log_name 'auth')
    $activity = Activity::where('log_name', 'auth')
        ->where('event', 'login')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($user->id);
    expect($activity->description)->toContain('via Portal SSO');
    expect($activity->properties['method'])->toBe('sso');
    expect($activity->properties['active_role'])->toBe('ALL');
    expect($activity->properties['ip_address'])->not->toBeEmpty();
});

it('records warning log and user activity log when sso launch code is missing', function () {
    Log::spy();

    $this->get('/sso/launch');

    // 1. Verifikasi Laravel System Log (dapat dilihat di Opcodes Log Viewer /admin/logs)
    Log::shouldHaveReceived('warning')->withArgs(function ($message, $context) {
        return str_contains($message, 'Login SSO Gagal')
            && str_contains($message, 'Kode peluncuran SSO tidak ditemukan')
            && ($context['event'] ?? null) === 'sso_login_failed'
            && !empty($context['ip']);
    });

    // 2. Verifikasi Activity Log
    $activity = Activity::where('log_name', 'auth')
        ->where('event', 'login_failed')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->properties['method'])->toBe('sso');
    expect($activity->description)->toContain('Kode peluncuran SSO tidak ditemukan');
});

it('records warning log and user activity log when sso code exchange fails', function () {
    Log::spy();

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => false,
            'message' => 'Kode SSO kadaluwarsa atau tidak valid.',
        ], 400),
    ]);

    $this->get('/sso/launch?code=invalid_code_999');

    // 1. Verifikasi Laravel System Log (dapat dilihat di Opcodes Log Viewer /admin/logs)
    Log::shouldHaveReceived('warning')->withArgs(function ($message, $context) {
        return str_contains($message, 'Login SSO Gagal')
            && str_contains($message, 'Kode SSO kadaluwarsa atau tidak valid')
            && ($context['event'] ?? null) === 'sso_login_failed';
    });

    // 2. Verifikasi Activity Log
    $activity = Activity::where('log_name', 'auth')
        ->where('event', 'login_failed')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->properties['method'])->toBe('sso');
    expect($activity->description)->toContain('Kode SSO kadaluwarsa atau tidak valid');
});

it('records warning log and user activity log when local user is not found', function () {
    Log::spy();

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'local_user_id' => '88888',
                'application_code' => 'WS1',
                'sso_email' => 'ghost@yakobus.sch.id',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=ghost_user_code');

    // 1. Verifikasi Laravel System Log (dapat dilihat di Opcodes Log Viewer /admin/logs)
    Log::shouldHaveReceived('warning')->withArgs(function ($message, $context) {
        return str_contains($message, 'Login SSO Gagal')
            && str_contains($message, '88888')
            && ($context['event'] ?? null) === 'sso_login_failed'
            && ($context['attempted_local_user_id'] ?? null) === '88888';
    });

    // 2. Verifikasi Activity Log
    $activity = Activity::where('log_name', 'auth')
        ->where('event', 'login_failed')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->properties['method'])->toBe('sso');
    expect($activity->description)->toContain('88888');
});

it('records warning log and user activity log when linked account is inactive', function () {
    Log::spy();

    $user = User::create([
        'name' => 'Inactive SSO User',
        'email' => 'inactive_sso@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    SsoLinkedAccount::create([
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'linked_account_id' => 'link-inactive-001',
        'status' => 'UNLINKED',
        'unlinked_at' => now(),
    ]);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'unlink_code_456',
                'user_id' => 'sso-uuid-456',
                'sso_email' => 'inactive_sso@yakobus.sch.id',
                'sso_name' => 'Inactive SSO User',
                'local_user_id' => (string) $user->id,
                'linked_account_id' => 'link-inactive-001',
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=unlink_code_456');

    // 1. Verifikasi Laravel System Log (dapat dilihat di Opcodes Log Viewer /admin/logs)
    Log::shouldHaveReceived('warning')->withArgs(function ($message, $context) use ($user) {
        return str_contains($message, 'Login SSO Gagal')
            && str_contains($message, 'UNLINKED')
            && ($context['event'] ?? null) === 'sso_login_failed'
            && ($context['user_id'] ?? null) === $user->id;
    });

    // 2. Verifikasi Activity Log
    $activity = Activity::where('log_name', 'auth')
        ->where('event', 'login_failed')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($user->id);
    expect($activity->properties['method'])->toBe('sso');
    expect($activity->description)->toContain('UNLINKED');
});

it('redirects to query redirect target path after successful sso launch', function () {
    $user = User::create([
        'name' => 'Redirect Query User',
        'email' => 'redirect_query@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('KEPALA_UNIT');

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'redirect_query_code',
                'user_id' => 'sso-redirect-1',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $response = $this->get('/sso/launch?code=redirect_query_code&redirect=' . urlencode('/admin/approval-lpj?tab=submitted#top'));

    $response->assertRedirect('/admin/approval-lpj?tab=submitted#top');
    $response->assertHeader('Referrer-Policy', 'no-referrer');
    expect(Auth::id())->toBe($user->id);
});

it('extracts path from full same-environment action url in redirect_to or exchange redirect_url', function () {
    config(['sso.action_base_url' => 'https://ws1-yakobus.theprime.id']);

    $user = User::create([
        'name' => 'Redirect Action User',
        'email' => 'redirect_action@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('KEUANGAN');

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'redirect_payload_code',
                'user_id' => 'sso-redirect-2',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
                'redirect_url' => 'https://ws1-yakobus.theprime.id/admin/pengajuan-pencairan-anggarans?activeTab=Submitted',
            ],
        ], 200),
    ]);

    // 1. Dari $data['redirect_url']
    $response = $this->get('/sso/launch?code=redirect_payload_code');
    $response->assertRedirect('/admin/pengajuan-pencairan-anggarans?activeTab=Submitted');

    // 2. Parameter ?target= meng-override redirect_url
    $response2 = $this->get('/sso/launch?code=redirect_payload_code&target=' . urlencode('/admin/defisits'));
    $response2->assertRedirect('/admin/defisits');

    // 3. Parameter ?redirect_to= dengan full URL action_base_url mengekstrak path lokal
    $response3 = $this->get('/sso/launch?code=redirect_payload_code&redirect_to=' . urlencode('https://ws1-yakobus.theprime.id/admin/approval-honor-keuangan'));
    $response3->assertRedirect('/admin/approval-honor-keuangan');
});

it('blocks untrusted external or unsafe redirect urls and falls back to admin dashboard', function () {
    $user = User::create([
        'name' => 'Redirect Guard User',
        'email' => 'redirect_guard@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'redirect_unsafe_code',
                'user_id' => 'sso-redirect-3',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=redirect_unsafe_code&redirect=' . urlencode('https://evil.example.com/phishing'))
        ->assertRedirect('/admin');

    $this->get('/sso/launch?code=redirect_unsafe_code&redirect=' . urlencode('//evil.example.com/phishing'))
        ->assertRedirect('/admin');

    $this->get('/sso/launch?code=redirect_unsafe_code&redirect=' . urlencode('javascript:alert(1)'))
        ->assertRedirect('/admin');
});

it('allows redirect away to configured portal host', function () {
    $user = User::create([
        'name' => 'Redirect Portal User',
        'email' => 'redirect_portal@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    Http::fake([
        'https://sso-portal.test/api/v1/sso/exchange-code' => Http::response([
            'success' => true,
            'data' => [
                'code' => 'redirect_portal_code',
                'user_id' => 'sso-redirect-4',
                'local_user_id' => (string) $user->id,
                'application_code' => 'WS1',
                'redirect_url' => 'https://sso-portal.test/notifications',
            ],
        ], 200),
    ]);

    $this->get('/sso/launch?code=redirect_portal_code')
        ->assertRedirect('https://sso-portal.test/notifications');
});

