<?php

namespace App\Filament\Resources\ApprovalProposals\Pages;

use App\Filament\Resources\ApprovalProposals\ApprovalProposalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApprovalProposals extends ListRecords
{
    protected static string $resource = ApprovalProposalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
