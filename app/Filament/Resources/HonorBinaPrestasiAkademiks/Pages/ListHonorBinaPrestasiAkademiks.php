<?php

namespace App\Filament\Resources\HonorBinaPrestasiAkademiks\Pages;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\HonorBinaPrestasiAkademiks\HonorBinaPrestasiAkademikResource;
use App\Models\HonorBinaPrestasiAkademik;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListHonorBinaPrestasiAkademiks extends ListRecords
{
    protected static string $resource = HonorBinaPrestasiAkademikResource::class;

    public function getTabs(): array
    {
        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-document-text')
                ->badge(HonorBinaPrestasiAkademik::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
                })),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(HonorBinaPrestasiAkademik::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                })),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(HonorBinaPrestasiAkademik::query()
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
