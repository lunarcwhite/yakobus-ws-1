<?php

namespace App\Filament\Resources\BuktiPenerimaans\RelationManagers;

use App\Enums\JenisPengembalian;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CashInsRelationManager extends RelationManager
{
    protected static string $relationship = 'cashIns';

    protected static ?string $title = 'Daftar Cash In';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(function ($query) {
                $query->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization']);
            })
            ->columns([
                TextColumn::make('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->sortable(),
                TextColumn::make('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->description(fn($record) => $record->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja)
                    ->label('Event')
                    ->sortable(),
                TextColumn::make('jumlah_yang_dikembalikan')
                    ->label('Jumlah Yang Dikembalikan')
                    ->alignEnd()
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('jenis_pengembalian')
                    ->label('Jenis Pengembalian')
                    ->badge()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                AssociateAction::make()
                    ->label('Hubungkan Cash In')
                    ->modalHeading('Hubungkan Cash In ke Bukti Penerimaan')
                    ->preloadRecordSelect()
                    ->recordTitle(fn($record) => ($record->tanggalFrekuensiPelaksanaanProject?->nama_sub_kegiatan ?? 'N/A') . " - Rp " . number_format($record->jumlah_yang_dikembalikan, 0, ',', '.'))
                    ->recordSelectOptionsQuery(
                        fn($query) => $query
                            ->whereIn('jenis_pengembalian', [JenisPengembalian::CASH, JenisPengembalian::TRANSFER])
                            ->where('jumlah_yang_dikembalikan', '<=', 500000)
                            ->whereNull('id_bukti_penerimaan')
                    ),
            ])
            ->recordActions([
                DissociateAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                ]),
            ])
            ->striped();
    }
}
