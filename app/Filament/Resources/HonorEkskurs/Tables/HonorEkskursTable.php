<?php

namespace App\Filament\Resources\HonorEkskurs\Tables;

use App\Models\HonorEkskur;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HonorEkskursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nama_program_api') // base field, not relationship
                    ->label('Program Kerja')
                    ->formatStateUsing(function ($state, HonorEkskur $record) {
                        return $record->programKerja?->nama_program_kerja
                            ?? $record->nama_program_api;
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function ($q) use ($search) {
                            $q->whereHas('programKerja', function ($subQuery) use ($search) {
                                $subQuery->where('nama_program_kerja', 'like', "%{$search}%");
                            })->orWhere('nama_program_api', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),

                TextColumn::make('guru_pendukung_api')
                    ->label('Pelatih / Guru Pendukung')
                    ->formatStateUsing(function ($state, HonorEkskur $record) {
                        return $record->employee?->nama
                            ?? $record->guru_pendukung_api;
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function ($q) use ($search) {
                            $q->whereHas('employee', function ($subQuery) use ($search) {
                                $subQuery->where('nama', 'like', "%{$search}%");
                            })->orWhere('guru_pendukung_api', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),

                TextColumn::make('ekstrakurikuler')
                    ->label('Ekstrakurikuler')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('pertemuan_honor_count')
                    ->counts('pertemuanHonor')
                    ->label('Jml Pertemuan')
                    ->alignCenter(),

                TextColumn::make('fee')
                    ->label('Fee Bersih per Pertemuan')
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
                    ->state(function (HonorEkskur $record): float {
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
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
