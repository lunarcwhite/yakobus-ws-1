<?php

namespace App\Filament\Resources\HonorPendalamanMateris\Pages;

use App\Filament\Resources\HonorPendalamanMateris\HonorPendalamanMateriResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHonorPendalamanMateri extends ViewRecord
{
    protected static string $resource = HonorPendalamanMateriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
