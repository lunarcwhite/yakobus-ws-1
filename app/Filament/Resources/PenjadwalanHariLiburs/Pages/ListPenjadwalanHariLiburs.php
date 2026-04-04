<?php

namespace App\Filament\Resources\PenjadwalanHariLiburs\Pages;

use App\Filament\Resources\PenjadwalanHariLiburs\PenjadwalanHariLiburResource;
use App\Imports\HariLiburImport;
use App\Models\PenjadwalanEfektif;
use App\Services\SyncHariLiburNasionalFromApi;
use Carbon\CarbonPeriod;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ListPenjadwalanHariLiburs extends ListRecords
{
    protected static string $resource = PenjadwalanHariLiburResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Action::make('Sync Data Hari Libur Nasional')->label('Sync Data Hari Libur Nasional')->action(function () {
            //     SyncHariLiburNasionalFromApi::execute();
            // })
            //     ->failureNotificationTitle('Sinkronisasi gagal!')->color('danger')
            //     ->successNotificationTitle('Data hari libur nasional berhasil disinkronkan!')->color('success'),
            ExcelImportAction::make()
                ->use(HariLiburImport::class)
                ->sampleFileExcel(
                    url: url('excel/hari_libur'),
                    sampleButtonLabel: 'Download Sample Excel',
                    customiseActionUsing: fn(Action $action) => $action->color('secondary')
                        ->icon('heroicon-m-clipboard')
                        ->requiresConfirmation(),
                )
                ->label('Import Excel Data Hari Libur')
                ->modelLabel('')
                ->modalDescription('Import data ke database dari file Excel.')
                ->color('success')
                ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    if (empty($data['end_date'])) {
                        $data['end_date'] = $data['start_date'];
                    }

                    return $data;
                })
                ->using(function (array $data, string $model): Model {

                    return DB::transaction(function () use ($data, $model) {

                        PenjadwalanEfektif::whereBetween('tanggal_mulai', [
                            $data['start_date'],
                            $data['end_date'],
                        ])->delete();

                        return $model::create($data);
                    });
                })
                ->modalHeading('Tambah Hari Libur')
                ->label('Tambah Hari Libur'),
        ];
    }
}
