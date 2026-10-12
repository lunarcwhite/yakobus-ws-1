<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PengurusYayasanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create or get role PENGURUS_YAYASAN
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

        // 3. Create or update akun Pengurus Yayasan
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
}
