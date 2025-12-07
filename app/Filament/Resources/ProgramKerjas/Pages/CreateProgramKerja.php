<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateProgramKerja extends CreateRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Buat Desain Program Kerja';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        // Use user's organization if available
        if ($user && $user->id_organization) {
            $data['id_organization'] = $user->id_organization;
        } else {
            // Fallback: find the SUPER_ADMIN organization, or pick a random one if not found
            $data['id_organization'] = Organization::where('nama_organization', 'SUPER_ADMIN')->value('id')
                ?? Organization::inRandomOrder()->value('id');
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function afterCreate(): void
    {
        $data = $this->data;

        if (! empty($data['aktor']) && is_array($data['aktor'])) {

            foreach ($data['aktor'] as $item) {

                if (isset($item['is_locked2']) && $item['is_locked2']) {

                    $employeeId = $item['id_employee'] ?? null;

                    if ($employeeId) {
                        $this->createUserForEmployee($employeeId);
                    }
                }
            }
        }
    }

    protected function createUserForEmployee($employeeId)
    {
        $employee = Employee::find($employeeId);

        if ($employee && ! $employee->user_id) {

            $cleanName = Str::lower($employee->nama);
            $email = str_replace(' ', '_', $cleanName) . '@mail.com';

            $existingUser = User::where('email', $email)->first();

            if (! $existingUser) {

                $user = User::create([
                    'name' => $employee->nama,
                    'email' => $email,
                    'password' => Hash::make('12345678'),

                ]);

                $user->assignRole('PIC');

                $employee->update([
                    'user_id' => $user->id,
                ]);
            } else {

                $employee->update([
                    'user_id' => $existingUser->id,
                ]);
            }
        }
    }

    protected function afterSave(): void
    {
        $data = $this->data;
        $record = $this->record;

        if ($data['proker_pembinaan']) {
            // Jika checkbox true, buat atau update relasi
            $record->prokerPengembanganPembinaanHR()->updateOrCreate(
                [], // hasOne -> kosongkan kondisi
                ['id_program_kerja' => $record->id]
            );
        } else {
            // Jika checkbox false, hapus relasinya jika ada
            $record->prokerPengembanganPembinaanHR()?->delete();
        }
    }
}
