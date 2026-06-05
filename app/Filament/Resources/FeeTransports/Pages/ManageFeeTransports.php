<?php

namespace App\Filament\Resources\FeeTransports\Pages;

use App\Filament\Resources\FeeTransports\FeeTransportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFeeTransports extends ManageRecords
{
    protected static string $resource = FeeTransportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
