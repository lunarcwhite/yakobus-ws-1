<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Tables;

use App\Models\PengajuanPencairanAnggaran;
use App\Utils\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PengajuanPencairanAnggaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(PengajuanPencairanAnggaran::query(), 'programKerja')
            )
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Program Kerja')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('keterangan_kebutuhan_anggaran')
                    ->label('Kebutuhan anggaran')
                    ->searchable(),
                TextColumn::make('jumlah_pengajuan_pencairan_anggaran')
                    ->label('Jumlah anggaran yang diperlukan')
                    ->prefix('Rp ')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('kategoriItemAnggaranPengajuanPencairanAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->label('Kategori item anggaran')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->date()
                    ->sortable(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->badge(),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                    ->label('Nama bank')
                    ->badge(),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.atas_nama')
                    ->label('Atas nama')
                    ->badge(),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.no_rekening')
                    ->label('No rekening')
                    ->badge(),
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
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
