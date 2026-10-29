<?php

namespace App\Filament\Resources\ItemAnggarans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class ItemAnggaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['kategoriItemAnggaran']))
            ->groups([
                Group::make('kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->label('Project')
                    ->collapsible(),
            ])
            ->defaultGroup('kategoriItemAnggaran.nama_kategori_item_anggaran')
            ->columns([
                TextColumn::make('nama_item_anggaran')
                    ->label('Nama item budget')
                    ->searchable(),
                TextColumn::make('satuan_item_anggaran'),
                TextColumn::make('durasi'),
                TextColumn::make('budget_item_anggaran')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('isEditable.name')
                    ->label('Budget dapat diubah?'),
                TextColumn::make('keterangan'),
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
                textColumns: ['nama_item_anggaran', 'satuan_item_anggaran', 'isEditable.name', 'keterangan'],
                optionalColumns: ['keterangan'],
            ))
            ->filters([
                SelectFilter::make('kategori_item_anggaran_id')
                    ->label('Kategori')
                    ->relationship('kategoriItemAnggaran', 'nama_kategori_item_anggaran'),
            ])
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
