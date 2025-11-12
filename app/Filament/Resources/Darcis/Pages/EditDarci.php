<?php

namespace App\Filament\Resources\Darcis\Pages;

use App\Filament\Resources\Darcis\DarciResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDarci extends EditRecord
{
    protected static string $resource = DarciResource::class;

    protected static ?string $title = 'Ubah RACI';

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
