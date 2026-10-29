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
                    ->description(fn($record) => $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja)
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
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization', 'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan'],
            ))
            ->filters([
                //
            ])
            ->headerActions([
                AssociateAction::make()
                    ->label('Hubungkan Cash In')
                    ->modalHeading('Hubungkan Cash In ke Bukti Penerimaan')
                    ->preloadRecordSelect()
                    ->recordTitle(function ($record) {
                        $frekuensi = $record->tanggalFrekuensiPelaksanaanProject;
                        $kegiatan = $frekuensi?->tanggalPelaksanaanKegiatan;
                        $unit = $kegiatan?->programKerja?->organization?->nama_organization;
                        $unitBadge = $unit ? "【{$unit}】 " : '';
                        $eventName = $kegiatan?->nama_kegiatan ?? $frekuensi?->nama_sub_kegiatan ?? "Cash In #{$record->id}";
                        $subName = ($frekuensi?->nama_sub_kegiatan && $frekuensi->nama_sub_kegiatan !== '-' && $frekuensi->nama_sub_kegiatan !== $kegiatan?->nama_kegiatan)
                            ? " - {$frekuensi->nama_sub_kegiatan}"
                            : '';
                        $jenis = $record->jenis_pengembalian?->getLabel() ?? 'Cash';
                        $nominal = 'Rp ' . number_format((float) $record->jumlah_yang_dikembalikan, 0, ',', '.');
                        $noLpj = $record->no_lpj ? " [{$record->no_lpj}]" : '';

                        return "{$unitBadge}{$eventName}{$subName} ({$jenis}) — {$nominal}{$noLpj}";
                    })
                    ->recordSelectOptionsQuery(
                        fn($query) => $query
                            ->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization'])
                            ->whereIn('jenis_pengembalian', [JenisPengembalian::CASH, JenisPengembalian::TRANSFER])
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
