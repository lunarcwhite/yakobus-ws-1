<?php

namespace App\Filament\Resources\FaseAktifitas\Pages;

use App\Filament\Resources\FaseAktifitas\FaseAktifitasResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFaseAktifitas extends EditRecord
{
    protected static string $resource = FaseAktifitasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
