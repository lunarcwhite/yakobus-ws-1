<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateUserForEmployee
{
    public function execute(int $employeeId, bool $picEvent = false)
    {
        DB::transaction(function () use ($employeeId, $picEvent) {
            $employee = Employee::lockForUpdate()->find($employeeId);
            if (! $employee || $employee->user_id) {
                if ($picEvent && ! $employee->user->hasRole('PIC_EVENT')) {
                    $employee->user->assignRole('PIC_EVENT');
                }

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

            if (! $user->hasRole('PIC')) {
                $user->assignRole('PIC');
            }

            $employee->update(['user_id' => $user->id]);
        });
    }
}
