<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Schemas;

use App\Filament\Components\Section\CatatanPengajuanSection;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Storage;

class PengajuanPencairanAnggaranInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Status Pengajuan')
                    ->schema([
                        TextEntry::make('status_approval')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('total_pencairan')
                            ->label('Total Pengajuan')
                            ->money('IDR', locale: 'id'),
                    ])->columns(2)
                    ->columnSpanFull(),
                CatatanPengajuanSection::make('catatanPengajuanPencairanAnggaran'),
                Fieldset::make('Informasi tanggal')
                    ->schema([
                        TextEntry::make('tanggalFrekuensiPelaksanaanProject.nama_sub_kegiatan')
                            ->label('Tanggal pelaksanaan')
                            ->getStateUsing(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (!$tf)
                                    return '-';
                                return $tf->nama_sub_kegiatan . " (" . Carbon::parse($tf->tanggal_mulai)->format('d M Y') . ")";
                            })
                            ->placeholder('-'),
                        TextEntry::make('tanggal_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('keterangan_kebutuhan_anggaran')
                            ->label('Keterangan')
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                RepeatableEntry::make('rincianItemPencairanAnggaran')
                    ->schema([
                        TextEntry::make('id_anggaran')
                            ->label('Item Budget')
                            ->formatStateUsing(function ($record) {
                                $apk = $record->anggaranProgramKerja;
                                if (!$apk)
                                    return 'N/A';
                                return ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "");
                            })
                            ->placeholder('-'),
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-'),
                        TextEntry::make('jumlah_pengajuan')
                            ->label('Jumlah Pengajuan')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Jenis Pembayaran')
                    ->schema([
                        TextEntry::make('jenis_pencairan_anggaran')
                            ->hiddenLabel()
                            ->badge()
                            ->formatStateUsing(fn($state) => $state === 'Transfer Langsung' ? 'Transfer' : $state),
                        Fieldset::make('Informasi Cek')
                            ->schema([
                                TextEntry::make('groupCek.no_cek')
                                    ->label('Nomor Cek')
                                    ->placeholder('-'),
                                TextEntry::make('groupCek.tanggal')
                                    ->label('Tanggal Cek')
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('status_group_cek')
                                    ->label('Keterhubungan Cek')
                                    ->getStateUsing(fn ($record) => $record->id_group_cek === null
                                        ? 'Belum terhubung ke cek' : 'Terhubung ke cek'),
                            ])
                            ->visible(fn ($record) => $record?->jenis_pencairan_anggaran === 'Cash')
                            ->columns(3)
                            ->columnSpanFull(),
                        Fieldset::make('Informasi transfer')
                            ->schema([
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                                    ->label('Nama Bank')
                                    ->placeholder('-'),
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.atas_nama')
                                    ->label('Atas Nama')
                                    ->placeholder('-'),
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.no_rekening')
                                    ->label('No Rekening')
                                    ->placeholder('-'),
                            ])
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC']))
                            ->columns(3)
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
                ViewEntry::make('invoice_preview')
                    ->label('Invoice Pembayaran')
                    ->view('filament.components.attachment-preview')
                    ->viewData(function ($record) {
                        $invoice = $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->invoice_pembayaran;
                        return [
                            'url' => $invoice ? Storage::url($invoice) : null,
                            'title' => 'Invoice Pembayaran',
                        ];
                    })
                    ->visible(fn($record) => \in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])
                        && $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->invoice_pembayaran)
                    ->columnSpanFull(),
            ]);
    }
}
