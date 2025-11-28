<?php

namespace App\Filament\Resources\ApprovalProgramKerjas\Pages;

use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditApprovalProgramKerja extends EditRecord
{
    protected static string $resource = ApprovalProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
