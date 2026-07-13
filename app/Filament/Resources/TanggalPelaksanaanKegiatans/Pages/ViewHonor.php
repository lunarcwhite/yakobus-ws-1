<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\HonorNonEkskurRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Utils\Budget\SisaBudgetHelper;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;

class ViewHonor extends ViewRecord
{
    protected $listeners = [
        'refreshHonor' => 'refreshData',
        'refreshPencairan' => 'refreshData',
    ];

    public function refreshData()
    {
        $this->record->refresh();
    }

    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    protected function getAllRelationManagers(): array
    {
        return [
            'honor' => HonorNonEkskurRelationManager::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat_event')
                ->label('Kembali')
                ->color('info')
                ->url(function () {
                    if (auth()->user()->hasRole('PIC_EVENT')) {
                        return url('/admin/honor-event');
                    }
                    return url()->previous();
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Budget Honor')
                    ->schema([
                        TextEntry::make('budget_honor')
                            ->label('Budget Honor')
                            ->color('primary')
                            ->state(fn($record) => SisaBudgetHelper::totalBudget($record))
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('draft_honor')
                            ->label('Draft / Rejected')
                            ->color('gray')
                            ->state(function ($record) {
                                $rejected = $record->rincianHonor()
                                    ->whereHas('pengajuanHonor', function ($q) {
                                        $q->whereIn('status_approval', StatusApprovalProposal::rejected());
                                    })
                                    ->sum('jumlah_honor');

                                $draft = $record->rincianHonor()
                                    ->where(function ($query) {
                                        $query->whereDoesntHave('pengajuanHonor')
                                            ->orWhereHas('pengajuanHonor', function ($q) {
                                                $q->whereNull('submitted_at')
                                                    ->whereNotIn('status_approval', StatusApprovalProposal::rejected());
                                            });
                                    })
                                    ->sum('jumlah_honor');

                                return $rejected + $draft;
                            })
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('submitted_honor')
                            ->label('Submitted / Diapprove KU')
                            ->color('info')
                            ->state(function ($record) {
                                return $record->rincianHonor()
                                    ->whereHas('pengajuanHonor', function ($q) {
                                        $q->whereNotNull('submitted_at')
                                            ->whereNotIn('status_approval', [
                                                StatusApprovalProposal::DIAPPROVE_FINANCE,
                                                StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                                                StatusApprovalProposal::DIREJECT_FINANCE,
                                            ]);
                                    })
                                    ->sum('jumlah_honor');
                            })
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('approved_honor')
                            ->label('Approved Finance')
                            ->color('success')
                            ->state(function ($record) {
                                return $record->rincianHonor()
                                    ->whereHas('pengajuanHonor', function ($q) {
                                        $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                                    })
                                    ->sum('jumlah_honor');
                            })
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('sisa_budget_honor')
                            ->label('Sisa Budget')
                            ->color('warning')
                            ->state(function ($record) {
                                $total = SisaBudgetHelper::totalBudget($record);
                                $terpakaiHonor = $record->rincianHonor()->sum('jumlah_honor');
                                $terpakaiPencairan = \App\Models\RincianItemPencairanAnggaran::whereIn(
                                    'id_anggaran',
                                    $record->anggaranProgramKerja()
                                        ->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', SisaBudgetHelper::kategoriHonorId())
                                        ->pluck('id')
                                )->sum('jumlah_pengajuan');
                                return $total - $terpakaiHonor - $terpakaiPencairan;
                            })
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(5),

                Fieldset::make('Pencairan Honor via Menu Pengajuan Budget Event')
                    ->schema([
                        TextEntry::make('honor_pencairan_total')
                            ->label('Terdata')
                            ->color('info')
                            ->state(function ($record) {
                                return \App\Models\RincianItemPencairanAnggaran::whereIn(
                                    'id_anggaran',
                                    $record->anggaranProgramKerja()
                                        ->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', SisaBudgetHelper::kategoriHonorId())
                                        ->pluck('id')
                                )->sum('jumlah_pengajuan');
                            })
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_pencairan_approved')
                            ->label('Approved')
                            ->color('success')
                            ->state(function ($record) {
                                return \App\Models\RincianItemPencairanAnggaran::whereIn(
                                    'id_anggaran',
                                    $record->anggaranProgramKerja()
                                        ->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', SisaBudgetHelper::kategoriHonorId())
                                        ->pluck('id')
                                )->whereRelation('pengajuanPencairanAnggaran', 'status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)
                                    ->sum('jumlah_pengajuan');
                            })
                            ->money('IDR', locale: 'id')
                            ->suffixAction(
                                Action::make('go_to_pencairan')
                                    ->label('Buka Menu Pencairan')
                                    ->tooltip('Buka Menu Pencairan')
                                    ->icon('heroicon-m-arrow-right')
                                    ->color('primary')
                                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', ['record' => $record]))
                            )
                    ])
                    ->columnSpanFull()
                    ->columns(2),
            ]);
    }
}
