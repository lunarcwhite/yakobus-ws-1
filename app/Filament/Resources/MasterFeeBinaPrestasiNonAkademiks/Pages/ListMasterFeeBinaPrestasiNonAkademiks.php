<?php

namespace App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\Pages;

use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\MasterFeeBinaPrestasiNonAkademikResource;
use App\Services\SyncMasterFeeBinaPrestasiNonAkademikFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListMasterFeeBinaPrestasiNonAkademiks extends ListRecords
{
    protected static string $resource = MasterFeeBinaPrestasiNonAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_master_bina_prestasi_non_akademik')
                ->label('Sync Master Bina Prestasi Non-Akademik')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Sync Master Bina Prestasi Non-Akademik')
                ->modalDescription('Data kegiatan dan unit akan diperbarui dari WS-2. Fee yang sudah diatur di WS-1 tidak akan ditimpa.')
                ->action(function (): void {
                    $result = SyncMasterFeeBinaPrestasiNonAkademikFromApi::execute();

                    if (! ($result['success'] ?? false)) {
                        Notification::make()
                            ->title('Sync master gagal')
                            ->body($result['error'] ?? 'Terjadi kesalahan.')
                            ->danger()
                            ->send();
                        return;
                    }

                    Notification::make()
                        ->title('Master berhasil disinkronkan')
                        ->body("{$result['synced']} kegiatan diproses dari WS-2. Fee lokal tetap dipertahankan.")
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('Tambah Master Fee'),
        ];
    }
}
