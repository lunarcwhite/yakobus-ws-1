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
        $tabs = [
            'Transfer' => Tab::make()
                ->icon('heroicon-m-document-text')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->whereIn('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->whereIn('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)),
            'Cash' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->where('jenis_pencairan_anggaran', 'Cash')
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('jenis_pencairan_anggaran', 'Cash')
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->orderBy('total_pencairan', 'asc')),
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

        $cashBelumGroupCekCount = PengajuanPencairanAnggaran::query()
            ->where('jenis_pencairan_anggaran', 'Cash')
            ->whereNull('id_group_cek')
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->count();

        if ($cashBelumGroupCekCount > 0) {
            $tabs['Cash Belum Group Cek'] = Tab::make()
                ->icon('heroicon-m-exclamation-triangle')
                ->badge($cashBelumGroupCekCount)
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('jenis_pencairan_anggaran', 'Cash')
                    ->whereNull('id_group_cek')
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                    ->orderBy('total_pencairan', 'asc')
                );
        }

        return $tabs;
    }
}
