<?php

namespace App\Filament\Resources\Honors\Tables;

use App\Models\Honor;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HonorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.nama')
                    ->label('Program Kerja')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('employee.nama')
                    ->label('Pegawai')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('ekstrakurikuler')
                    ->label('Ekstrakurikuler')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Pramuka', 'pramuka' => 'warning',
                        default => 'gray',
                    })
                    ->searchable(),

                TextColumn::make('pertemuan_honor_count')
                    ->counts('pertemuanHonor')
                    ->label('Jml Pertemuan')
                    ->alignCenter(),

                TextColumn::make('fee')
                    ->label('Fee / Pertemuan')
                    ->money('IDR')
                    ->sortable(),

                IconColumn::make('transport')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                TextColumn::make('total_diterima')
                    ->label('Total Terima')
                    ->money('IDR')
                    ->state(function (Honor $record): float {

                        $count = $record->pertemuanHonor()->count();
                        $transport = $record->transport ? (60000 * $count) : 0;

                        return ($record->fee * $count) + $transport;
                    })
                    ->weight('bold')
                    ->color('success'),
            ])
            ->filters([
                //
            ])
            ->actions([ // Valid V3/V4 syntax uses ->actions() instead of ->recordActions()
                ViewAction::make(),
                EditAction::make(),

            ])
            ->bulkActions([ // Valid V3/V4 syntax uses ->bulkActions()
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
