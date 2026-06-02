<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\HonorNonEkskurRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Utils\Budget\HonorariumHelper;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;

class ViewHonor extends ViewRecord
{
    protected $listeners = [
        'refreshHonor' => 'refreshData',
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
                            ->state(fn($record) => HonorariumHelper::totalBudget($record))
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('draft_honor')
                            ->label('Draft / Rejected')
                            ->color('gray')
                            ->state(function ($record) {
                                return $record->rincianHonor()
                                    ->whereIn('status_approval', StatusApprovalPencairanAnggaran::values(StatusApprovalPencairanAnggaran::canEdit()))
                                    ->sum('jumlah_honor');
                            })
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('submitted_honor')
                            ->label('Submitted')
                            ->color('info')
                            ->state(function ($record) {
                                return $record->rincianHonor()
                                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                                    ->sum('jumlah_honor');
                            })
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('approved_honor')
                            ->label('Approved')
                            ->color('success')
                            ->state(function ($record) {
                                return $record->rincianHonor()
                                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                                    ->sum('jumlah_honor');
                            })
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('sisa_budget_honor')
                            ->label('Sisa Budget')
                            ->color('warning')
                            ->state(function ($record) {
                                $total = HonorariumHelper::totalBudget($record);
                                $terpakai = $record->rincianHonor()->sum('jumlah_honor');
                                return $total - $terpakai;
                            })
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(5),
            ]);
    }
}
