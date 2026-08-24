<?php

namespace App\Filament\Resources\Defisits\Pages;

use App\Filament\Resources\Defisits\DefisitResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewDefisit extends ViewRecord
{
    protected static string $resource = DefisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
