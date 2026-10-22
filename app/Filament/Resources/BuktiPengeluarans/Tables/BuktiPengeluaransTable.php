<?php

namespace App\Filament\Resources\BuktiPengeluarans\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BuktiPengeluaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                \App\Models\BuktiPengeluaran::query()->withSum('defisits', 'jumlah_defisit')
            )
            ->columns([
                TextColumn::make('no_bukti')
                    ->label('Nomor Bukti')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal Bukti')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('defisits_sum_jumlah_defisit')
                    ->label('Total Pengeluaran')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Diperbarui Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('cetak')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn(\App\Models\BuktiPengeluaran $record) => route('cetak.bukti-pengeluaran', $record))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
