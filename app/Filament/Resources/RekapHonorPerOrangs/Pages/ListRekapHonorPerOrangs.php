<?php

namespace App\Filament\Resources\RekapHonorPerOrangs\Pages;

use App\Filament\Resources\RekapHonorPerOrangs\RekapHonorPerOrangResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRekapHonorPerOrangs extends ListRecords
{
    protected static string $resource = RekapHonorPerOrangResource::class;

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         CreateAction::make(),
    //     ];
    // }
}
