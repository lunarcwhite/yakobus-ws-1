<?php

namespace App\Filament\Resources\MasterFeeBimbinganKhusus\Pages;

use App\Filament\Resources\MasterFeeBimbinganKhusus\MasterFeeBimbinganKhususResource;
use App\Services\SyncMasterFeeBimbinganKhususFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListMasterFeeBimbinganKhususes extends ListRecords
{
    protected static string $resource = MasterFeeBimbinganKhususResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_master_bimbingan_khusus')
                ->label('Sync Master Bimbingan Khusus')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Sync Master Bimbingan Khusus')
                ->modalDescription('Data program Bimbingan Khusus dan unit akan diperbarui dari WS-2. Fee yang sudah diatur di WS-1 tidak akan ditimpa.')
                ->action(function (): void {
                    $result = SyncMasterFeeBimbinganKhususFromApi::execute();

                    if (! ($result['success'] ?? false)) {
                        Notification::make()->title('Sync master gagal')->body($result['error'] ?? 'Terjadi kesalahan.')->danger()->send();
                        return;
                    }

                    Notification::make()->title('Master berhasil disinkronkan')
                        ->body("{$result['synced']} program Bimbingan Khusus diproses dari WS-2. Fee lokal tetap dipertahankan.")
                        ->success()->send();
                }),
            CreateAction::make()->label('Tambah Master Fee'),
        ];
    }
}
