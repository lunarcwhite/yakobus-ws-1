<?php

namespace App\Filament\Resources\Defisits\Schemas;

use App\Enums\JenisPengembalian;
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
                        TextEntry::make('tanggalFrekuensiPelaksanaanProject.nama_sub_kegiatan')
                            ->label('Project / Kegiatan')
                            ->placeholder('-'),
                        TextEntry::make('jumlah_defisit')
                            ->label('Jumlah Defisit')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-'),
                        TextEntry::make('jenis_pembayaran')
                            ->label('Jenis Pembayaran')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('sumber_defisit')
                            ->label('Sumber Defisit')
                            ->placeholder('-'),
                        TextEntry::make('no_lpj')
                            ->label('No. Kwitansi Defisit')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Detail Transfer')
                    ->visible(fn ($record) => $record?->jenis_pembayaran === JenisPengembalian::TRANSFER)
                    ->schema([
                        TextEntry::make('transferDefisit.nama_bank')
                            ->label('Nama Bank')
                            ->placeholder('-'),
                        TextEntry::make('transferDefisit.atas_nama')
                            ->label('Atas Nama')
                            ->placeholder('-'),
                        TextEntry::make('transferDefisit.rekening_tujuan')
                            ->label('Rekening Tujuan')
                            ->placeholder('-'),
                        TextEntry::make('transferDefisit.tanggal_transfer')
                            ->label('Tanggal Transfer')
                            ->date('d M Y')
                            ->placeholder('-'),
                        ViewEntry::make('transferDefisit.bukti_transfer')
                            ->label('Bukti Transfer')
                            ->view('filament.components.attachment-preview')
                            ->viewData(fn($record) => [
                                'url' => $record->transferDefisit?->bukti_transfer ? Storage::url($record->transferDefisit->bukti_transfer) : null,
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
                    ])->columns(2)
            ]);
    }
}
