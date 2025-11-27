<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\QueryException;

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
}
