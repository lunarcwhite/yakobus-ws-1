<?php

namespace App\Filament\Resources\ApprovalProposals\Pages;

use App\Filament\Resources\ApprovalProposals\ApprovalProposalResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditApprovalProposal extends EditRecord
{
    protected static string $resource = ApprovalProposalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
