<?php

namespace App\Filament\Resources\ApprovalProposals\Pages;

use App\Filament\Resources\ApprovalProposals\ApprovalProposalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Filament\Schemas\Components\Tabs\Tab;
use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalProposal;

class ListApprovalProposals extends ListRecords
{
    protected static string $resource = ApprovalProposalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'Diajukan' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(ApprovalProposal::query()->where('status_approved', StatusApprovalProposal::DIAJUKAN)->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN)),
            'Diajukan ke Finance' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(ApprovalProposal::query()->whereIn('status_approved', StatusApprovalProposal::pendingFinance())->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereIn('status_approved', StatusApprovalProposal::pendingFinance())),
            'Diapprove' => Tab::make()
                ->icon('heroicon-m-document-check')
                ->badge(ApprovalProposal::query()->whereIn('status_approved', StatusApprovalProposal::approvedOrAdvancedKU())->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereIn('status_approved', StatusApprovalProposal::approvedOrAdvancedKU())),
            'Direject' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(ApprovalProposal::query()->where('status_approved', StatusApprovalProposal::DIREJECT_KEPALA_UNIT)->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status_approved', StatusApprovalProposal::DIREJECT_KEPALA_UNIT)),
        ];
    }
}
