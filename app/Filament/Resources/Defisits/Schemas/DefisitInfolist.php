<?php

namespace App\Filament\Resources\Defisits\Schemas;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class DefisitInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Defisit / Pembayaran')
                    ->schema([
                        TextEntry::make('project_kegiatan')
                            ->label('Project / Kegiatan')
                            ->getStateUsing(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (! $tf) {
                                    return '-';
                                }
                                $parent = $tf->tanggalPelaksanaanKegiatan;
                                $kegiatan = $parent?->nama_kegiatan ?? '-';
                                $sub = $tf->nama_sub_kegiatan;
                                $unit = $parent?->programKerja?->organization?->nama_organization;
                                $prefix = $unit ? "【{$unit}】 " : '';

                                if ($sub && $sub !== $kegiatan) {
                                    return "{$prefix}{$kegiatan} - {$sub}";
                                }

                                return "{$prefix}{$kegiatan}";
                            })
                            ->placeholder('-'),

                        TextEntry::make('jumlah_defisit')
                            ->label('Jumlah Defisit')
                            ->money('IDR', locale: 'id')
                            ->weight('bold')
                            ->color('danger')
                            ->size('lg')
                            ->placeholder('-'),

                        TextEntry::make('tanggal_pembayaran')
                            ->label('Tanggal Pembayaran')
                            ->date('d F Y')
                            ->placeholder('-'),

                        TextEntry::make('no_lpj')
                            ->label('No. Kwitansi Defisit')
                            ->icon('heroicon-o-document-text')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('jenis_pembayaran')
                            ->label('Jenis Pembayaran')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state instanceof JenisPengembalian ? $state->getLabel() : (JenisPengembalian::fromValue($state)?->getLabel() ?? '-'))
                            ->color(fn ($state) => $state instanceof JenisPengembalian ? $state->getColor() : (JenisPengembalian::fromValue($state)?->getColor() ?? 'gray'))
                            ->placeholder('-'),

                        TextEntry::make('sumber_defisit')
                            ->label('Sumber Defisit')
                            ->badge()
                            ->formatStateUsing(function ($state) {
                                return match (strtolower((string) $state)) {
                                    'lpj' => 'Defisit LPJ',
                                    'reimburse' => 'Reimburse Mandiri',
                                    default => $state ? ucwords((string) $state) : '-',
                                };
                            })
                            ->color(function ($state) {
                                return match (strtolower((string) $state)) {
                                    'lpj' => 'danger',
                                    'reimburse' => 'warning',
                                    default => 'gray',
                                };
                            })
                            ->placeholder('-'),
                    ])->columns(2),

                Section::make('Informasi Kegiatan & Program Kerja')
                    ->schema([
                        TextEntry::make('unit_organization')
                            ->label('Unit / Organisasi')
                            ->badge()
                            ->color('primary')
                            ->getStateUsing(fn ($record) => $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->organization?->nama_organization ?? '-')
                            ->placeholder('-'),

                        TextEntry::make('nama_program_kerja')
                            ->label('Program Kerja')
                            ->getStateUsing(fn ($record) => $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja ?? '-')
                            ->placeholder('-'),

                        TextEntry::make('nama_kegiatan')
                            ->label('Nama Kegiatan Utama')
                            ->weight('bold')
                            ->getStateUsing(fn ($record) => $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '-')
                            ->placeholder('-'),

                        TextEntry::make('nama_sub_kegiatan')
                            ->label('Sub Kegiatan / Sesi')
                            ->getStateUsing(fn ($record) => $record->tanggalFrekuensiPelaksanaanProject?->nama_sub_kegiatan ?: '-')
                            ->placeholder('-'),

                        TextEntry::make('jadwal_pelaksanaan')
                            ->label('Jadwal Pelaksanaan')
                            ->badge()
                            ->getStateUsing(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (! $tf) {
                                    return '-';
                                }
                                return DisplayJadwalPelaksanaan::getDetailState($tf);
                            })
                            ->color(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (! $tf) {
                                    return 'gray';
                                }
                                return DisplayJadwalPelaksanaan::getDetailColor($tf);
                            })
                            ->tooltip(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (! $tf) {
                                    return null;
                                }
                                return DisplayJadwalPelaksanaan::getDetailTooltip($tf);
                            })
                            ->placeholder('-'),

                        TextEntry::make('status_lpj')
                            ->label('Status LPJ')
                            ->badge()
                            ->getStateUsing(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (! $tf) {
                                    return '-';
                                }
                                $approval = $tf->approvalLpj;
                                if ($approval?->status_approved) {
                                    return $approval->status_approved->getLabel();
                                }
                                if ($tf->lpj_submitted_at) {
                                    return 'LPJ Telah Disubmit';
                                }
                                return 'LPJ Belum Disubmit';
                            })
                            ->color(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (! $tf) {
                                    return 'gray';
                                }
                                $approval = $tf->approvalLpj;
                                if ($approval?->status_approved) {
                                    return match ($approval->status_approved) {
                                        StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR => 'success',
                                        StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT => 'info',
                                        StatusApprovalProposal::DIREJECT_FINANCE,
                                        StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR => 'danger',
                                        default => 'warning',
                                    };
                                }
                                return $tf->lpj_submitted_at ? 'info' : 'gray';
                            })
                            ->suffixAction(
                                Action::make('open_lpj')
                                    ->label('Buka LPJ')
                                    ->tooltip('Buka Halaman Detail LPJ')
                                    ->icon('heroicon-m-arrow-top-right-on-square')
                                    ->color('primary')
                                    ->visible(fn ($record) => filled($record->id_tanggal_frekuensi_pelaksanaan_project))
                                    ->url(fn ($record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id_tanggal_frekuensi_pelaksanaan_project]))
                                    ->openUrlInNewTab()
                            )
                            ->placeholder('-'),
                    ])->columns(3),

                Section::make('Bukti Pengeluaran Kas / Bank (BKK)')
                    ->visible(fn ($record) => filled($record?->id_bukti_pengeluaran) || filled($record?->buktiPengeluaran))
                    ->schema([
                        TextEntry::make('buktiPengeluaran.no_bukti')
                            ->label('Nomor Bukti (BKK)')
                            ->copyable()
                            ->weight('bold')
                            ->color('danger')
                            ->placeholder('-'),

                        TextEntry::make('buktiPengeluaran.tanggal')
                            ->label('Tanggal BKK')
                            ->date('d F Y')
                            ->placeholder('-'),

                        TextEntry::make('aksi_dokumen_bkk')
                            ->label('Aksi Dokumen')
                            ->getStateUsing(fn () => 'Cetak BKK (PDF)')
                            ->badge()
                            ->color('danger')
                            ->suffixAction(
                                Action::make('cetak_bkk_action')
                                    ->label('Cetak BKK')
                                    ->tooltip('Buka / Cetak PDF Bukti Pengeluaran')
                                    ->icon('heroicon-o-printer')
                                    ->color('danger')
                                    ->visible(fn ($record) => filled($record->id_bukti_pengeluaran))
                                    ->url(fn ($record) => route('cetak.bukti-pengeluaran', $record->id_bukti_pengeluaran))
                                    ->openUrlInNewTab()
                            ),

                        TextEntry::make('buktiPengeluaran.keterangan')
                            ->label('Keterangan Bukti Pengeluaran')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])->columns(3),

                Section::make('Referensi Pencairan Anggaran Terkait')
                    ->visible(fn ($record) => filled($record?->id_pengajuan_pencairan_anggaran) || filled($record?->pengajuanPencairanAnggaran))
                    ->schema([
                        TextEntry::make('pengajuanPencairanAnggaran.total_pencairan')
                            ->label('Total Anggaran Dicairkan')
                            ->money('IDR', locale: 'id')
                            ->weight('bold')
                            ->placeholder('-'),

                        TextEntry::make('pengajuanPencairanAnggaran.tanggal_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->date('d F Y')
                            ->placeholder('-'),

                        TextEntry::make('pengajuanPencairanAnggaran.status_approval')
                            ->label('Status Pencairan')
                            ->badge()
                            ->placeholder('-'),

                        TextEntry::make('pengajuanPencairanAnggaran.keterangan_kebutuhan_anggaran')
                            ->label('Keterangan Kebutuhan Pencairan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])->columns(3),

                Section::make('Detail Transfer')
                    ->visible(fn ($record) => JenisPengembalian::fromValue($record?->jenis_pembayaran)?->isTransfer() ?? false)
                    ->schema([
                        TextEntry::make('transferDefisit.nama_bank')
                            ->label('Nama Bank')
                            ->placeholder('-'),

                        TextEntry::make('transferDefisit.atas_nama')
                            ->label('Atas Nama')
                            ->placeholder('-'),

                        TextEntry::make('transferDefisit.rekening_tujuan')
                            ->label('Rekening Tujuan')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('transferDefisit.tanggal_transfer')
                            ->label('Tanggal Transfer')
                            ->date('d F Y')
                            ->placeholder('-'),

                        ViewEntry::make('transferDefisit.bukti_transfer')
                            ->label('Bukti Transfer')
                            ->view('filament.components.attachment-preview')
                            ->viewData(fn ($record) => [
                                'url' => $record->transferDefisit?->bukti_transfer ? Storage::disk('public')->url($record->transferDefisit->bukti_transfer) : null,
                                'title' => 'Bukti Transfer Defisit',
                            ])
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Informasi Sistem')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Dibuat Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('updated_at')
                            ->label('Diperbarui Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                    ])->columns(2),
            ]);
    }
}
