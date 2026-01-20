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
                Section::make('Project')
                    ->schema([

                        TextEntry::make('programKerja.nama_program_kerja')
                            ->label('Nama project')
                            ->placeholder('-'),
                        TextEntry::make('programKerja.anggaran_project')
                            ->label('Total budget project')
                            ->money('IDR', locale: 'id')

                            ->default(0),

                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible(),
                Section::make('Rincian budget project')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            // ->grid(2)
                            // ->columns(11)
                            ->table([
                                TableColumn::make('Budget item')
                                    ->width('180px'),
                                TableColumn::make('Rate')
                                    ->width('100px'),
                                TableColumn::make('Keterangan')
                                    ->width('80px'),
                                TableColumn::make('Qty')
                                    ->width('15px'),
                                TableColumn::make('Sat. Qty')
                                    ->width('75px'),
                                TableColumn::make('Freq')
                                    ->width('15px'),
                                TableColumn::make('Sat. Freq')
                                    ->width('75px'),
                                TableColumn::make('Vol')
                                    ->width('15px'),
                                TableColumn::make('Sat. Vol')
                                    ->width('75px'),
                                TableColumn::make('Total')
                                    ->width('120px'),
                            ])
                            ->schema([

                                TextEntry::make('itemAnggaran.nama_item_anggaran')
                                    ->label('Item Anggaran')
                                    ->placeholder('-'),
                                TextEntry::make('harga_satuan')
                                    ->label('Rate')
                                    // ->money('IDR', locale: 'id')
                                    ->placeholder('-'),
                                TextEntry::make('keterangan')
                                    ->label('Keterangan')
                                    ->placeholder('-'),

                                TextEntry::make('q1_kuantitas')->label('Q1')
                                    ->numeric()
                                    ->placeholder('-'),
                                TextEntry::make('satuanKuantitas.satuan_kuantitas')
                                    ->label('Satuan')
                                    ->placeholder('-'),

                                TextEntry::make('q2_frekuensi')->label('Q2')
                                    ->numeric()
                                    ->placeholder('-'),
                                TextEntry::make('satuanFrekuensi.satuan_frekuensi')
                                    ->label('Satuan')
                                    ->placeholder('-'),

                                TextEntry::make('q3_volume')->label('Q3')
                                    ->numeric()
                                    ->placeholder('-'),
                                TextEntry::make('satuanVolume.satuan_volume')
                                    ->label('Satuan')
                                    ->placeholder('-'),

                                TextEntry::make('total_budget_line')
                                    ->label('Total')
                                    ->money('IDR', locale: 'id')
                                    ->placeholder('-')
                            ]),

                    ])
                    ->collapsible()
                    ->columnSpanFull()
                    ->collapsed(false),

                // Section::make('Informasi Sistem')
                //     ->schema([
                //         TextEntry::make('created_at')
                //             ->label('Dibuat Pada')
                //             ->dateTime('d M Y H:i')
                //             ->placeholder('-'),
                //         TextEntry::make('updated_at')
                //             ->label('Diperbarui Pada')
                //             ->dateTime('d M Y H:i')
                //             ->placeholder('-'),
                //     ])
                //     ->columns(2),

            ]);
    }
}
