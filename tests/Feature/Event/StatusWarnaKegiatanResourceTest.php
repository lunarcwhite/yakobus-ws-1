<?php

namespace Tests\Feature\Event;

use App\Filament\Resources\StatusWarnaKegiatans\Pages\ListStatusWarnaKegiatans;
use App\Filament\Resources\StatusWarnaKegiatans\Schemas\StatusWarnaKegiatanForm;
use App\Filament\Resources\StatusWarnaKegiatans\StatusWarnaKegiatanResource;
use App\Filament\Resources\StatusWarnaKegiatans\Tables\StatusWarnaKegiatansTable;
use App\Models\StatusWarnaKegiatan;
use App\Models\User;
use App\Policies\StatusWarnaKegiatanPolicy;
use Database\Seeders\StatusWarnaKegiatanSeeder;
use Filament\Schemas\Schema as FilamentSchema;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StatusWarnaKegiatanResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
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

        if (!Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->primary(['role_id', 'model_id', 'model_type']);
            });
        }

        if (!Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->unsignedBigInteger('role_id');
                $table->primary(['permission_id', 'role_id']);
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

        Schema::dropIfExists('status_warna_kegiatans');
        $migrationStatus = require database_path('migrations/2026_10_13_140000_create_status_warna_kegiatans_table.php');
        $migrationStatus->up();

        $migrationHex = require database_path('migrations/2026_10_13_160000_add_kode_hex_to_status_warna_kegiatans_table.php');
        $migrationHex->up();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('status_warna_kegiatans');
        parent::tearDown();
    }

    protected function createTableInstance(): Table
    {
        $livewire = app(ListStatusWarnaKegiatans::class);

        return Table::make($livewire);
    }

    public function test_resource_configuration(): void
    {
        $this->assertEquals(StatusWarnaKegiatan::class, StatusWarnaKegiatanResource::getModel());
        $this->assertEquals('Status Warna Kegiatan', StatusWarnaKegiatanResource::getNavigationLabel());
        $this->assertEquals('Penjadwalan', StatusWarnaKegiatanResource::getNavigationGroup());

        $pages = StatusWarnaKegiatanResource::getPages();
        $this->assertArrayHasKey('index', $pages);
        $this->assertArrayHasKey('create', $pages);
        $this->assertArrayHasKey('edit', $pages);
    }

    public function test_form_and_table_can_be_configured_without_errors(): void
    {
        $schema = new FilamentSchema();
        $configuredSchema = StatusWarnaKegiatanForm::configure($schema);
        $this->assertNotEmpty($configuredSchema->getComponents());

        $table = $this->createTableInstance();
        $configuredTable = StatusWarnaKegiatansTable::configure($table);
        $this->assertNotEmpty($configuredTable->getColumns());

        $columns = $configuredTable->getColumns();
        $this->assertArrayHasKey('kode_hex', $columns);
        $this->assertArrayHasKey('status', $columns);
        $this->assertArrayHasKey('makna', $columns);
        $this->assertArrayHasKey('masuk_grid', $columns);
        $this->assertArrayHasKey('dihitung_sebagai_hari_terdampak', $columns);
        $this->assertArrayHasKey('contoh', $columns);
        $this->assertArrayHasKey('cara_baca', $columns);
    }

    public function test_reactive_badge_closures_evaluate_correctly(): void
    {
        $table = $this->createTableInstance();
        $configuredTable = StatusWarnaKegiatansTable::configure($table);
        $columns = $configuredTable->getColumns();

        $masukGridCol = $columns['masuk_grid'];

        // Testing reactive closure evaluations
        $this->assertEquals('success', $masukGridCol->getColor('Ya'));
        $this->assertEquals('success', $masukGridCol->getColor('Ya, sebagai warning'));
        $this->assertEquals('gray', $masukGridCol->getColor('Tidak di grid utama'));
        $this->assertEquals('warning', $masukGridCol->getColor('Mungkin'));

        $terdampakCol = $columns['dihitung_sebagai_hari_terdampak'];

        $this->assertEquals('danger', $terdampakCol->getColor('Ya'));
        $this->assertEquals('warning', $terdampakCol->getColor('Belum'));
        $this->assertEquals('gray', $terdampakCol->getColor('Tidak'));
        $this->assertEquals('gray', $terdampakCol->getColor('Tidak sebagai alarm merah'));
    }

    public function test_policy_authorizes_super_admin(): void
    {
        $superAdminRole = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
        $user = User::create([
            'name' => 'Super Admin User',
            'email' => 'superadmin@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($superAdminRole);

        $policy = new StatusWarnaKegiatanPolicy();
        $model = new StatusWarnaKegiatan();

        $this->assertTrue($policy->viewAny($user));
        $this->assertTrue($policy->view($user, $model));
        $this->assertTrue($policy->create($user));
        $this->assertTrue($policy->update($user, $model));
        $this->assertTrue($policy->delete($user, $model));
    }

    public function test_livewire_list_page_renders_seeded_records(): void
    {
        $this->seed(StatusWarnaKegiatanSeeder::class);

        $superAdminRole = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
        $user = User::create([
            'name' => 'Super Admin User',
            'email' => 'superadmin2@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($superAdminRole);
        $this->actingAs($user);

        Livewire::test(ListStatusWarnaKegiatans::class)
            ->assertSuccessful()
            ->assertSee('MERAH - Blocking')
            ->assertSee('BIRU - Routine / Embedded / Academic Replacement')
            ->assertSee('KUNING - Perlu Detail')
            ->assertSee('ABU-ABU - False Conflict');
    }
}
