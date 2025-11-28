<?php

namespace App\Filament\Resources\ApprovalProgramKerjas\Pages;

use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewApprovalProgramKerja extends ViewRecord
{
    protected static string $resource = ApprovalProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
