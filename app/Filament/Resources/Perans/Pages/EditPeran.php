<?php

namespace App\Filament\Resources\Perans\Pages;

use App\Filament\Resources\Perans\PeranResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPeran extends EditRecord
{
    protected static string $resource = PeranResource::class;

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
