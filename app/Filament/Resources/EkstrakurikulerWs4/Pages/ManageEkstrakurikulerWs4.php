<?php

namespace App\Filament\Resources\EkstrakurikulerWs4\Pages;

use App\Filament\Resources\EkstrakurikulerWs4\EkstrakurikulerWs4Resource;
use App\Services\SyncEkstrakurikulerWs4FromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEkstrakurikulerWs4 extends ManageRecords
{
    protected static string $resource = EkstrakurikulerWs4Resource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Sync Ekstrakurikuler')
                ->label('Sync Ekstrakurikuler')
                ->action(function () {
                    SyncEkstrakurikulerWs4FromApi::execute();
                })
                ->failureNotificationTitle('Gagal disinkronkan!')
                ->color('warning')
                ->successNotificationTitle('Ekstrakurikuler berhasil disinkronkan dari HR Yakobus!')
                ->color('success'),
            CreateAction::make(),
        ];
    }
}
