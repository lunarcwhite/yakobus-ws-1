<?php

namespace App\Filament\Resources\Organizations\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class OrganizationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_organization')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('nama_organization_full')
                    ->label('Full name'),
                TextColumn::make('kategori')
                    ->formatStateUsing(fn($state) => $state->label()),
                TextColumn::make('anggaran_organization')
                    ->label('Budget')
                    ->money('IDR'),
                TextColumn::make('jumlah_siswa'),
                TextColumn::make('anggaran_per_siswa')
                    ->label('Budget per siswa')
                    ->money('IDR'),
                CheckboxColumn::make('is_active')
                    ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN'))
                    ->label('Active'),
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
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make()
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->after(function () {}),
                ])->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
            ]);
    }
}
