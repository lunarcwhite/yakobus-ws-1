<?php

namespace App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\Pages;

use App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\MasterFeeBinaPrestasiAkademikResource;
use App\Services\SyncMasterFeeBinaPrestasiAkademikFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListMasterFeeBinaPrestasiAkademiks extends ListRecords
{
    protected static string $resource = MasterFeeBinaPrestasiAkademikResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_master_bina_prestasi')
                ->label('Sync Master Bina Prestasi')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Sync Master Bina Prestasi Akademik')
                ->modalDescription('Data kegiatan dan unit akan diperbarui dari WS-2. Fee yang sudah diatur di WS-1 tidak akan ditimpa.')
                ->action(function (): void {
                    $result = SyncMasterFeeBinaPrestasiAkademikFromApi::execute();

                    if (! ($result['success'] ?? false)) {
                        Notification::make()->title('Sync master gagal')->body($result['error'] ?? 'Terjadi kesalahan.')->danger()->send();
                        return;
                    }

                    Notification::make()->title('Master berhasil disinkronkan')
                        ->body("{$result['synced']} kegiatan diproses dari WS-2. Fee lokal tetap dipertahankan.")
                        ->success()->send();
                }),
            CreateAction::make()->label('Tambah Master Fee'),
        ];
    }
}
