<?php

namespace App\Filament\Resources\SumberDanas\Pages;

use App\Filament\Resources\SumberDanas\SumberDanaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSumberDanas extends ManageRecords
{
    protected static string $resource = SumberDanaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
