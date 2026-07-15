<?php

namespace App\Filament\Resources\FaseProgramKerjas\Tables;

use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FaseProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => QueryUtils::applyAccessControl($query, 'programKerja'))
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('faseAktifitas.fase')
                    ->label('Fase')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('aktivitas_kunci')
                    ->label('Kegiatan Utama')
                    ->html()
                    ->default(function ($record) {
                        $items = $record->aktifitasKunci->pluck('aktivitas_kunci');

                        if ($items->isEmpty()) {
                            return '-';
                        }

                        return $items->values()->map(function ($item, $index) {
                            $number = $index + 1;

                            return "{$number}. {$item}";
                        })->join('<br>');
                    }),
                TextColumn::make('rencana_mulai')
                    ->label('Rencana Mulai')
                    ->date('Y-m-d')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rencana_selesai')
                    ->label('Rencana Selesai')
                    ->date('Y-m-d')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.firstAktor.darci.darci')
                    ->label('PIC')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('aktual_selesai')
                    ->label('Aktual Selesai')
                    ->date('Y-m-d')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('status')
                    ->boolean()
                    ->label('Status')

                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('programKerja')
                    ->relationship('programKerja', 'nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->preload(),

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
