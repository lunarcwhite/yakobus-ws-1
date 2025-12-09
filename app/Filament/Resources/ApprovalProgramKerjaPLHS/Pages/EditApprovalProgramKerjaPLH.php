<?php

namespace App\Filament\Resources\ApprovalProgramKerjaPLHS\Pages;

use App\Filament\Resources\ApprovalProgramKerjaPLHS\ApprovalProgramKerjaPLHResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditApprovalProgramKerjaPLH extends EditRecord
{
    protected static string $resource = ApprovalProgramKerjaPLHResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // DeleteAction::make(),
        ];
    }
}
