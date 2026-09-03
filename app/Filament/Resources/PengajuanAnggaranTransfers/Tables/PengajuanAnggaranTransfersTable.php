<?php

namespace App\Filament\Resources\PengajuanAnggaranTransfers\Tables;

use App\Models\PengajuanAnggaranTransfer;
use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PengajuanAnggaranTransfersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(
                    PengajuanAnggaranTransfer::query()->with(['transferPencairanAnggaran']),
                    'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja'
                )
            )
            ->columns([
                TextColumn::make('transferPencairanAnggaran.atas_nama')
                    ->label('Pembayaran Pada (Nama)')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('transferPencairanAnggaran.nama_bank')
                    ->label('Bank Tujuan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('transferPencairanAnggaran.no_rekening')
                    ->label('No Rekening')
                    ->searchable(),
                TextColumn::make('tanggal_pembayaran')
                    ->label('Tanggal Pembayaran')
                    ->date()
                    ->dateTime('d M Y')
                    ->placeholder('Atur Tanggal Pembayaran')
                    ->icon(fn ($state) => $state ? 'heroicon-m-calendar' : 'heroicon-m-plus-circle') // Calendar if exists, Plus if null
                    ->iconColor(fn ($state) => $state ? 'primary' : 'gray')
                    ->color(fn ($state) => $state ? 'primary' : 'gray')->sortable(),

                TextColumn::make('bank_sumber')
                    ->label('Bank Sumber')
                    ->searchable(),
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
                EditAction::make()->modalHeading('Atur Pembayaran Langsung / Transfer'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
