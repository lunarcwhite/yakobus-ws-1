<?php

namespace App\Filament\Resources\CashIns\Schemas;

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

class CashInInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Cash In / Pengembalian')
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

                        TextEntry::make('jumlah_yang_dikembalikan')
                            ->label('Nominal Pengembalian')
                            ->money('IDR', locale: 'id')
                            ->weight('bold')
                            ->color('success')
                            ->size('lg')
                            ->placeholder('-'),

                        TextEntry::make('tanggal_pengembalian')
                            ->label('Tanggal Pengembalian')
                            ->date('d F Y')
                            ->placeholder('-'),

                        TextEntry::make('no_lpj')
                            ->label('No. Kwitansi Cash In')
                            ->icon('heroicon-o-document-text')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('jenis_pengembalian')
                            ->label('Jenis Pengembalian')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state instanceof JenisPengembalian ? $state->getLabel() : (JenisPengembalian::fromValue($state)?->getLabel() ?? '-'))
                            ->color(fn ($state) => $state instanceof JenisPengembalian ? $state->getColor() : (JenisPengembalian::fromValue($state)?->getColor() ?? 'gray'))
                            ->placeholder('-'),

                        TextEntry::make('sumber_pengembalian')
                            ->label('Sumber Pengembalian')
                            ->badge()
                            ->formatStateUsing(function ($state) {
                                return match (strtolower((string) $state)) {
                                    'lpj' => 'Sisa LPJ',
                                    'pencairan' => 'Sisa Pencairan Belum Diambil',
                                    'manual' => 'Pengembalian Mandiri',
                                    default => $state ? ucwords((string) $state) : '-',
                                };
                            })
                            ->color(function ($state) {
                                return match (strtolower((string) $state)) {
                                    'lpj' => 'success',
                                    'pencairan' => 'warning',
                                    'manual' => 'info',
                                    default => 'gray',
                                };
                            })
                            ->placeholder('-'),

                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->getStateUsing(fn ($record) => $record->keterangan ?? $record->buktiPenerimaan?->keterangan ?? '-')
                            ->placeholder('-')
                            ->columnSpanFull(),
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

                Section::make('Bukti Penerimaan Kas / Bank (BKM)')
                    ->visible(fn ($record) => filled($record?->id_bukti_penerimaan) || filled($record?->buktiPenerimaan))
                    ->schema([
                        TextEntry::make('buktiPenerimaan.no_bukti')
                            ->label('Nomor Bukti (BKM)')
                            ->copyable()
                            ->weight('bold')
                            ->color('primary')
                            ->placeholder('-'),

                        TextEntry::make('buktiPenerimaan.tanggal')
                            ->label('Tanggal BKM')
                            ->date('d F Y')
                            ->placeholder('-'),

                        TextEntry::make('aksi_dokumen_bkm')
                            ->label('Aksi Dokumen')
                            ->getStateUsing(fn () => 'Cetak BKM (PDF)')
                            ->badge()
                            ->color('success')
                            ->suffixAction(
                                Action::make('cetak_bkm_action')
                                    ->label('Cetak BKM')
                                    ->tooltip('Buka / Cetak PDF Bukti Penerimaan')
                                    ->icon('heroicon-o-printer')
                                    ->color('success')
                                    ->visible(fn ($record) => filled($record->id_bukti_penerimaan))
                                    ->url(fn ($record) => route('cetak.bukti-penerimaan', $record->id_bukti_penerimaan))
                                    ->openUrlInNewTab()
                            ),

                        TextEntry::make('buktiPenerimaan.keterangan')
                            ->label('Keterangan Bukti Penerimaan')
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
                    ->visible(fn ($record) => JenisPengembalian::fromValue($record?->jenis_pengembalian)?->isTransfer() ?? false)
                    ->schema([
                        TextEntry::make('transferCashIn.nama_bank')
                            ->label('Nama Bank')
                            ->placeholder('-'),

                        TextEntry::make('transferCashIn.atas_nama')
                            ->label('Atas Nama')
                            ->placeholder('-'),

                        TextEntry::make('transferCashIn.rekening_tujuan')
                            ->label('Rekening Tujuan')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('transferCashIn.tanggal_transfer')
                            ->label('Tanggal Transfer')
                            ->date('d F Y')
                            ->placeholder('-'),

                        ViewEntry::make('transferCashIn.bukti_transfer')
                            ->label('Bukti Transfer')
                            ->view('filament.components.attachment-preview')
                            ->viewData(fn ($record) => [
                                'url' => $record->transferCashIn?->bukti_transfer ? Storage::disk('public')->url($record->transferCashIn->bukti_transfer) : null,
                                'title' => 'Bukti Transfer Cash In',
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
