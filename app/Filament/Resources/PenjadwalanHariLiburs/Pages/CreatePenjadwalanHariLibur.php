<?php

namespace App\Filament\Resources\PenjadwalanHariLiburs\Pages;

use App\Filament\Resources\PenjadwalanHariLiburs\PenjadwalanHariLiburResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePenjadwalanHariLibur extends CreateRecord
{
    protected static string $resource = PenjadwalanHariLiburResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
