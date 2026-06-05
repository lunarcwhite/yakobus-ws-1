<?php

namespace App\Filament\Resources\BranchKelas\Pages;

use App\Filament\Resources\BranchKelas\BranchKelasResource;
use App\Services\SyncBranchKelasFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBranchKelas extends ManageRecords
{
    protected static string $resource = BranchKelasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Sync Branch Kelas')
                ->label('Sync Branch Kelas')
                ->action(function () {
                    SyncBranchKelasFromApi::execute();
                })
                ->failureNotificationTitle('Gagal disinkronkan!')
                ->color('warning')
                ->successNotificationTitle('Branch Kelas berhasil disinkronkan dari HR Yakobus!')
                ->color('success'),
            CreateAction::make(),
        ];
    }
}
