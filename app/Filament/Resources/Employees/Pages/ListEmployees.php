<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Utils\SyncEmployeeFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmployees extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Sync Data Pegawai')->label('Sync Data Pegawai')->action(function () {
                SyncEmployeeFromApi::syncData();
            })
                ->failureNotificationTitle('Gagal disinkronkan!')->color('danger')
                ->successNotificationTitle('Data Pegawai berhasil disinkronkan dari HR Yakobus!')->color('success'),
            CreateAction::make()->label('Tambah Pegawai'),

        ];

    }
}
