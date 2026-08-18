<?php

namespace App\Filament\Resources\HonorBinaPrestasiAkademiks\Pages;

use App\Filament\Resources\HonorBinaPrestasiAkademiks\HonorBinaPrestasiAkademikResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHonorBinaPrestasiAkademik extends EditRecord
{
    protected static string $resource = HonorBinaPrestasiAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
