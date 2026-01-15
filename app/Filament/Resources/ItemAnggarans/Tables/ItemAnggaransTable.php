<?php

namespace App\Filament\Resources\ItemAnggarans\Tables;

use App\Models\isEditable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ItemAnggaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kategoriItemAnggaran.nama_kategori_item_anggaran')

                    ->label('Kategori')
                    ->searchable(),
                TextColumn::make('nama_item_anggaran')
                    ->label('Nama item anggaran')
                    ->searchable(),
                TextColumn::make('satuan_item_anggaran')
                    ->searchable(),
                TextColumn::make('durasi'),
                TextColumn::make('budget_item_anggaran')
                    ->prefix('Rp. ')
                    ->searchable(),
                TextColumn::make('isEditable')
                    ->label('Budget dapat diubah?')
                    ->formatStateUsing(fn($state) => match ($state) {
                        isEditable::Yes => 'Yes',
                        isEditable::No => 'No',
                        default => '-',
                    })
                    ->searchable(),
                TextColumn::make('keterangan')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kategori_item_anggaran_id')
                    ->label('Kategori')
                    ->relationship('kategoriItemAnggaran', 'nama_kategori_item_anggaran')
                    ->searchable()
                    ->preload(),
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
