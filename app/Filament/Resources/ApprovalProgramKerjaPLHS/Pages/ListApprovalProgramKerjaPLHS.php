<?php

namespace App\Filament\Resources\ApprovalProgramKerjaPLHS\Pages;

use App\Filament\Resources\ApprovalProgramKerjaPLHS\ApprovalProgramKerjaPLHResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApprovalProgramKerjaPLHS extends ListRecords
{
    protected static string $resource = ApprovalProgramKerjaPLHResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
