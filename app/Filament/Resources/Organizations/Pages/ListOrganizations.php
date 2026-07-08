<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Services\SyncOrganizationFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrganizations extends ListRecords
{
    protected static string $resource = OrganizationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Sync Data Unit')
                ->visible(auth()->user()->hasRole('SUPER_ADMIN'))
                ->label('Sync Data Unit')
                ->action(function () {
                    SyncOrganizationFromApi::execute();
                })
                ->failureNotificationTitle('Gagal disinkronkan!')->color('danger')
                ->successNotificationTitle('Data Unit berhasil disinkronkan dari HR Yakobus!')->color('success'),
            CreateAction::make()->label('Tambah Unit/division'),
        ];
    }
}
