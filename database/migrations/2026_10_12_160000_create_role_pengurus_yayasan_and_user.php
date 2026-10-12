<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('users')) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create role PENGURUS_YAYASAN
        $role = Role::firstOrCreate([
            'name' => 'PENGURUS_YAYASAN',
            'guard_name' => 'web',
        ]);

        // 2. Assign all read-only permissions (ViewAny:* and View:*)
        $viewPermissions = Permission::where(function ($query) {
            $query->where('name', 'like', 'View:%')
                ->orWhere('name', 'like', 'ViewAny:%');
        })->where('guard_name', 'web')->get();

        if ($viewPermissions->isNotEmpty()) {
            $role->syncPermissions($viewPermissions);
        }

        // 3. Create akun Pengurus Yayasan
        $user = User::firstOrCreate(
            ['email' => 'pengurus_yayasan@mail.com'],
            [
                'name' => 'Pengurus Yayasan',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        if (! $user->hasRole('PENGURUS_YAYASAN')) {
            $user->assignRole($role);
        }

        // 4. Attach organization YAYASAN
        if (Schema::hasTable('organization') && Schema::hasTable('user_organization')) {
            $yayasanOrg = Organization::where('nama_organization', 'YAYASAN')->first();
            if ($yayasanOrg) {
                $user->organizations()->syncWithoutDetaching([$yayasanOrg->id]);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('users')) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $user = User::where('email', 'pengurus_yayasan@mail.com')->first();
        if ($user) {
            $user->organizations()->detach();
            $user->roles()->detach();
            $user->delete();
        }

        $role = Role::where('name', 'PENGURUS_YAYASAN')->where('guard_name', 'web')->first();
        if ($role) {
            $role->syncPermissions([]);
            $role->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
