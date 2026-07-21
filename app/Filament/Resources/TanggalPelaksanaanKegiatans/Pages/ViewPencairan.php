<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

class ViewPencairan extends ViewRecord
{
    protected $listeners = [
        'refreshPencairan' => 'refreshData',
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
                                $total = $record->anggaranProgramKerja()->sum('total_budget_line');
                                $terpakaiPencairan = $record->pengajuanPencairanAnggaran()->sum('total_pencairan');
                                $terpakaiHonor = $record->rincianHonor()->sum('jumlah_honor');
                                return $total - $terpakaiPencairan - $terpakaiHonor;
                            })
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(5),

                Fieldset::make('Pengajuan Budget Event')
                    ->schema([
                        TextEntry::make('realisasi_cash')
                            ->label('Total Budget Diambil (Cash)')
                            ->color('success')
                            ->state(function ($record) {
                                return \App\Models\PengajuanAnggaranDiambil::whereHas('pengajuanPencairanAnggaran', function ($q) use ($record) {
                                    $q->where('id_tanggal_pelaksanaan_kegiatan', $record->id);
                                })->sum('jumlah_anggaran_yang_diambil');
                            })
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('belum_diambil_cash')
                            ->label('Belum Diambil (Cash)')
                            ->color('warning')
                            ->state(function ($record) {
                                $approvedCash = $record->pengajuanPencairanAnggaran()
                                    ->where('jenis_pencairan_anggaran', 'Cash')
                                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                                    ->sum('total_pencairan');

                                $takenCash = \App\Models\PengajuanAnggaranDiambil::whereHas('pengajuanPencairanAnggaran', function ($q) use ($record) {
                                    $q->where('id_tanggal_pelaksanaan_kegiatan', $record->id);
                                })->sum('jumlah_anggaran_yang_diambil');

                                return max(0, $approvedCash - $takenCash);
                            })
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('realisasi_transfer')
                            ->label('Total Budget Ditransfer')
                            ->color('success')
                            ->state(function ($record) {
                                return \App\Models\PengajuanPencairanAnggaran::where('id_tanggal_pelaksanaan_kegiatan', $record->id)
                                    ->whereIn('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
                                    ->whereHas('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer')
                                    ->sum('total_pencairan');
                            })
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('belum_ditransfer')
                            ->label('Belum Ditransfer')
                            ->color('warning')
                            ->state(function ($record) {
                                $approvedTransfer = $record->pengajuanPencairanAnggaran()
                                    ->whereIn('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
                                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                                    ->sum('total_pencairan');

                                $transferred = $record->pengajuanPencairanAnggaran()
                                    ->whereIn('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
                                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                                    ->whereHas('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer')
                                    ->sum('total_pencairan');

                                return max(0, $approvedTransfer - $transferred);
                            })
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(4),

                Fieldset::make('Pencairan Honor via Menu Laporan Honor')
                    ->schema([
                        TextEntry::make('honor_total')
                            ->label('Terdata')
                            ->color('info')
                            ->state(function ($record) {
                                return $record->rincianHonor()->sum('jumlah_honor');
                            })
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_approved')
                            ->label('Approved')
                            ->color('success')
                            ->state(function ($record) {
                                return $record->rincianHonor()
                                    ->whereHas('pengajuanHonor', function ($q) {
                                        $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                                    })
                                    ->sum('jumlah_honor');
                            })
                            ->money('IDR', locale: 'id')
                            ->suffixAction(
                                Action::make('go_to_honor')
                                    ->label('Buka Menu Laporan Honor')
                                    ->tooltip('Buka Menu Laporan Honor')
                                    ->icon('heroicon-m-arrow-right')
                                    ->color('primary')
                                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-honor', ['record' => $record]))
                            )
                    ])
                    ->columnSpanFull()
                    ->columns(2),
                Fieldset::make('Kontak Penerima Notifikasi WhatsApp')
                    ->schema([
                        TextEntry::make('user_mobile_phone')
                            ->label('Nomor WhatsApp Anda (PIC)')
                            ->state(fn() => auth()->user()->employee?->mobile_phone ?? 'Belum diisi')
                            ->color('success')
                            ->hintAction(
                                Action::make('update_mobile_phone')
                                    ->label('Perbarui Kontak')
                                    ->icon('heroicon-m-pencil-square')
                                    ->schema([
                                        TextInput::make('mobile_phone')
                                            ->label('Nomor Handphone / WhatsApp Baru')
                                            ->default(fn() => auth()->user()->employee?->mobile_phone)
                                            ->required()
                                            ->tel()
                                            ->placeholder('Contoh: 08123456789'),
                                    ])
                                    ->action(function (array $data): void {
                                        $employee = auth()->user()->employee;
                                        if ($employee) {
                                            $employee->update([
                                                'mobile_phone' => $data['mobile_phone'],
                                            ]);

                                            auth()->user()->load('employee');

                                            Notification::make()
                                                ->title('Kontak WhatsApp berhasil diperbarui!')
                                                ->success()
                                                ->send();
                                        } else {
                                            Notification::make()
                                                ->title('Gagal memperbarui!')
                                                ->body('User Anda tidak terhubung dengan data Employee.')
                                                ->danger()
                                                ->send();
                                        }
                                    })
                            )
                    ])
                    ->columnSpanFull()
                    ->columns(1),
                Section::make('Informasi Batas Waktu Pengajuan')
                    ->icon('heroicon-o-information-circle')
                    ->iconColor('info')
                    ->schema([
                        TextEntry::make('info_batas')
                            ->hiddenLabel()
                            ->state('Perhatian: Saat melakukan submit pengajuan dari tab Draft, pastikan "Tanggal Dibutuhkan" memenuhi syarat berikut: Pencairan Cash minimal 3 hari kerja dari hari ini, dan Transfer minimal 1 hari kerja dari hari ini.')
                            ->color('warning')
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
