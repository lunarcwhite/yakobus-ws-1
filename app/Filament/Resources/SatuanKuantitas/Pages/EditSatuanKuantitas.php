<?php

namespace App\Filament\Resources\SatuanKuantitas\Pages;

use App\Filament\Resources\SatuanKuantitas\SatuanKuantitasResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSatuanKuantitas extends EditRecord
{
    protected static string $resource = SatuanKuantitasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
