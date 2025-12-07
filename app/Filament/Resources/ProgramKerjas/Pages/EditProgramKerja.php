<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Employee;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EditProgramKerja extends EditRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Ubah Desain Program Kerja';

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->action(function ($record, DeleteAction $action) {
                    try {
                        $record->delete();

                        $action->success();
                    } catch (QueryException $exception) {
                        if ($exception->getCode() === '23000') {
                            Notification::make()
                                ->danger()
                                ->title('Gagal Menghapus')
                                ->body('Program Kerja ini tidak bisa dihapus karena masih memiliki data terkait.')
                                ->persistent()
                                ->send();

                            return;
                        }

                        throw $exception;
                    }
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {

        $record->update($data);

        $repeaterItems = $data['aktor'] ?? $this->data['aktor'] ?? [];

        if (! empty($repeaterItems) && is_array($repeaterItems)) {

            foreach ($repeaterItems as $item) {

                if (isset($item['is_locked2']) && $item['is_locked2']) {

                    $employeeId = $item['id_employee'] ?? null;

                    if ($employeeId) {
                        $this->ensureEmployeeHasUser($employeeId);
                    }
                }
            }
        }

        return $record;
    }

    // This is the same logic as Create, strictly creating/linking if missing
    protected function ensureEmployeeHasUser($employeeId)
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

                $employee->update(['user_id' => $user->id]);
            } else {

                $employee->update(['user_id' => $existingUser->id]);

                if (! $existingUser->hasRole('PIC')) {
                    $existingUser->assignRole('PIC');
                }
            }
        }
    }

    protected function afterFill(): void
    {
        $this->data['proker_pembinaan'] =
            $this->record->prokerPengembanganPembinaanHR()->exists();
    }

    protected function afterSave(): void
    {
        $data = $this->data;
        $record = $this->record;

        if ($data['proker_pembinaan']) {
            // Jika checkbox = true → buat/update relasi
            $record->prokerPengembanganPembinaanHR()->updateOrCreate(
                [], // hasOne melalui foreign key id_program_kerja
                ['id_program_kerja' => $record->id]
            );
        } else {
            // Jika checkbox = false → hapus relasi jika ada
            $record->prokerPengembanganPembinaanHR()?->delete();
        }
    }
}
