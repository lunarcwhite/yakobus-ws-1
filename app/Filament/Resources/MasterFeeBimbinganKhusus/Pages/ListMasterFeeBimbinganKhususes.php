<?php

namespace App\Filament\Resources\MasterFeeBimbinganKhusus\Pages;

use App\Filament\Resources\MasterFeeBimbinganKhusus\MasterFeeBimbinganKhususResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterFeeBimbinganKhususes extends ListRecords
{
    protected static string $resource = MasterFeeBimbinganKhususResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah Master Fee')];
    }
}
