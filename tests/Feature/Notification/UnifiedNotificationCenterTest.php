<?php

use App\Livewire\Topbar\UnifiedNotificationCenter;
use App\Models\Organization;
use App\Models\User;
use Livewire\Livewire;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    \Illuminate\Support\Facades\Cache::flush();
    \Illuminate\Database\Eloquent\Model::unguard();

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
            $table->unique(['id_user', 'id_organization']);
        });
    }

    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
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

    if (! Schema::hasTable('notifications')) {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }
});

test('it can mount unified notification center component successfully', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(UnifiedNotificationCenter::class)
        ->assertStatus(200)
        ->assertSet('isOpen', false)
        ->assertSet('activeTab', 'all')
        ->assertSeeHtml('unc-bell-button');
});

test('it opens and closes the slide over drawer correctly', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(UnifiedNotificationCenter::class)
        ->call('openDrawer')
        ->assertSet('isOpen', true)
        ->assertSeeHtml('unc-drawer-panel')
        ->call('closeDrawer')
        ->assertSet('isOpen', false);
});

test('it switches active tabs correctly in the drawer', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(UnifiedNotificationCenter::class)
        ->call('setTab', 'approval')
        ->assertSet('activeTab', 'approval')
        ->call('setTab', 'revision')
        ->assertSet('activeTab', 'revision')
        ->call('setTab', 'review')
        ->assertSet('activeTab', 'review')
        ->call('setTab', 'reminder')
        ->assertSet('activeTab', 'reminder');
});

test('it displays database notifications and can mark them as read', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    \Filament\Notifications\Notification::make()
        ->title('Sinkronisasi Honor WS-2 Selesai')
        ->body('Ekskur: 5 pertemuan')
        ->success()
        ->sendToDatabase($user);

    \Illuminate\Support\Facades\Cache::flush();

    expect($user->unreadNotifications()->count())->toBe(1);
    $notif = $user->unreadNotifications()->first();

    $lw = Livewire::test(UnifiedNotificationCenter::class)
        ->assertSee('Sinkronisasi Honor WS-2 Selesai')
        ->assertSee('Ekskur: 5 pertemuan');

    $lw->call('markAsRead', "db-notif-{$notif->id}");

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});

test('keuangan active hides revision and reminder tabs in drawer', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);

    $finance = User::factory()->create();
    $finance->assignRole('KEUANGAN');

    session(['active_role' => 'KEUANGAN']);
    $this->actingAs($finance);
    \Illuminate\Support\Facades\Cache::flush();

    Livewire::test(UnifiedNotificationCenter::class)
        ->assertSee('Persetujuan')
        ->assertSee('Catatan')
        ->assertDontSee('Perlu Perbaikan')
        ->assertDontSee('Pengingat');

    // Kontrol: tanpa konteks approval-only, kedua tab tetap tampil.
    $plain = User::factory()->create();
    session()->forget('active_role');
    $this->actingAs($plain);
    \Illuminate\Support\Facades\Cache::flush();

    Livewire::test(UnifiedNotificationCenter::class)
        ->assertSee('Perlu Perbaikan')
        ->assertSee('Pengingat');
});

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanNotificationSchema.php');
