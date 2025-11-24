<?php

namespace App\Filament\Resources\JabatanPanitias\Pages;

use App\Filament\Resources\JabatanPanitias\JabatanPanitiaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageJabatanPanitias extends ManageRecords
{
    protected static string $resource = JabatanPanitiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
