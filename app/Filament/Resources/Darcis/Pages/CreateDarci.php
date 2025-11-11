<?php

namespace App\Filament\Resources\Darcis\Pages;

use App\Filament\Resources\Darcis\DarciResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDarci extends CreateRecord
{
    protected static string $resource = DarciResource::class;

    protected static ?string $title = 'Buat ARCI';
}
