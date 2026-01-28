<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use App\Filament\Helpers\CustomizedRateBadgeHelper;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Schemas\Components\Utilities\Get;

class AnggaranProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project')
                    ->schema([
                        TextEntry::make('nama_project')
                            ->label('Nama project')
                            ->placeholder('-'),
                        TextEntry::make('anggaran_project')
                            ->money('IDR')
                            ->label('Total budget project')
                            ->default(0),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible(),
                Section::make('Rincian budget project')
                    ->schema([
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                            ->hiddenLabel()
                            ->contained(false)
                            ->schema([
                                TextEntry::make('nama_kegiatan')
                                    ->hiddenLabel()
                                    ->weight('bold')
                                    ->color('primary'),
                                RepeatableEntry::make('budgetCategories')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make(name: 'nama_kategori')
                                            ->hiddenLabel()
                                            ->weight('bold')
                                            ->color('info'),
                                        RepeatableEntry::make('items')
                                            ->hiddenLabel()
                                            ->contained(false)
                                            ->table([
                                                TableColumn::make('Budget item'),
                                                TableColumn::make('Rate'),
                                                TableColumn::make('Keterangan'),
                                                TableColumn::make('Qty'),
                                                TableColumn::make('Freq'),
                                                TableColumn::make('Vol'),
                                                TableColumn::make('Total'),
                                            ])
                                            ->schema([
                                                TextEntry::make('nama_item_anggaran')
                                                    ->label('Item Anggaran')
                                                    ->placeholder('-'),
                                                TextEntry::make('harga_satuan')
                                                    ->label('Rate')
                                                    ->html()
                                                    ->placeholder('-'),
                                                TextEntry::make('keterangan')
                                                    ->label('Keterangan')
                                                    ->placeholder('-'),

                                                TextEntry::make('qty')->label('Q1')
                                                    ->numeric()
                                                    ->placeholder('-'),

                                                TextEntry::make('freq')->label('Q2')
                                                    ->numeric()
                                                    ->placeholder('-'),

                                                TextEntry::make('vol')->label('Q3')
                                                    ->numeric()
                                                    ->placeholder('-'),

                                                TextEntry::make('total_budget_line')
                                                    ->label('Total')
                                                    ->money('IDR', locale: 'id')
                                                    ->placeholder('-')
                                            ]),
                                    ]),
                            ])
                            ->columnSpanFull()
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
