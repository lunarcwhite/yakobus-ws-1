<?php

namespace App\Filament\Resources\Defisits\Pages;

use App\Filament\Resources\Defisits\DefisitResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditDefisit extends EditRecord
{
    protected static string $resource = DefisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
