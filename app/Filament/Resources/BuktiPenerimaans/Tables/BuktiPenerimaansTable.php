<?php

namespace App\Filament\Resources\BuktiPenerimaans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BuktiPenerimaansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                \App\Models\BuktiPenerimaan::query()->withSum('cashIns', 'jumlah_yang_dikembalikan')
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
                TextColumn::make('cash_ins_sum_jumlah_yang_dikembalikan')
                    ->label('Total Penerimaan')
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
                    ->url(fn(\App\Models\BuktiPenerimaan $record) => route('cetak.bukti-penerimaan', $record))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
