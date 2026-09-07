<?php

namespace App\Filament\Resources\MasterFeePendalamanMateris\Pages;

use App\Filament\Resources\MasterFeePendalamanMateris\MasterFeePendalamanMateriResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMasterFeePendalamanMateri extends EditRecord
{
    protected static string $resource = MasterFeePendalamanMateriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
