<?php

namespace App\Filament\Resources\ApprovalLpjs\Pages;

use App\Filament\Resources\ApprovalLpjs\ApprovalLpjResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApprovalLpjs extends ListRecords
{
    protected static string $resource = ApprovalLpjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
