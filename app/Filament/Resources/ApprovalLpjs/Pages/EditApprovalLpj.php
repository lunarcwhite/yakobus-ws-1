<?php

namespace App\Filament\Resources\ApprovalLpjs\Pages;

use App\Filament\Resources\ApprovalLpjs\ApprovalLpjResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditApprovalLpj extends EditRecord
{
    protected static string $resource = ApprovalLpjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
