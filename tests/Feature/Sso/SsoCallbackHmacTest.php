<?php

use App\Models\SsoCallbackEvent;
use App\Models\SsoLinkedAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Model::unguard();

    config(['sso.callback_secret' => 'test-sso-callback-secret-key-12345']);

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
});

function createHmacHeader(string $payload, int $timestamp, string $secret): string
{
    $signedData = $timestamp . '.' . $payload;
    $signature = hash_hmac('sha256', $signedData, $secret);

    return "t={$timestamp},v1={$signature}";
}

it('processes account linked callback with valid HMAC signature', function () {
    $user = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    $payloadArray = [
        'event_id' => 'evt-link-001',
        'event_type' => 'ACCOUNT_LINKED',
        'occurred_at' => now()->toIso8601String(),
        'application_code' => 'WS1',
        'linked_account_id' => 'link-acc-101',
        'identity' => [
            'issuer' => 'https://keycloak.theprime.id/realms/yakobus',
            'subject' => 'sso-user-sub-001',
            'name' => 'Budi Santoso',
            'email' => 'budi@yakobus.sch.id',
        ],
        'local_account' => [
            'local_user_id' => (string) $user->id,
        ],
    ];
    $rawJson = json_encode($payloadArray);
    $timestamp = time();
    $sigHeader = createHmacHeader($rawJson, $timestamp, config('sso.callback_secret'));

    $response = $this->call(
        'POST',
        '/api/sso/v1/link-callback',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PORTAL_SIGNATURE' => $sigHeader,
            'HTTP_X_EVENT_ID' => 'evt-link-001',
        ],
        $rawJson
    );

    $response->assertStatus(200);
    $response->assertJson(['success' => true]);

    $this->assertDatabaseHas('sso_linked_accounts', [
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'linked_account_id' => 'link-acc-101',
        'subject' => 'sso-user-sub-001',
        'status' => 'ACTIVE',
    ]);

    $this->assertDatabaseHas('sso_callback_events', [
        'event_id' => 'evt-link-001',
        'event_type' => 'ACCOUNT_LINKED',
        'status' => 'PROCESSED',
    ]);
});

it('handles duplicate callback idempotently without re-execution', function () {
    $user = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    SsoCallbackEvent::create([
        'event_id' => 'evt-duplicate-002',
        'event_type' => 'ACCOUNT_LINKED',
        'status' => 'PROCESSED',
        'received_at' => now(),
        'processed_at' => now(),
    ]);

    $payload = json_encode([
        'event_id' => 'evt-duplicate-002',
        'event_type' => 'ACCOUNT_LINKED',
        'local_user_id' => $user->id,
    ]);
    $timestamp = time();
    $sigHeader = createHmacHeader($payload, $timestamp, config('sso.callback_secret'));

    $response = $this->call(
        'POST',
        '/api/sso/v1/link-callback',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PORTAL_SIGNATURE' => $sigHeader,
            'HTTP_X_EVENT_ID' => 'evt-duplicate-002',
        ],
        $payload
    );

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'message' => 'Event telah diproses sebelumnya (Idempotent OK).',
    ]);
});

it('updates linked account status on unlinked callback', function () {
    $user = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    SsoLinkedAccount::create([
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'linked_account_id' => 'link-acc-101',
        'status' => 'ACTIVE',
        'linked_at' => now(),
    ]);

    $payload = json_encode([
        'event_id' => 'evt-unlink-003',
        'event_type' => 'ACCOUNT_UNLINKED',
        'application_code' => 'WS1',
        'local_user_id' => $user->id,
    ]);
    $timestamp = time();
    $sigHeader = createHmacHeader($payload, $timestamp, config('sso.callback_secret'));

    $response = $this->call(
        'POST',
        '/api/sso/v1/unlink-callback',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PORTAL_SIGNATURE' => $sigHeader,
            'HTTP_X_EVENT_ID' => 'evt-unlink-003',
        ],
        $payload
    );

    $response->assertStatus(200);

    $this->assertDatabaseHas('sso_linked_accounts', [
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'status' => 'UNLINKED',
    ]);
});

it('rejects callback with invalid HMAC signature with 401', function () {
    $payload = json_encode(['event_id' => 'evt-bad-sig', 'event_type' => 'ACCOUNT_LINKED']);
    $badHeader = 't=' . time() . ',v1=invalid_fake_hmac_hash';

    $response = $this->call(
        'POST',
        '/api/sso/v1/link-callback',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PORTAL_SIGNATURE' => $badHeader,
        ],
        $payload
    );

    $response->assertStatus(401);
});

it('rejects callback with expired timestamp (>300s) with 401', function () {
    $payload = json_encode(['event_id' => 'evt-expired', 'event_type' => 'ACCOUNT_LINKED']);
    $expiredTime = time() - 600;
    $sigHeader = createHmacHeader($payload, $expiredTime, config('sso.callback_secret'));

    $response = $this->call(
        'POST',
        '/api/sso/v1/link-callback',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PORTAL_SIGNATURE' => $sigHeader,
        ],
        $payload
    );

    $response->assertStatus(401);
});

it('returns valid manifest JSON format on manifest endpoint', function () {
    $response = $this->getJson('/api/sso/v1/manifest');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'schema_version',
        'application' => [
            'code',
            'name',
            'description',
            'base_url',
            'icon_url',
            'is_active',
        ],
        'oidc',
        'account_linking' => [
            'supported',
            'callback_url',
            'unlink_callback_url',
            'sync_callback_url',
            'introspection_url',
            'launch_url',
        ],
        'notifications' => [
            'supported',
            'endpoint',
        ],
    ]);
    expect($response->json('application.code'))->toBe('WS1');
});

it('returns account introspection data correctly', function () {
    $user = User::create([
        'name' => 'Introspect User',
        'email' => 'intro@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    SsoLinkedAccount::create([
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'linked_account_id' => 'link-uuid-introspect',
        'status' => 'ACTIVE',
        'linked_at' => now(),
    ]);

    $response = $this->postJson('/api/sso/v1/accounts/introspect', [
        'local_user_id' => (string) $user->id,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'active' => true,
        'local_user_id' => (string) $user->id,
        'username' => 'intro@yakobus.sch.id',
        'display_name' => 'Introspect User',
        'linked' => true,
        'status' => 'ACTIVE',
    ]);
});

it('handles sync callback via compatibility typo route', function () {
    $user = User::create([
        'name' => 'Budi Sync',
        'email' => 'budisync@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);

    $payload = json_encode([
        'event_id' => 'evt-sync-typo-001',
        'event_type' => 'ACCOUNT_SYNCED',
        'application_code' => 'WS1',
        'local_user_id' => $user->id,
        'sso_name' => 'Budi Sync Updated',
        'sso_email' => 'budisync@yakobus.sch.id',
    ]);
    $timestamp = time();
    $sigHeader = createHmacHeader($payload, $timestamp, config('sso.callback_secret'));

    $response = $this->call(
        'POST',
        '/api/sso/v1/callback/sync-liked-account',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PORTAL_SIGNATURE' => $sigHeader,
            'HTTP_X_EVENT_ID' => 'evt-sync-typo-001',
        ],
        $payload
    );

    $response->assertStatus(200);
    $response->assertJson(['success' => true]);
});
