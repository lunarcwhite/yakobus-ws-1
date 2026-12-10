<?php

namespace App\Filament\Resources\HonorBimbinganKhususes\Pages;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\HonorBimbinganKhususes\HonorBimbinganKhususResource;
use App\Models\HonorBimbinganKhusus;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListHonorBimbinganKhususes extends ListRecords
{
    protected static string $resource = HonorBimbinganKhususResource::class;

    public function getTabs(): array
    {
        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-document-text')
                ->badge(HonorBimbinganKhusus::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
                })),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(HonorBimbinganKhusus::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                })),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(HonorBimbinganKhusus::query()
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
