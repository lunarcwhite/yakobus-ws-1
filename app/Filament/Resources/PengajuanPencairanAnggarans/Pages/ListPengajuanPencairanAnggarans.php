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
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->whereIn('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
                    ->whereDoesntHave('pengajuanAnggaranTambahan')
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->whereIn('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->whereDoesntHave('pengajuanAnggaranTambahan')),
            'Cash' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
                    ->whereDoesntHave('pengajuanAnggaranTambahan')
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->whereDoesntHave('pengajuanAnggaranTambahan')
                    ->orderBy('pengajuan_pencairan_anggarans.total_pencairan', 'asc')),
            'Anggaran Tambahan' => Tab::make()
                ->icon('heroicon-m-plus-circle')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->whereHas('pengajuanAnggaranTambahan')
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->whereHas('pengajuanAnggaranTambahan')
                    ->orderBy('pengajuan_pencairan_anggarans.tanggal_dibutuhkan', 'asc')),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)),
        ];

        $cashBelumGroupCekCount = PengajuanPencairanAnggaran::query()
            ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
            ->whereNull('pengajuan_pencairan_anggarans.id_group_cek')
            ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->count();

        if ($cashBelumGroupCekCount > 0) {
            $tabs['Cash Belum Group Cek'] = Tab::make()
                ->icon('heroicon-m-exclamation-triangle')
                ->badge($cashBelumGroupCekCount)
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
                    ->whereNull('pengajuan_pencairan_anggarans.id_group_cek')
                    ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                    ->orderBy('pengajuan_pencairan_anggarans.total_pencairan', 'asc')
                );
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::make('fase-persiapan', 'Panduan Pencairan & Anggaran'),
        ];
    }
}
