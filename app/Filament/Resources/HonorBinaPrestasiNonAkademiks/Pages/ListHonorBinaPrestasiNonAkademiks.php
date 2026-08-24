<?php

namespace App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Pages;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\HonorBinaPrestasiNonAkademikResource;
use App\Models\HonorBinaPrestasiNonAkademik;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListHonorBinaPrestasiNonAkademiks extends ListRecords
{
    protected static string $resource = HonorBinaPrestasiNonAkademikResource::class;

    public function getTabs(): array
    {
        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-document-text')
                ->badge(HonorBinaPrestasiNonAkademik::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
                })),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(HonorBinaPrestasiNonAkademik::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                })),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(HonorBinaPrestasiNonAkademik::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE);
                })),
        ];
    }
}
