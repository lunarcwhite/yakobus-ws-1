<?php

namespace App\Filament\Resources\BuktiPengeluarans\RelationManagers;

use App\Enums\JenisPengembalian;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DefisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'defisits';

    protected static ?string $title = 'Daftar Defisit';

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
                    ->description(fn($record) => $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja)
                    ->label('Event')
                    ->sortable(),
                TextColumn::make('jumlah_defisit')
                    ->label('Jumlah Defisit')
                    ->alignEnd()
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('jenis_pembayaran')
                    ->label('Jenis Pembayaran')
                    ->badge()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization', 'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan'],
            ))
            ->filters([
                //
            ])
            ->headerActions([
                AssociateAction::make()
                    ->label('Hubungkan Defisit')
                    ->modalHeading('Hubungkan Defisit ke Bukti Pengeluaran')
                    ->preloadRecordSelect()
                    ->recordTitle(fn($record) => ($record->tanggalFrekuensiPelaksanaanProject?->nama_sub_kegiatan ?? 'N/A') . " - Rp " . number_format($record->jumlah_defisit, 0, ',', '.'))
                    ->recordSelectOptionsQuery(
                        fn($query) => $query
                            ->where('jenis_pembayaran', JenisPengembalian::CASH)
                            ->where('jumlah_defisit', '<=', 500000)
                            ->whereNull('id_bukti_pengeluaran')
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
