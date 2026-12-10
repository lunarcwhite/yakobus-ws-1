<?php

namespace App\Filament\Resources\MasterFeeBimbinganKhusus\Pages;

use App\Filament\Resources\MasterFeeBimbinganKhusus\MasterFeeBimbinganKhususResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMasterFeeBimbinganKhusus extends EditRecord
{
    protected static string $resource = MasterFeeBimbinganKhususResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
