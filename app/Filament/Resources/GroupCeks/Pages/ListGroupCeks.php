<?php

namespace App\Filament\Resources\GroupCeks\Pages;

use App\Filament\Resources\GroupCeks\GroupCekResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGroupCeks extends ListRecords
{
    protected static string $resource = GroupCekResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
