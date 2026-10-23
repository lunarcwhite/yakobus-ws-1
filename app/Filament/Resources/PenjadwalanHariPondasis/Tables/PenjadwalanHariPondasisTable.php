<?php

namespace App\Filament\Resources\PenjadwalanHariPondasis\Tables;

use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PenjadwalanHariPondasisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Agenda Yayasan')
                    ->searchable()
                    ->html()
                    ->formatStateUsing(fn($state, $record) => "
                            <div>
                                <strong>{$state}</strong><br>
                                <span class='text-gray-500 text-sm'>{$record->description}</span>
                            </div>
                        "),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->html()
                    ->getStateUsing(function ($record) {

                        $startDate = $record->start_date ?? null;
                        $endDate = $record->end_date ?? null;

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
                    ->sortable('start_date'),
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
                textColumns: ['name'],
            ))
            ->filters([
                //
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
