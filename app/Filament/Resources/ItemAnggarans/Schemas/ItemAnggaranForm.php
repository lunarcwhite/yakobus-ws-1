<?php

namespace App\Filament\Resources\ItemAnggarans\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ItemAnggaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([
                    Select::make('kategori_item_anggaran_id')->label('Kategori Item Anggaran')
                        ->relationship('kategoriItemAnggaran', 'nama_kategori_item_anggaran'),
                    Group::make()->schema([
                        TextInput::make('nama_item_anggaran')->label('Nama')
                            ->required(),
                        TextInput::make('satuan_item_anggaran')->label('Satuan')
                            ->placeholder('Contoh: Kegiatan')
                            ->required(),
                    ])->columns(2),
                    Group::make()->schema([

                        TextInput::make('volume_durasi')
                            ->numeric()
                            ->placeholder('Contoh: 2'),
                        TextInput::make('satuan_durasi')
                            ->placeholder('Contoh: Menit'),
                    ])->columns(2),
                    Group::make()->schema([

                        TextInput::make('budget_item_anggaran')
                            ->numeric()
                            ->placeholder('Contoh: 100000'),
                        Select::make('isEditable')
                            ->label('Budget item anggaran dapat diubah?')
                            ->options([
                                1 => 'Yes',
                                0 => 'No',
                            ])
                    ])->columns(2),
                    Textarea::make('keterangan')->rows(4),
                ])->columnSpanFull(),
            ]);
    }
}
