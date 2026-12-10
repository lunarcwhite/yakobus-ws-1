<?php

namespace App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\Pages;

use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\MasterFeeBinaPrestasiNonAkademikResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMasterFeeBinaPrestasiNonAkademik extends EditRecord
{
    protected static string $resource = MasterFeeBinaPrestasiNonAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
