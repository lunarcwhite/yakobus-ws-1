<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\PengajuanPencairanAnggaran;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Request;

class ListPengajuanPencairanAnggarans extends ListRecords
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    public function getTabs(): array
    {
        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)),
        ];
    }
}
