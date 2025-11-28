<?php

namespace App\Filament\Resources\ApprovalProgramKerjas\Pages;

use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApprovalProgramKerjas extends ListRecords
{
    protected static string $resource = ApprovalProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
