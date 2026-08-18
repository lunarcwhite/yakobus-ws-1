<?php

namespace App\Filament\Resources\HonorBinaPrestasiAkademiks\Pages;

use App\Filament\Resources\HonorBinaPrestasiAkademiks\HonorBinaPrestasiAkademikResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHonorBinaPrestasiAkademik extends ViewRecord
{
    protected static string $resource = HonorBinaPrestasiAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
