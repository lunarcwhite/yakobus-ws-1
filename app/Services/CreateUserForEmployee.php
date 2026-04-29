<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateUserForEmployee
{
    public function execute(int $employeeId, bool $picEvent = false): void
    {
        DB::transaction(function () use ($employeeId, $picEvent) {
            $employee = Employee::lockForUpdate()->find($employeeId);
            if (! $employee || $employee->user_id) {
                return;
            }

            // Bikin email unik supaya tidak tabrakan antar nama sama
            $email = Str::slug($employee->nama, '_') . "@mail.com";

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $employee->nama,
                    // pindahkan password default ke env/config jika memungkinkan
                    'password' => Hash::make(config('app.default_employee_password', '12345678')),
                ]
            );

            if ($picEvent) {
                if (! $user->hasRole('PIC_EVENT')) {
                    $user->assignRole('PIC_EVENT');
                }
            } elseif (! $user->hasRole('PIC')) {
                $user->assignRole('PIC');
            }


            $employee->update(['user_id' => $user->id]);
        });
    }
}
