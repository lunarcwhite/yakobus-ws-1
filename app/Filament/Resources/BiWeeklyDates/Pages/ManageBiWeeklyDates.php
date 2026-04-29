<?php

namespace App\Filament\Resources\BiWeeklyDates\Pages;

use App\Filament\Resources\BiWeeklyDates\BiWeeklyDatesResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBiWeeklyDates extends ManageRecords
{
    protected static string $resource = BiWeeklyDatesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
