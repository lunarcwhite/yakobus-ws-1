<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Enums\StatusApprovalProposal;
use App\Utils\Event\EventPlanningHelper;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewProjectManajemen extends ViewRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    protected function getAllRelationManagers(): array
    {
        return [
            'anggaran' => AnggaranProgramKerjaRelationManager::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kembali')
                ->label('Kembali')
                ->color('gray')
                ->url(fn() => url()->previous()),
            EditAction::make()
                ->visible(function () {
                    $proposal = $this->record->approvalProposal;
                    if ($proposal && $proposal->status_approved?->isApprovedOrAdvancedKU()) {
                        return false;
                    }
                    return true;
                }),
            Action::make('resubmitProposal')
                ->label('Resubmit Proposal')
                ->color('warning')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalHeading('Resubmit Proposal?')
                ->modalDescription('Apakah Anda yakin ingin mengajukan ulang proposal event ini ke Finance?')
                ->modalSubmitActionLabel('Ya, Ajukan Ulang')
                ->modalCancelActionLabel('Batal')
                ->visible(function () {
                    $proposal = $this->record->approvalProposal;
                    return $proposal && $proposal->status_approved === StatusApprovalProposal::DIREJECT_FINANCE;
                })
                ->action(function () {
                    $proposal = $this->record->approvalProposal;
                    if ($proposal) {
                        $proposal->update([
                            'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE,
                            'stamp_diajukan_ke_kepala_unit' => now(),
                            'stamp_diapprove_kepala_unit' => now(),
                        ]);

                        Notification::make()
                            ->title('Proposal Berhasil Diajukan Ulang')
                            ->body('Proposal event telah diajukan ulang dengan status diajukan ke Finance.')
                            ->success()
                            ->send();
                        $this->record->load('anggaranProgramKerja');
                    }
                }),
            Action::make('statusProposal')
                ->label(function () {
                    $proposal = $this->record->approvalProposal;
                    if (!$proposal) {
                        return 'Draft Proposal';
                    }
                    return 'Status: ' . $proposal->status_approved?->getLabel();
                })
                ->color(function () {
                    $proposal = $this->record->approvalProposal;
                    if (!$proposal) {
                        return 'gray';
                    }
                    return $proposal->status_approved?->getColor() ?? 'gray';
                })
                ->icon(function () {
                    $proposal = $this->record->approvalProposal;
                    if (!$proposal) {
                        return 'heroicon-o-document';
                    }
                    if ($proposal->status_approved?->isRejected()) {
                        return 'heroicon-o-x-circle';
                    }
                    if ($proposal->status_approved?->isReadyForPersiapan() || $proposal->status_approved?->isApprovedOrAdvancedKU()) {
                        return 'heroicon-o-check-circle';
                    }
                    return 'heroicon-o-clock';
                })
                ->disabled(),
            \App\Filament\Actions\PageHeaderActionGroup::make('Persetujuan', [
                Action::make('ApproveKeuangan')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['KEUANGAN'])
                            && $record->approvalProposal?->status_approved?->isPendingFinance()
                            && !\App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($record->programKerja?->id_organization)['exceeds'];
                    })
                    ->button()
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Approve event budget')
                    ->action(function ($record) {
                        $record->approvalProposal()->update([
                            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                            'stamp_waktu_approved' => now(),
                        ]);

                        // Salin data ke frekuensi pertama setelah di approve finance
                        EventPlanningHelper::copyDataToFirstFrekuensi($record);

                        Notification::make()
                            ->title('Event berhasil diapprove')
                            ->success()
                            ->send();
                        $record->refresh();
                    })
                    ->closeModalByClickingAway(false),
                Action::make('reject_event_keuangan')
                    ->label('Reject event')
                    ->color('danger')
                    ->button()
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['KEUANGAN'])
                            && $record->approvalProposal?->status_approved?->isPendingFinance();
                    })
                    ->icon('heroicon-o-information-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Reject event')
                    ->requiresConfirmation()
                    ->modalDescription('Reject event')
                    ->action(function ($record) {
                        $data = [
                            'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
                        ];

                        // Buat data approval
                        $record->approvalProposal()->update($data);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Event telah di reject')
                            ->warning()
                            ->send();
                        $record->refresh();
                    }),
            ]),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama Project')
                    ->schema([
                        TextEntry::make('programKerja.nama_program_kerja')
                            ->label('Nama Project'),
                        TextEntry::make('programKerja.tahunPelajaran.tahun_pelajaran')
                            ->label('Tahun Pelajaran'),
                        TextEntry::make('programKerja.tujuanStrategis.tujuan_strategis')
                            ->label('Tujuan Strategis'),
                        TextEntry::make('programKerja.kategoriOutcome.kategori_outcome')
                            ->label('Kategori Outcome'),
                        TextEntry::make('programKerja.kategoriProgramKerja.kategori_program_kerja')
                            ->label('Kategori / Kelompok Project')
                            ->placeholder('-'),
                        Group::make()
                            ->schema([
                                IconEntry::make('programKerja.programKerjaInvestasi')
                                    ->label('Project Investasi')
                                    ->boolean()
                                    ->state(fn($record) => $record->programKerja?->programKerjaInvestasi()->exists()),
                                IconEntry::make('programKerja.prokerPengembanganPembinaanHR')
                                    ->label('Project Pembinaan & Pengembangan HR')
                                    ->boolean()
                                    ->state(fn($record) => $record->programKerja?->prokerPengembanganPembinaanHR()->exists()),
                            ])->columns(2)->columnSpanFull(),
                    ])->columns(2),

                Section::make('Informasi Kegiatan (Event)')
                    ->schema([
                        TextEntry::make('nama_kegiatan')
                            ->label('Nama Event'),
                        TextEntry::make('nama_sub_kegiatan')
                            ->label('Nama Sub Kegiatan')
                            ->visible(fn($state) => $state !== null),
                        TextEntry::make('employee.nama')
                            ->columnSpanFull()
                            ->label('PIC Event'),
                        TextEntry::make('tanggal_mulai_kegiatan')
                            ->label('Tanggal Mulai')
                            ->date('d F Y'),
                        TextEntry::make('tanggal_selesai_kegiatan')
                            ->label('Tanggal Selesai')
                            ->date('d F Y'),
                        TextEntry::make('jam_mulai')
                            ->label('Jam Mulai'),
                        TextEntry::make('jam_selesai')
                            ->label('Jam Selesai'),
                        TextEntry::make('frekuensi')
                            ->label('Frekuensi Pelaksanaan'),
                        IconEntry::make('pelaksanaan_termasuk_hari_weekend')
                            ->label('Termasuk Weekend')
                            ->boolean(),
                        TextEntry::make('lokasi_kegiatan')
                            ->label('Lokasi Kegiatan')
                            ->placeholder('-'),
                    ])->columns(2),
            ]);
    }
}
