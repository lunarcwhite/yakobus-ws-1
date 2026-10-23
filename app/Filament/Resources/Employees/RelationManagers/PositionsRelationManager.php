<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PositionsRelationManager extends RelationManager
{
    protected static string $relationship = 'positions';

    protected static ?string $title = 'Daftar Jabatan & Penugasan (WS-4)';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('job_name')
            ->columns([
                TextColumn::make('job_name')
                    ->label('Jabatan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('job_level_name')
                    ->label('Level Jabatan')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('job_type')
                    ->label('Tipe Penugasan')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Struktural' => 'danger',
                        'Ekstrakurikuler' => 'warning',
                        'Bina Prestasi Akademik', 'Bina Prestasi Non-Akademik' => 'success',
                        'Tugas Tambahan' => 'info',
                        'Piket' => 'gray',
                        default => 'secondary',
                    })
                    ->placeholder('-'),

                TextColumn::make('branch_name')
                    ->label('Unit Penugasan')
                    ->searchable()
                    ->placeholder('-'),

                IconColumn::make('is_additional')
                    ->label('Tugas Tambahan')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('assignment_percentage')
                    ->label('Beban Kerja')
                    ->formatStateUsing(fn ($state) => $state ? "{$state}%" : '-')
                    ->alignCenter(),

                TextColumn::make('mpp_status')
                    ->label('Status MPP')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Sudah Approve' => 'success',
                        'Belum Approve' => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Aktif' => 'success',
                        default => 'gray',
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['job_name', 'job_level_name', 'branch_name'],
            ))
            ->filters([
                SelectFilter::make('job_type')
                    ->label('Tipe Penugasan')
                    ->options([
                        'Struktural' => 'Struktural',
                        'Ekstrakurikuler' => 'Ekstrakurikuler',
                        'Bina Prestasi Akademik' => 'Bina Prestasi Akademik',
                        'Bina Prestasi Non-Akademik' => 'Bina Prestasi Non-Akademik',
                        'Tugas Tambahan' => 'Tugas Tambahan',
                        'Piket' => 'Piket',
                        'Non Guru' => 'Non Guru',
                    ]),

                TernaryFilter::make('is_additional')
                    ->label('Tugas Tambahan'),

                SelectFilter::make('branch_name')
                    ->label('Unit Penugasan')
                    ->options([
                        'TK' => 'TK',
                        'SD' => 'SD',
                        'SMP' => 'SMP',
                        'SMA' => 'SMA',
                        'YAYASAN' => 'YAYASAN',
                    ]),
            ])
            ->striped();
    }
}
