<?php

namespace App\Filament\Resources\Honors\Pages;

use App\Filament\Resources\Honors\HonorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHonors extends ListRecords
{
    protected static string $resource = HonorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Honor'),
        ];
    }
}
