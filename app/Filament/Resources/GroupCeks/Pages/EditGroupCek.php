<?php

namespace App\Filament\Resources\GroupCeks\Pages;

use App\Filament\Resources\GroupCeks\GroupCekResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGroupCek extends EditRecord
{
    protected static string $resource = GroupCekResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
