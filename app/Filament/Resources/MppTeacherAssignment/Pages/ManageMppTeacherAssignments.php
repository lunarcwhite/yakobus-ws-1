<?php

namespace App\Filament\Resources\MppTeacherAssignment\Pages;

use App\Filament\Resources\MppTeacherAssignment\MppTeacherAssignmentResource;
use App\Services\SyncMppTeacherAssignmentsFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMppTeacherAssignments extends ManageRecords
{
    protected static string $resource = MppTeacherAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Sync MPP Teacher Assignments')
                ->label('Sync MPP Teacher Assignments')
                ->action(function () {
                    SyncMppTeacherAssignmentsFromApi::execute();
                })
                ->failureNotificationTitle('Gagal disinkronkan!')
                ->color('warning')
                ->successNotificationTitle('MPP Teacher Assignments berhasil disinkronkan dari HR Yakobus!')
                ->color('success'),
            CreateAction::make(),
        ];
    }
}
