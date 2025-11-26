<?php

namespace App\Filament\Resources\PeranPanitias\Pages;

use App\Filament\Resources\PeranPanitias\PeranPanitiaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePeranPanitias extends ManageRecords
{
    protected static string $resource = PeranPanitiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
