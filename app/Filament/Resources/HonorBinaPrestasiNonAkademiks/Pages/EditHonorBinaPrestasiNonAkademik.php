<?php

namespace App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Pages;

use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\HonorBinaPrestasiNonAkademikResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHonorBinaPrestasiNonAkademik extends EditRecord
{
    protected static string $resource = HonorBinaPrestasiNonAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
