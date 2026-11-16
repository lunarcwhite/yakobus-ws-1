<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran');
            $table->boolean('is_active')->default(0);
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
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->foreignId('id_tgl_frekuensi')->nullable();
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(1);
            $table->timestamps();
        });
    }

    // Setup users schema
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

    // Setup permission tables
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

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
    }

    $superAdminRole = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);

    $downloadPermission = Permission::firstOrCreate(['name' => 'download-backup', 'guard_name' => 'web']);
    $superAdminRole->givePermissionTo($downloadPermission);

    config(['backup.backup.destination.disks' => ['local']]);
});

it('unauthenticated guest is redirected when accessing backups page', function () {
    $response = $this->get('/admin/backups');

    $response->assertRedirect('/admin/login');
});

it('non-super-admin user cannot access backups page', function () {
    $picUser = User::create([
        'name' => 'PIC User',
        'email' => 'pic_backup@test.com',
        'password' => bcrypt('secret'),
    ]);
    $picUser->assignRole('PIC');

    $response = $this->actingAs($picUser)->get('/admin/backups');

    $response->assertRedirect('/admin');
});

it('super-admin user can access backups page component successfully', function () {
    $superAdmin = User::create([
        'name' => 'Super Administrator',
        'email' => 'superadmin_backup@test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $this->actingAs($superAdmin);

    \Livewire\Livewire::test(\ShuvroRoy\FilamentSpatieLaravelBackup\Components\BackupDestinationListRecords::class)
        ->assertSuccessful()
        ->assertTableActionExists('download');
});

it('download route rejects unsigned requests with redirect or forbidden', function () {
    $superAdmin = User::create([
        'name' => 'Super Administrator',
        'email' => 'superadmin_unsigned@test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($superAdmin)->get('/admin/filament-spatie-backup/download?disk=local&path=backup.zip');

    // Invalid signature is rejected by ValidateSignature middleware
    $this->assertTrue(in_array($response->status(), [302, 403]));
});

it('super-admin with download-backup permission can stream backup download via signed URL', function () {
    Storage::fake('local');
    $backupName = config('backup.backup.name');
    $filePath = "{$backupName}/test-backup-file.zip";
    Storage::disk('local')->put($filePath, 'dummy backup zip content for streaming test');

    $superAdmin = User::create([
        'name' => 'Super Administrator',
        'email' => 'superadmin_signed@test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $signedUrl = URL::signedRoute('filament.admin.filament-spatie-backup.download', [
        'disk' => 'local',
        'path' => $filePath,
    ]);

    $response = $this->actingAs($superAdmin)->get($signedUrl);

    $response->assertSuccessful();
    $response->assertHeader('Content-Disposition', 'attachment; filename=test-backup-file.zip');
});

it('download route prevents path traversal attacks', function () {
    Storage::fake('local');

    $superAdmin = User::create([
        'name' => 'Super Administrator',
        'email' => 'superadmin_traversal@test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $signedUrl = URL::signedRoute('filament.admin.filament-spatie-backup.download', [
        'disk' => 'local',
        'path' => '../../etc/passwd',
    ]);

    $response = $this->actingAs($superAdmin)->get($signedUrl);

    $response->assertNotFound();
});
