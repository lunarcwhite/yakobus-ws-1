<?php

namespace App\Filament\Resources\Defisits\Pages;

use App\Filament\Resources\Defisits\DefisitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDefisit extends CreateRecord
{
    protected static string $resource = DefisitResource::class;
    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

}
