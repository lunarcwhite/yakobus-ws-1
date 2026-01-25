<?php

namespace App\Filament\Resources\PenjadwalanHariLiburs\Pages;

use App\Filament\Resources\PenjadwalanHariLiburs\PenjadwalanHariLiburResource;
use App\Services\SyncHariLiburNasionalFromApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenjadwalanHariLiburs extends ListRecords
{
    protected static string $resource = PenjadwalanHariLiburResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Sync Data Hari Libur Nasional')->label('Sync Data Hari Libur Nasional')->action(function () {
                SyncHariLiburNasionalFromApi::execute();
            })
                ->failureNotificationTitle('Sinkronisasi gagal!')->color('danger')
                ->successNotificationTitle('Data hari libur nasional berhasil disinkronkan!')->color('success'),
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    if (empty($data['end_date'])) {
                        $data['end_date'] = $data['start_date'];
                    }

                    return $data;
                })
                ->modalHeading('Tambah Hari Libur')
                ->label('Tambah Hari Libur'),
        ];
    }
}
