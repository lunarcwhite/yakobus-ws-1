<?php

namespace App\Filament\Resources\PenjadwalanHariLiburs\Pages;

use App\Filament\Resources\PenjadwalanHariLiburs\PenjadwalanHariLiburResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenjadwalanHariLiburs extends ListRecords
{
    protected static string $resource = PenjadwalanHariLiburResource::class;

    protected function getHeaderActions(): array
    {
        return [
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
