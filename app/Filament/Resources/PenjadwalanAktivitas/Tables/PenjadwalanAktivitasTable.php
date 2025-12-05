<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Tables;

use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PenjadwalanAktivitasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Kegiatan')
                    ->searchable(),
                TextColumn::make('organisasi.nama_organization')
                    ->label('Unit')
                    ->searchable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->html()
                    ->getStateUsing(function ($record) {

                        $startDate = $record->tanggal_mulai ?? null;
                        $endDate = $record->tanggal_selesai ?? null;

                        if (! $startDate) {
                            return '-';
                        }

                        try {
                            $start = Carbon::parse($startDate)->locale('id')->translatedFormat('d M Y');
                            $end = $endDate
                                ? Carbon::parse($endDate)->locale('id')->translatedFormat('d M Y')
                                : null;

                        } catch (\Exception $e) {
                            return '-';
                        }

                        if ($end && $startDate !== $endDate) {
                            return "<span>{$start} - {$end}</span>";
                        }

                        return "<span>{$start}</span>";
                    })
                    ->sortable('tanggal_mulai'),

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
                EditAction::make(),
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
