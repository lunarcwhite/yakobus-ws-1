<?php

namespace App\Filament\Resources\Jenjangs\Pages;

use App\Filament\Resources\Jenjangs\JenjangResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewJenjangs extends ViewRecord
{
    protected static string $resource = JenjangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
