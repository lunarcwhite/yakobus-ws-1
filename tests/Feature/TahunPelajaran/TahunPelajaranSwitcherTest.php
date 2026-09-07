<?php

use App\Livewire\Topbar\TahunPelajaranSwitcher;
use App\Models\TahunPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password')->nullable();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table) {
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

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(0);
        $table->timestamps();
    });

    Role::create(['name' => 'SUPER_ADMIN']);
    Role::create(['name' => 'KEPALA_UNIT']);
    Role::create(['name' => 'PIC']);
    Role::create(['name' => 'PIC_EVENT']);
    Role::create(['name' => 'PIC_LINIMASA']);
});

test('TahunPelajaranSwitcher allows privileged roles to switch year and reset to active', function () {
    $tp1 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $admin = User::create(['name' => 'Admin User', 'email' => 'admin@example.com']);
    $admin->assignRole('SUPER_ADMIN');

    $this->actingAs($admin);

    Livewire::test(TahunPelajaranSwitcher::class)
        ->assertSet('canAccess', true)
        ->assertSee('2025/2026')
        ->call('switchYear', (string) $tp1->id);

    expect(session('tahun_pelajaran_aktif'))->toBe($tp1->id);

    // Reset
    Livewire::test(TahunPelajaranSwitcher::class)
        ->assertSet('isOverridden', true)
        ->call('switchYear', 'ACTIVE');

    expect(session()->has('tahun_pelajaran_aktif'))->toBeFalse();
});

test('TahunPelajaranSwitcher hides dropdown and prevents year switching for restricted roles', function () {
    $tp1 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $pic = User::create(['name' => 'PIC User', 'email' => 'pic@example.com']);
    $pic->assignRole('PIC');

    $this->actingAs($pic);

    Livewire::test(TahunPelajaranSwitcher::class)
        ->assertSet('canAccess', false)
        ->call('switchYear', (string) $tp1->id);

    // Session must not be set
    expect(session()->has('tahun_pelajaran_aktif'))->toBeFalse();
});

test('TahunPelajaranSwitcher allows multi-role user when focusing managerial role and restricts when focusing PIC', function () {
    $tp1 = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => false]);
    $tp2 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $multiUser = User::create(['name' => 'Kepala Unit and PIC', 'email' => 'ku_pic@example.com']);
    $multiUser->assignRole(['KEPALA_UNIT', 'PIC']);

    $this->actingAs($multiUser);

    // 1. Saat mode default / ALL -> memiliki KEPALA_UNIT, canAccess harus true
    session()->forget('active_role');
    Livewire::test(TahunPelajaranSwitcher::class)
        ->assertSet('canAccess', true)
        ->call('switchYear', (string) $tp1->id);

    expect(session('tahun_pelajaran_aktif'))->toBe($tp1->id);

    // 2. Saat user memilih fokus KEPALA_UNIT -> canAccess tetap true
    session(['active_role' => 'KEPALA_UNIT']);
    Livewire::test(TahunPelajaranSwitcher::class)
        ->assertSet('canAccess', true);

    // 3. Saat user beralih ke fokus peran PIC -> canAccess harus false dan blokir switchYear
    session(['active_role' => 'PIC']);
    Livewire::test(TahunPelajaranSwitcher::class)
        ->assertSet('canAccess', false)
        ->call('switchYear', (string) $tp2->id);

    // Session tetap tp1 karena call switchYear ditolak saat mode PIC
    expect(session('tahun_pelajaran_aktif'))->toBe($tp1->id);
});

