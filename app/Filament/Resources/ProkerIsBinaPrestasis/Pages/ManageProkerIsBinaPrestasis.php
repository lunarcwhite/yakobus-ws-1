<?php

namespace App\Filament\Resources\ProkerIsBinaPrestasis\Pages;

use App\Filament\Resources\ProkerIsBinaPrestasis\ProkerIsBinaPrestasiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProkerIsBinaPrestasis extends ManageRecords
{
    protected static string $resource = ProkerIsBinaPrestasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
