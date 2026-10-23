<?php

namespace App\Filament\Resources\KategoriItemAnggarans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KategoriItemAnggaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['satuanKuantitas', 'satuanFrekuensi', 'satuanVolume']))
            ->columns([
                TextColumn::make('nama_kategori_item_anggaran')
                    ->label('Nama kategori')
                    ->searchable(),
                TextColumn::make('max_perubahan_persen')
                    ->label('Max perubahan budget dalam persen')
                    ->suffix('%'),
                TextColumn::make('satuanKuantitas.satuan_kuantitas')
                    ->label('Default satuan kuantitas'),
                TextColumn::make('satuanFrekuensi.satuan_frekuensi')
                    ->label('Default satuan frekuensi'),
                TextColumn::make('satuanVolume.satuan_volume')
                    ->label('Default satuan volume'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_kategori_item_anggaran', 'satuanKuantitas.satuan_kuantitas', 'satuanFrekuensi.satuan_frekuensi', 'satuanVolume.satuan_volume'],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
