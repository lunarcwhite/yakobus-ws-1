<?php

namespace App\Filament\Resources\PenjadwalanHariPondasis\Pages;

use App\Filament\Resources\PenjadwalanHariPondasis\PenjadwalanHariPondasiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenjadwalanHariPondasis extends ListRecords
{
    protected static string $resource = PenjadwalanHariPondasiResource::class;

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
                ->label('Tambah Hari Penting Foundation Board')->modalHeading('Tambah Hari Penting Foundation Board'),
        ];
    }
}
