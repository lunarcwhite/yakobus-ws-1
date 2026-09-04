<?php

namespace App\Filament\Resources\MasterFeePendalamanMateris\Pages;

use App\Filament\Resources\MasterFeePendalamanMateris\MasterFeePendalamanMateriResource;
use App\Services\SyncMasterFeePendalamanMateriFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListMasterFeePendalamanMateris extends ListRecords
{
    protected static string $resource = MasterFeePendalamanMateriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_master_pendalaman_materi')
                ->label('Sync Master PM')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Sync Master Pendalaman Materi')
                ->modalDescription('Data program PM dan unit akan diperbarui dari WS-2. Fee yang sudah diatur di WS-1 tidak akan ditimpa.')
                ->action(function (): void {
                    $result = SyncMasterFeePendalamanMateriFromApi::execute();

                    if (! ($result['success'] ?? false)) {
                        Notification::make()->title('Sync master gagal')->body($result['error'] ?? 'Terjadi kesalahan.')->danger()->send();
                        return;
                    }

                    Notification::make()->title('Master berhasil disinkronkan')
                        ->body("{$result['synced']} program PM diproses dari WS-2. Fee lokal tetap dipertahankan.")
                        ->success()->send();
                }),
            CreateAction::make()->label('Tambah Master Fee'),
        ];
    }
}
