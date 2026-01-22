<?php

namespace App\Traits;

use App\Models\User;
use App\Models\Employee;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

trait HandlesProgramKerjaLogic
{
    protected function createUserForEmployee($employeeId): void
    {
        $employee = Employee::find($employeeId);
        if (!$employee || $employee->user_id) return;

        // Gunakan updateOrCreate untuk efisiensi
        $email = Str::lower(str_replace(' ', '_', $employee->nama)) . '@mail.com';

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $employee->nama,
                'password' => Hash::make('12345678'),
            ]
        );

        if ($user->wasRecentlyCreated) {
            $user->assignRole('PIC');
        }

        $employee->update(['user_id' => $user->id]);
    }

    // Anda bisa memindahkan fungsi $formatDate dan $formatDateOnly ke sini jika ingin dipakai di tempat lain
}
