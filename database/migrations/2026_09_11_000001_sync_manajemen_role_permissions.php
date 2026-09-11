<?php

use Illuminate\Database\Migrations\Migration;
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
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'MANAJEMEN', 'guard_name' => 'web']);

        $permissions = [
            // Program Kerja & Project Report
            'ViewAny:ProgramKerja',
            'View:ProgramKerja',
            'View:ProjectReport',

            // LPJ Event
            'View:LpjEvent',
            'View:ListFrekuensiLpj',

            // Realisasi Anggaran
            'ViewAny:RealisasiAnggaran',
            'View:RealisasiAnggaran',
            'Create:RealisasiAnggaran',
            'Update:RealisasiAnggaran',
            'Delete:RealisasiAnggaran',

            // Honor Non Ekskur
            'ViewAny:HonorNonEkskur',
            'View:HonorNonEkskur',
            'Create:HonorNonEkskur',
            'Update:HonorNonEkskur',
            'Delete:HonorNonEkskur',
        ];

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);

            if (! $role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::where(['name' => 'MANAJEMEN', 'guard_name' => 'web'])->first();

        if ($role) {
            $permissions = [
                'ViewAny:ProgramKerja',
                'View:ProgramKerja',
                'View:ProjectReport',
                'View:LpjEvent',
                'View:ListFrekuensiLpj',
                'ViewAny:RealisasiAnggaran',
                'View:RealisasiAnggaran',
                'Create:RealisasiAnggaran',
                'Update:RealisasiAnggaran',
                'Delete:RealisasiAnggaran',
                'ViewAny:HonorNonEkskur',
                'View:HonorNonEkskur',
                'Create:HonorNonEkskur',
                'Update:HonorNonEkskur',
                'Delete:HonorNonEkskur',
            ];

            foreach ($permissions as $permissionName) {
                if ($role->hasPermissionTo($permissionName)) {
                    $role->revokePermissionTo($permissionName);
                }
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
