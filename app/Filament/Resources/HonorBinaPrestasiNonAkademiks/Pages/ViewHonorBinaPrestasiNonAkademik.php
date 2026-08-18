<?php

namespace App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Pages;

use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\HonorBinaPrestasiNonAkademikResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHonorBinaPrestasiNonAkademik extends ViewRecord
{
    protected static string $resource = HonorBinaPrestasiNonAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
