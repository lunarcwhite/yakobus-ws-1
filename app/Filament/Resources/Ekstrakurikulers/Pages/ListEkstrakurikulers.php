<?php

namespace App\Filament\Resources\Ekstrakurikulers\Pages;

use App\Filament\Resources\Ekstrakurikulers\EkstrakurikulerResource;
use App\Services\SyncEkstrakurikulerFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEkstrakurikulers extends ListRecords
{
    protected static string $resource = EkstrakurikulerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_ekskur')
                ->label('Sync Data Ekskur')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function () {
                    SyncEkstrakurikulerFromApi::execute();
                })
                ->successNotificationTitle('Data Ekstrakurikuler berhasil disinkronkan!')
                ->failureNotificationTitle('Gagal menyinkronkan data Ekstrakurikuler!'),

            CreateAction::make()->label('Tambah Ekstrakurikuler'),
        ];
    }
}
