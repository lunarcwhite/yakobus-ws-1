<?php

namespace App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\Pages;

use App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\MasterFeeBinaPrestasiAkademikResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMasterFeeBinaPrestasiAkademik extends EditRecord
{
    protected static string $resource = MasterFeeBinaPrestasiAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
