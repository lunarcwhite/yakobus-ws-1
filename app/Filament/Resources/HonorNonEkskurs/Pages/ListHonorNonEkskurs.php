<?php

namespace App\Filament\Resources\HonorNonEkskurs\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\HonorNonEkskurs\HonorNonEkskurResource;
use App\Models\HonorNonEkskur;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListHonorNonEkskurs extends ListRecords
{
    protected static string $resource = HonorNonEkskurResource::class;

    public function getTabs(): array
    {
        return [
            'Diajukan' => Tab::make()
                ->icon('heroicon-m-document-text')
                ->badge(HonorNonEkskur::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(HonorNonEkskur::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(HonorNonEkskur::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)),
        ];
    }
}
