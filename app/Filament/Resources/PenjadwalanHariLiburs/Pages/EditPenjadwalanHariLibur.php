<?php

namespace App\Filament\Resources\PenjadwalanHariLiburs\Pages;

use App\Filament\Resources\PenjadwalanHariLiburs\PenjadwalanHariLiburResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPenjadwalanHariLibur extends EditRecord
{
    protected static string $resource = PenjadwalanHariLiburResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            // DeleteAction::make(),
        ];
    }
}
