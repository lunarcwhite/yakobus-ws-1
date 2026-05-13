<?php

namespace App\Filament\Resources\GroupCeks\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GroupCeksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => $query->withCount('pengajuanPencairanAnggaran as totalPengajuan'))
            ->columns([
                TextColumn::make('no_cek')
                    ->searchable(),
                TextColumn::make('tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('totalPengajuan')
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('Cetak')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->url(fn(\App\Models\GroupCek $record) => route('cetak.group-cek', $record))
                    ->openUrlInNewTab()
                    ->color('success'),
                EditAction::make()
                    ->label('Lihat'),
            ]);
    }
}
