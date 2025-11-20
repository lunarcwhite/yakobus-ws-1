<?php

namespace App\Filament\Resources\ApprovalLpjs\Pages;

use App\Filament\Resources\ApprovalLpjs\ApprovalLpjResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewApprovalLpj extends ViewRecord
{
    protected static string $resource = ApprovalLpjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
