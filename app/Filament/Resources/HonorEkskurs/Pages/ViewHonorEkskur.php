<?php

namespace App\Filament\Resources\HonorEkskurs\Pages;

use App\Filament\Resources\HonorEkskurs\HonorEkskurResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHonorEkskur extends ViewRecord
{
    protected static string $resource = HonorEkskurResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
