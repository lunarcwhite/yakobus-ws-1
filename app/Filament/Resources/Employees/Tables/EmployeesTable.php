<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Models\Employee;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_id')->label('Kode Pegawai')
                    ->searchable(),
                TextColumn::make('nama')
                    ->searchable(),
                TextColumn::make('mobile_phone')
                    ->label('No. Telepon / WA')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('unit')
                    ->label('Unit')
                    ->searchable(),
                TextColumn::make('job_position')->label('Jabatan')
                    ->searchable(),
                TextColumn::make('job_level')->label('Level Jabatan')
                    ->searchable(),
                TextColumn::make('employment_status')->label('Ikatan Kerja')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'PKWTT' => 'success',
                        'PKWT' => 'info',
                        'PKS' => 'warning',
                        default => 'gray',
                    })
                    ->searchable(),
                IconColumn::make('is_active')->label('Aktif')
                    ->boolean()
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
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama', 'email', 'unit', 'job_position', 'job_level'],
                optionalColumns: ['mobile_phone', 'email', 'job_level'],
            ))
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),

                SelectFilter::make('employment_status')
                    ->label('Status Ikatan Kerja')
                    ->options([
                        'PKWTT' => 'PKWTT',
                        'PKWT' => 'PKWT',
                        'PKS' => 'PKS',
                        'Magang' => 'Magang',
                        'Outsourcing' => 'Outsourcing',
                    ]),

                SelectFilter::make('unit')
                    ->label('Unit')
                    ->searchable()
                    ->preload()
                    ->options(
                        fn () => Employee::query()
                            ->whereNotNull('unit')
                            ->distinct()
                            ->pluck('unit')
                            ->mapWithKeys(fn ($value) => [$value => Str::limit($value, 30)])
                    ),

                SelectFilter::make('job_position')
                    ->label('Jabatan')
                    ->searchable()
                    ->preload()
                    ->options(
                        fn () => Employee::query()
                            ->whereNotNull('job_position')
                            ->distinct()
                            ->pluck('job_position')
                            ->mapWithKeys(fn ($value) => [$value => Str::limit($value, 30)]) // label truncated, key real
                    ),

                SelectFilter::make('job_level')
                    ->label('Level Jabatan')
                    ->searchable()
                    ->preload()
                    ->options(
                        fn () => Employee::query()
                            ->whereNotNull('job_level')
                            ->distinct()
                            ->pluck('job_level')
                            ->mapWithKeys(fn ($value) => [$value => Str::limit($value, 30)])
                    ),
            ])
            ->recordActions([
                EditAction::make()
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
