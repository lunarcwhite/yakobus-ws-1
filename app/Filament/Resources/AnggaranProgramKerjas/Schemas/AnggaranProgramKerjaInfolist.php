<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Repeater\TableColumn;

class AnggaranProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Program Kerja')
                    ->schema([

                        TextEntry::make('programKerja.nama_program_kerja')
                            ->label('Nama Program Kerja')
                            ->placeholder('-'),
                        TextEntry::make('total_seluruh_anggaran')
                            ->label('Total Seluruh Anggaran')
                            ->money('IDR', locale: 'id')

                            ->default(0),

                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible(),
                Section::make('Rincian Anggaran')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            // ->grid(2)
                            // ->columns(11)
                            ->table([
                                TableColumn::make('Item anggaran')
                                    ->width('180px'),
                                TableColumn::make('Keterangan')
                                    ->width('120px'),
                                TableColumn::make('Q1')
                                    ->width('20px'),
                                TableColumn::make('Satuan')
                                    ->width('75px'),
                                TableColumn::make('Q2')
                                    ->width('20px'),
                                TableColumn::make('Satuan')
                                    ->width('75px'),
                                TableColumn::make('Q3')
                                    ->width('20px'),
                                TableColumn::make('Satuan')
                                    ->width('75px'),
                                TableColumn::make('Jumlah')
                                    ->width('50px'),
                                TableColumn::make('Harga Satuan')
                                    ->width('50px'),
                                TableColumn::make('Total')
                                    ->width('120px'),
                            ])

                            ->schema([

                                TextEntry::make('itemAnggaran.nama_item_anggaran')
                                    ->label('Item Anggaran')
                                    ->placeholder('-'),
                                    // ->columnSpanFull(),

                                TextEntry::make('keterangan')
                                    ->label('Keterangan')
                                    ->placeholder('-'),
                                    // ->columnSpanFull(),

                                TextEntry::make('q1_kuantitas')->label('Q1')->numeric()->placeholder('-'),
                                TextEntry::make('satuanKuantitas.satuan_kuantitas')->label('Satuan')->placeholder('-'),

                                TextEntry::make('q2_frekuensi')->label('Q2')->numeric()->placeholder('-'),
                                TextEntry::make('satuanFrekuensi.satuan_frekuensi')->label('Satuan')->placeholder('-'),

                                TextEntry::make('q3_volume')->label('Q3')->numeric()->placeholder('-'),
                                TextEntry::make('satuanVolume.satuan_volume')->label('Satuan')->placeholder('-'),

                                TextEntry::make('jumlah_q1_q2_q3')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->placeholder('-'),

                                TextEntry::make('harga_satuan')
                                    ->label('Harga Satuan')
                                    ->money('IDR', locale: 'id')
                                    ->placeholder('-'),

                                TextEntry::make('total')
                                    ->label('Total')
                                    ->money('IDR', locale: 'id')
                                    ->placeholder('-')
                                // TextEntry::make('jenis_pembayaran')
                                //     ->label('Jenis Pembayaran')
                                //     ->placeholder('-'),

                                // TextEntry::make('status_anggaran')
                                //     ->label('Status')
                                //     ->formatStateUsing(fn ($state) => match ($state) {
                                //         1 => 'Dipakai',
                                //         0 => 'Arsip',
                                //         default => '-',
                                //     }),
                            ]),

                    ])
                    ->collapsible()
                    ->columnSpanFull()
                    ->collapsed(false),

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
                    ])
                    ->columns(2),

            ]);
    }
}
