<?php

namespace App\Filament\Resources\ApprovalProposals\Pages;

use App\Filament\Resources\ApprovalProposals\ApprovalProposalResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewApprovalProposal extends ViewRecord
{
    protected static string $resource = ApprovalProposalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
