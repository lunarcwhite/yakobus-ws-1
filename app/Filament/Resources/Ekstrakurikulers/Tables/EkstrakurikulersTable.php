<?php

namespace App\Filament\Resources\Ekstrakurikulers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class EkstrakurikulersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_ekskul')
                    ->label('Nama Ekskul')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('tempat_pelaksanaan')
                    ->label('Tempat')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('kuota')
                    ->label('Kuota')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('minimal_kuota')
                    ->label('Min. Kuota')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('fee_pertemuan')
                    ->label('Fee / Pertemuan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                IconColumn::make('is_wajib')
                    ->label('Wajib')
                    ->boolean(),

                IconColumn::make('is_pilihan_1')
                    ->label('Pilihan 1')
                    ->boolean(),

                IconColumn::make('is_pilihan_2')
                    ->label('Pilihan 2')
                    ->boolean(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Program Kerja')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),

                TernaryFilter::make('is_wajib')
                    ->label('Wajib')
                    ->trueLabel('Wajib')
                    ->falseLabel('Tidak Wajib'),

                TernaryFilter::make('is_pilihan_1')
                    ->label('Pilihan 1'),

                TernaryFilter::make('is_pilihan_2')
                    ->label('Pilihan 2'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('nama_ekskul');
    }
}
