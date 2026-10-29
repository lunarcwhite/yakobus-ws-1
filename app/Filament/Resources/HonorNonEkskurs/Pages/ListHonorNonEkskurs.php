<?php

namespace App\Filament\Resources\HonorNonEkskurs\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\HonorNonEkskurs\HonorNonEkskurResource;
use App\Models\HonorNonEkskur;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListHonorNonEkskurs extends ListRecords
{
    protected static string $resource = HonorNonEkskurResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-document-text')
                ->badge(HonorNonEkskur::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
                })),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(HonorNonEkskur::query()
                    ->whereHas('pengajuanHonor', function (Builder $query) {
                        $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                    })
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('pengajuanHonor', function (Builder $query) {
                    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                })),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(HonorNonEkskur::query()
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
