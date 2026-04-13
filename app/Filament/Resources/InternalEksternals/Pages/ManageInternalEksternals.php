<?php

namespace App\Filament\Resources\InternalEksternals\Pages;

use App\Filament\Resources\InternalEksternals\InternalEksternalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageInternalEksternals extends ManageRecords
{
    protected static string $resource = InternalEksternalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
