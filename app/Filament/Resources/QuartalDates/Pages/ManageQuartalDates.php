<?php

namespace App\Filament\Resources\QuartalDates\Pages;

use App\Filament\Resources\QuartalDates\QuartalDateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageQuartalDates extends ManageRecords
{
    protected static string $resource = QuartalDateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
