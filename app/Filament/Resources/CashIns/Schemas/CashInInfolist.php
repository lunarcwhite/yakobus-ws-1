<?php

namespace App\Filament\Resources\CashIns\Schemas;

use App\Enums\JenisPengembalian;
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
                        TextEntry::make('tanggalFrekuensiPelaksanaanProject.nama_sub_kegiatan')
                            ->label('Project / Kegiatan')
                            ->placeholder('-'),
                        TextEntry::make('nominal_pengembalian')
                            ->label('Nominal Pengembalian')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-'),
                        TextEntry::make('jenis_pengembalian')
                            ->label('Jenis Pengembalian')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('sumber_pengembalian')
                            ->label('Sumber Pengembalian')
                            ->placeholder('-'),
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Detail Transfer')
                    ->visible(fn ($record) => $record?->jenis_pengembalian === JenisPengembalian::TRANSFER)
                    ->schema([
                        TextEntry::make('transferCashIn.nama_bank')
                            ->label('Nama Bank')
                            ->placeholder('-'),
                        TextEntry::make('transferCashIn.atas_nama')
                            ->label('Atas Nama')
                            ->placeholder('-'),
                        TextEntry::make('transferCashIn.rekening_tujuan')
                            ->label('Rekening Tujuan')
                            ->placeholder('-'),
                        TextEntry::make('transferCashIn.tanggal_transfer')
                            ->label('Tanggal Transfer')
                            ->date('d M Y')
                            ->placeholder('-'),
                        ViewEntry::make('transferCashIn.bukti_transfer')
                            ->label('Bukti Transfer')
                            ->view('filament.components.attachment-preview')
                            ->viewData(fn($record) => [
                                'url' => $record->transferCashIn?->bukti_transfer ? Storage::url($record->transferCashIn->bukti_transfer) : null,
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
                    ])->columns(2)
            ]);
    }
}
