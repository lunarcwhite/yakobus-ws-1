<?php

namespace App\Filament\Resources\RincianHonors\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\RincianHonors\RincianHonorResource;
use App\Models\RincianHonor;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListRincianHonors extends ListRecords
{
    protected static string $resource = RincianHonorResource::class;

    public function getTabs(): array
    {
        return [
            'Diajukan' => Tab::make()
                ->icon('heroicon-m-document-text')
                ->badge(RincianHonor::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(RincianHonor::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(RincianHonor::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)),
        ];
    }
}
