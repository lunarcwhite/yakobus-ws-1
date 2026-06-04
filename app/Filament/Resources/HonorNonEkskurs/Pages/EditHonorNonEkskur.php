<?php

namespace App\Filament\Resources\HonorNonEkskurs\Pages;

use App\Filament\Resources\HonorNonEkskurs\HonorNonEkskurResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHonorNonEkskur extends EditRecord
{
    protected static string $resource = HonorNonEkskurResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
