<?php

namespace App\Filament\Resources\GroupCeks\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GroupCeksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn($query) => $query
                    ->withCount('pengajuanPencairanAnggaran as totalPengajuan')
                    ->withSum('pengajuanPencairanAnggaran as totalNominal', 'total_pencairan')
                    ->with([
                        'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja.organization',
                        'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
                    ])
            )
            ->columns([
                TextColumn::make('no_cek')
                    ->label('Nomor Cek')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal Group Cek')
                    ->date('d F Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('unit_tercakup')
                    ->label('Unit/Division Terkait')
                    ->state(function ($record) {
                        $units = [];
                        foreach ($record->pengajuanPencairanAnggaran as $pengajuan) {
                            $org = $pengajuan->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization
                                ?? $pengajuan->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization
                                ?? null;
                            if ($org) {
                                $units[] = $org;
                            }
                        }
                        $uniqueUnits = array_unique($units);
                        return count($uniqueUnits) > 0 ? implode(', ', $uniqueUnits) : '-';
                    })
                    ->wrap(),
                TextColumn::make('totalPengajuan')
                    ->label('Jumlah Pengajuan')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('totalNominal')
                    ->label('Total Nominal Cek')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['unit_tercakup'],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                DeleteAction::make(),
                Action::make('Cetak')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->url(fn(\App\Models\GroupCek $record) => route('cetak.group-cek', $record))
                    ->openUrlInNewTab()
                    ->color('success'),
                EditAction::make()
                    ->label('Lihat'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                ])
            ]);
    }
}
