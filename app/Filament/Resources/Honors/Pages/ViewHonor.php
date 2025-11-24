<?php

namespace App\Filament\Resources\Honors\Pages;

use App\Filament\Resources\Honors\HonorResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHonor extends ViewRecord
{
    protected static string $resource = HonorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
