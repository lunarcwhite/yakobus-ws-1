<?php

namespace App\Filament\Resources\StatusWarnaKegiatans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StatusWarnaKegiatansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('kode_hex')
                    ->label('Warna')
                    ->copyable()
                    ->copyMessage('Kode hex disalin')
                    ->tooltip('Klik untuk salin kode hex'),
                TextColumn::make('status')
                    ->label('Status')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('makna')
                    ->label('Makna')
                    ->searchable()
                    ->wrap()
                    ->limit(60),
                TextColumn::make('masuk_grid')
                    ->label('Masuk Grid?')
                    ->searchable()
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        str_contains(strtolower($state ?? ''), 'ya') => 'success',
                        str_contains(strtolower($state ?? ''), 'tidak') => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('dihitung_sebagai_hari_terdampak')
                    ->label('Hari Terdampak?')
                    ->searchable()
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        str_contains(strtolower($state ?? ''), 'ya') => 'danger',
                        str_contains(strtolower($state ?? ''), 'belum') => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('contoh')
                    ->label('Contoh')
                    ->wrap()
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('cara_baca')
                    ->label('Cara Baca')
                    ->wrap()
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
