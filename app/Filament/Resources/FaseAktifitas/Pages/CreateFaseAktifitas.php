<?php

namespace App\Filament\Resources\FaseAktifitas\Pages;

use App\Filament\Resources\FaseAktifitas\FaseAktifitasResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFaseAktifitas extends CreateRecord
{
    protected static string $resource = FaseAktifitasResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
