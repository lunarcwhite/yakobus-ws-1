<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;

class ViewPencairan extends ViewRecord
{
    protected $listeners = [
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
            'pencairan-anggaran' => PengajuanPencairanAnggaranRelationManager::class,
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
                        return url('/admin/pengajuan-anggaran');
                    }
                    return url()->previous();
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Budget')
                    ->schema([
                        TextEntry::make('budget_plan')
                            ->color('primary')
                            ->state(function ($record) {
                                return $record->anggaranProgramKerja()->sum('total_budget_line');
                            })
                            ->money('IDR', locale: 'id')
                            ->default('tes'),
                        TextEntry::make('draft_pengajuan')
                            ->color('gray')
                            ->label('Draft / Rejected')
                            ->state(function ($record) {
                                return $record->pengajuanPencairanAnggaran()->whereIn('status_approval', StatusApprovalPencairanAnggaran::canEdit())->sum('total_pencairan');
                            })
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('pengajuan_pencairan')
                            ->color('info')
                            ->label('Submitted')
                            ->state(function ($record) {
                                return $record->pengajuanPencairanAnggaran()->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)->sum('total_pencairan');
                            })
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('approved')
                            ->color('success')
                            ->label('Approved')
                            ->state(function ($record) {
                                return $record->pengajuanPencairanAnggaran()->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)->sum('total_pencairan');
                            })
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('budget_left')
                            ->state(function ($record) {
                                return $record->anggaranProgramKerja()->sum('total_budget_line') - $record->pengajuanPencairanAnggaran()->sum('total_pencairan');
                            })
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(5)
            ]);
    }
}
