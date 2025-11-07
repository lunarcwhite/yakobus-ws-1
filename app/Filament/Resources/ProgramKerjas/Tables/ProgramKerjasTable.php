<?php

namespace App\Filament\Resources\ProgramKerjas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id_tahun_pelajaran')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('id_bidang')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('id_organization')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('kode_program_kerja')
                    ->searchable(),
                TextColumn::make('nama_program_kerja')
                    ->searchable(),
                TextColumn::make('tanggal_mulai_rentang_program')
                    ->date()
                    ->sortable(),
                TextColumn::make('tanggal_selesai_rentang_program')
                    ->date()
                    ->sortable(),
                TextColumn::make('kriteria_sasaran_peserta')
                    ->searchable(),
                TextColumn::make('status_approval')
                    ->numeric()
                    ->sortable(),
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
                //
            ])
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
