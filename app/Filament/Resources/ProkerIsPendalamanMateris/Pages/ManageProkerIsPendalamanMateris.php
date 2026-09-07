<?php

namespace App\Filament\Resources\ProkerIsPendalamanMateris\Pages;

use App\Filament\Resources\ProkerIsPendalamanMateris\ProkerIsPendalamanMateriResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProkerIsPendalamanMateris extends ManageRecords
{
    protected static string $resource = ProkerIsPendalamanMateriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
