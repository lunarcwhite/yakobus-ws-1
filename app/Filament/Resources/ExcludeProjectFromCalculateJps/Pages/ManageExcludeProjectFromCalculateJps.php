<?php

namespace App\Filament\Resources\ExcludeProjectFromCalculateJps\Pages;

use App\Filament\Resources\ExcludeProjectFromCalculateJps\ExcludeProjectFromCalculateJpResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageExcludeProjectFromCalculateJps extends ManageRecords
{
    protected static string $resource = ExcludeProjectFromCalculateJpResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
