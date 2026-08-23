<?php

use App\Filament\Pages\Akun\AkunSso;
use App\Models\SsoLinkedAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    Model::unguard();

    // Kondisi produksi yang benar: konfigurasi SSO lengkap.
    // Dipatok nilai test agar tidak bergantung pada isi .env lokal.
    config([
        'sso.client_token' => 'test-ws1-client-token',
        'sso.callback_secret' => 'test-callback-secret',
        'sso.portal_url' => 'https://sso-portal.test',
        'sso.integration_client_id' => 'test-ws1-client',
        'sso.integration_client_secret' => 'test-ws1-secret',
    ]);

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
});

function createAkunSsoUser(): User
{
    return User::create([
        'name' => 'Pengguna Uji',
        'email' => 'akunsso@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
}

it('redirects guest to panel login when opening akun sso page', function () {
    $this->get('/admin/akun-sso')
        ->assertRedirect('/admin/login');
});

it('shows belum tertaut status for user without linked account', function () {
    $user = createAkunSsoUser();

    $this->actingAs($user);

    Livewire::withQueryParams([])
        ->test(AkunSso::class)
        ->assertSee('Belum Tertaut', false)
        ->assertSee('Kaitkan Akun dengan SSO', false)
        ->assertDontSee('belum dikonfigurasi oleh administrator', false);
});

it('shows active status and hides button when account is linked', function () {
    $user = createAkunSsoUser();

    SsoLinkedAccount::create([
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'linked_account_id' => 'link-active-001',
        'status' => 'ACTIVE',
        'sso_name' => 'Pengguna Portal',
        'sso_email' => 'portal@sso.test',
        'linked_at' => now(),
        'last_synced_at' => now(),
    ]);

    $this->actingAs($user);

    Livewire::test(AkunSso::class)
        ->assertSee('Aktif', false)
        ->assertSee('portal@sso.test', false)
        ->assertDontSee('Kaitkan Akun dengan SSO', false);
});

it('shows linking button only when configuration is complete', function () {
    $user = createAkunSsoUser();

    config(['sso.integration_client_secret' => '']);

    $this->actingAs($user);

    Livewire::test(AkunSso::class)
        ->assertSee('belum dikonfigurasi oleh administrator', false)
        ->assertDontSee('Kaitkan Akun dengan SSO', false);
});

it('shows unlinked history warning when previous link was removed', function () {
    $user = createAkunSsoUser();

    SsoLinkedAccount::create([
        'local_user_id' => $user->id,
        'application_code' => 'WS1',
        'linked_account_id' => 'link-unlinked-001',
        'status' => 'UNLINKED',
        'unlinked_at' => now(),
    ]);

    $this->actingAs($user);

    Livewire::test(AkunSso::class)
        ->assertSee('pernah diputus dari Portal SSO', false);
});

it('exposes sso error message when returning from failed initiation', function () {
    $user = createAkunSsoUser();

    $errors = new Illuminate\Support\ViewErrorBag;
    $errors->put('default', new Illuminate\Support\MessageBag([
        'sso' => 'Gagal menghubungi Portal SSO untuk penautan akun.',
    ]));

    $this->actingAs($user)->withSession(['errors' => $errors]);

    Livewire::test(AkunSso::class)
        ->assertSet('ssoError', 'Gagal menghubungi Portal SSO untuk penautan akun.')
        ->assertSee('Gagal menghubungi Portal SSO untuk penautan akun.', false);
});

it('has null sso error when returning without errors', function () {
    $user = createAkunSsoUser();

    $this->actingAs($user);

    Livewire::test(AkunSso::class)
        ->assertSet('ssoError', null);
});
