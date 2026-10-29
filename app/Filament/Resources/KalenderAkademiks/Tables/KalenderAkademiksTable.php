<?php

namespace App\Filament\Resources\KalenderAkademiks\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KalenderAkademiksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['tahunPelajaran']))
            ->columns([
                TextColumn::make('tahunPelajaran.tahun_pelajaran')
                    ->label('Tahun Pelajaran')
                    ->sortable(),
                TextColumn::make('nama_sekolah')
                    ->label('Nama Sekolah')
                    ->searchable(),
                TextColumn::make('yayasan')
                    ->searchable(),
                IconColumn::make('show_conflicts')
                    ->label('Show Conflicts')
                    ->boolean(),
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
                textColumns: ['nama_sekolah', 'yayasan'],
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
