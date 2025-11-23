<?php

namespace App\Filament\Resources\Honors\Pages;

use App\Filament\Resources\Honors\HonorResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHonor extends EditRecord
{
    protected static string $resource = HonorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
