<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $this->call(ShieldSeeder::class);

        // 2️Create Super Admin role
        $superAdminRole = Role::firstOrCreate(['name' => 'SUPER_ADMIN']);

        // Assign all permissions to that role
        $allPermissions = Permission::all();
        $superAdminRole->syncPermissions($allPermissions);

        // Create a Super Admin user
        $superAdminUser = User::firstOrCreate(
            ['email' => 'super_admin@mail.com'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('12345678'), // you can change this later
            ]
        );

        // 5️ Assign Super Admin role to the user
        if (! $superAdminUser->hasRole($superAdminRole)) {
            $superAdminUser->assignRole($superAdminRole);
        }

        $this->call(SumberDanaSeeder::class);
        $this->call(BackupPermissionSeeder::class);
        $this->call(MessageTemplateSeeder::class);
        $this->call(PengurusYayasanSeeder::class);
        $this->call(StatusWarnaKegiatanSeeder::class);
    }
}
