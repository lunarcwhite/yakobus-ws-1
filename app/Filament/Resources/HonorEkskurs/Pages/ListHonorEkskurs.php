<?php

namespace App\Filament\Resources\HonorEkskurs\Pages;

use App\Filament\Resources\HonorEkskurs\HonorEkskurResource;
use App\Services\SyncEkstrakurikulerFromWs2Api;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListHonorEkskurs extends ListRecords
{
    protected static string $resource = HonorEkskurResource::class;

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         Action::make('Sync Data Ekstrakurikuler')
    //             ->label('Sync Data Ekstrakurikuler')
    //             ->action(function (SyncEkstrakurikulerFromWs2Api $syncService) {
    //                 try {
    //                     // Passing the default parameters matching your requested URL
    //                     $syncService->execute('0de3accd-5fa5-4bbb-b06d-b1ccc4f2d668', 3, 2026);

    //                     Notification::make()
    //                         ->title('Berhasil!')
    //                         ->body('Data Honor Ekstrakurikuler berhasil disinkronkan.')
    //                         ->success()
    //                         ->send();
    //                 } catch (\Exception $e) {
    //                     Notification::make()
    //                         ->title('Gagal disinkronkan!')
    //                         ->body($e->getMessage())
    //                         ->danger()
    //                         ->send();
    //                 }
    //             })
    //             ->color('success')
    //             ->requiresConfirmation() // Optional: Asks the user "Are you sure?" before running
    //             ->modalHeading('Sync Data dari API')
    //             ->modalDescription('Apakah Anda yakin ingin menarik data Ekstrakurikuler dari API sistem eksternal?'),
    //         // CreateAction::make()->label('Tambah Honor'),
    //     ];
    // }
}
