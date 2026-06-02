<?php

namespace App\Filament\Resources\HonorEkskurs\Pages;

use App\Filament\Resources\HonorEkskurs\HonorEkskurResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHonorEkskur extends EditRecord
{
    protected static string $resource = HonorEkskurResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
