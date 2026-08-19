<?php

namespace App\Imports;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Spatie\Permission\Models\Role;

class UsersImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {

        foreach ($collection as $row) {
            $name = $row['name'] ?? null;
            $email = $row['email'] ?? null;
            $password = $row['password'] ?? null;
            $organizationName = $row['id_organization'] ?? null;
            $level = $row['level'] ?? null;

            // Skip invalid rows early
            if (! $name || ! $email || ! $password || ! $organizationName) {
                continue;
            }

            // Find organization safely
            $organization = Organization::where('nama_organization', $organizationName)->first();

            // Check or create user safely
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($password),
                ]
            );

            if ($organization) {
                $user->organizations()->syncWithoutDetaching([$organization->id]);
            }

            $lowerLevel = strtolower($level ?? '');
            if ($lowerLevel === 'unit') {
                $role = Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
                $user->assignRole($role->name);
            } elseif ($lowerLevel === 'kepala_unit') {
                $role = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
                $user->assignRole($role->name);
            } elseif ($lowerLevel === 'pic') {
                $role = Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
                $user->assignRole($role->name);
            }

            // // Ensure role exists
            // $role = Role::firstOrCreate([
            //     'name' => $organization->nama_organization,
            //     'guard_name' => 'web',
            // ]);

            // // Assign the role to user
            // if (! $user->hasRole($role->name)) {
            //     $user->assignRole($role->name);
            // }
        }
    }
}
