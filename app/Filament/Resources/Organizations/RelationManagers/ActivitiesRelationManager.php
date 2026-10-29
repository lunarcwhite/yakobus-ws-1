<?php

namespace App\Filament\Resources\Organizations\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Riwayat Perubahan Budget Baseline';

    protected static ?string $pluralModelLabel = 'Riwayat Baseline';

    protected static ?string $pluralLabel = 'Riwayat Baseline';

    protected static ?string $modelLabel = 'Riwayat Baseline';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                TextColumn::make('description')
                    ->label('Deskripsi Aktivitas')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('causer.name')
                    ->label('Oleh')
                    ->placeholder('System')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Waktu Kejadian')
                    ->dateTime('d F Y H:i:s')
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['description', 'causer.name'],
            ))
            ->defaultSort('created_at', 'desc')
            ->filters([
                //
            ]);
    }
}
