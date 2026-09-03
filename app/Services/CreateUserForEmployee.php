<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateUserForEmployee
{
    public function execute(int $employeeId, bool $picEvent = false, bool $picLinimasa = false)
    {
        DB::transaction(function () use ($employeeId, $picEvent, $picLinimasa) {
            $employee = Employee::lockForUpdate()->find($employeeId);
            if (! $employee || $employee->user_id) {
                if ($employee && $employee->user) {
                    if (! $employee->user->hasRole('PIC')) {
                        $employee->user->assignRole('PIC');
                    }

                    if ($picEvent && ! $employee->user->hasRole('PIC_EVENT')) {
                        $employee->user->assignRole('PIC_EVENT');
                    }

                    if ($picLinimasa && ! $employee->user->hasRole('PIC_LINIMASA')) {
                        $employee->user->assignRole('PIC_LINIMASA');
                    }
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

            if ($picEvent) {
                if (! $user->hasRole('PIC_EVENT')) {
                    $user->assignRole('PIC_EVENT');
                }
            }

            if ($picLinimasa) {
                if (! $user->hasRole('PIC_LINIMASA')) {
                    $user->assignRole('PIC_LINIMASA');
                }
            }

            // Sync organization to employee & user pivots
            if ($employee->organizations()->exists()) {
                $orgIds = $employee->organizations()->pluck('organization.id')->all();
                $user->organizations()->syncWithoutDetaching($orgIds);
            } elseif (!empty($employee->unit)) {
                $org = \App\Models\Organization::where('nama_organization', trim($employee->unit))->first();
                if ($org) {
                    $employee->organizations()->syncWithoutDetaching([$org->id]);
                    $user->organizations()->syncWithoutDetaching([$org->id]);
                }
            }

            $employee->update(['user_id' => $user->id]);
        });
    }
}
