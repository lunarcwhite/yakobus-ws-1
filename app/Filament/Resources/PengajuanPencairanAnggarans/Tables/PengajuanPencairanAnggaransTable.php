<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Tables;

use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Request;

class PengajuanPencairanAnggaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->groups([
                Group::make('jenis_pencairan_anggaran')
                    ->label('Jenis pencairan')
                    ->collapsible(),
                Group::make('tanggal_dibutuhkan')
                    ->label('Tanggal dibutuhkan')
                    ->collapsible(),
            ])
            ->defaultGroup('jenis_pencairan_anggaran')
            ->columns([
                TextColumn::make('tanggal_dibutuhkan')
                    ->date('d m Y')
                    ->sortable(),
                TextColumn::make('keterangan_kebutuhan_anggaran')
                    ->label('Kebutuhan anggaran')
                    ->searchable(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->badge(),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->label('Total pencairan'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([])
            ->defaultSort('tanggal_dibutuhkan', 'asc');;
    }
}
