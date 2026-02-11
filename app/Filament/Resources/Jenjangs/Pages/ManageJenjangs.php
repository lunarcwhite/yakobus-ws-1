<?php

namespace App\Filament\Resources\Jenjangs\Pages;

use App\Filament\Resources\Jenjangs\JenjangResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageJenjangs extends ManageRecords
{
    protected static string $resource = JenjangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
