<?php

namespace App\Filament\Resources\GroupCeks\RelationManagers;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Actions;
use Filament\Actions\AttachAction;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;

class PengajuanPencairanAnggaransRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajuanPencairanAnggarans';

    public function isReadOnly(): bool
    {
        return true;
    }
    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->with([
                    // Eager load untuk kolom 'Nama project', 'Nama event', dan 'Unit/division'
                    'tanggalPelaksanaanKegiatan' => function ($q) {
                        $q->with(['programKerja.organization']);
                    },
                    // Eager load untuk deskripsi 'Nama event' ($record->tanggalFrekuensiPelaksanaanProject)
                    'tanggalFrekuensiPelaksanaanProject',
                    // Eager load untuk kolom 'Budget item' yang relasinya cukup dalam
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran'
                ]);
            })
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Nama project')
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama event')
                    ->description(function ($record) {
                        return $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? null;
                    })
                    ->sortable(),
                TextColumn::make('rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->alignStart()
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('Budget item'),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan'),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->sortable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectOptionsQuery(function ($query) {
                        return $query->whereNull('id_group_cek')->where('jenis_pencairan_anggaran', 'Cash');
                    }),
            ])
            ->striped();
    }
}
