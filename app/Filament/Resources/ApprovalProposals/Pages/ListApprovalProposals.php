<?php

namespace App\Filament\Resources\ApprovalProposals\Pages;

use App\Filament\Resources\ApprovalProposals\ApprovalProposalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Filament\Schemas\Components\Tabs\Tab;
use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalProposal;
use App\Utils\Database\QueryUtils;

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
            'Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(function () {
                    $data = ApprovalProposal::query()->where('status_approved', StatusApprovalProposal::DIAJUKAN);

                    return QueryUtils::applyAccessControl($data, 'programKerja')->count();
                })
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN)),
            'Submitted to Finance' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(function () {
                    $data = ApprovalProposal::query()->whereIn(
                        'status_approved',
                        StatusApprovalProposal::pendingFinance()
                    );

                    return QueryUtils::applyAccessControl($data, 'programKerja')->count();
                })
                ->modifyQueryUsing(fn(Builder $query) => $query->whereIn('status_approved', StatusApprovalProposal::pendingFinance())),
            'Approved' => Tab::make()
                ->icon('heroicon-m-document-check')
                ->badge(function () {
                    $data = ApprovalProposal::query()->whereIn('status_approved', StatusApprovalProposal::approvedOrAdvancedKU());

                    return QueryUtils::applyAccessControl($data, 'programKerja')->count();
                })
                ->modifyQueryUsing(fn(Builder $query) => $query->whereIn('status_approved', StatusApprovalProposal::approvedOrAdvancedKU())),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(function () {
                    $data = ApprovalProposal::query()->where('status_approved', StatusApprovalProposal::DIREJECT_KEPALA_UNIT);

                    return QueryUtils::applyAccessControl($data, 'programKerja')->count();
                })
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status_approved', StatusApprovalProposal::DIREJECT_KEPALA_UNIT)),
        ];
    }
}
