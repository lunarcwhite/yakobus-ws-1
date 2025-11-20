<?php

namespace App\Filament\Resources\ProkerIsEkskurs\Pages;

use App\Filament\Resources\ProkerIsEkskurs\ProkerIsEkskurResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProkerIsEkskurs extends ManageRecords
{
    protected static string $resource = ProkerIsEkskurResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
