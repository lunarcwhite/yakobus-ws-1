<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas\Tables;

use App\Utils\QueryUtils;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PerencanaanProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                QueryUtils::applyAccessControl($query);
            })
            ->columns([
                TextColumn::make('kode_program_kerja')->label('Kode Program Kerja')->searchable(),
                TextColumn::make('nama_program_kerja')->label('Nama Program Kerja')->searchable(),
                TextColumn::make('tahunPelajaran.tahun_pelajaran')->label('Tahun Pelajaran')->searchable()->sortable(),
                TextColumn::make('bidang.nama_bidang')->searchable()->sortable(),
                TextColumn::make('organization.nama_organization')->label('Unit')->searchable()->sortable(),
                TextColumn::make('kriteria_sasaran_peserta')->label('Kriteria Sasaran Peserta')->searchable(),
                TextColumn::make('tanggal_mulai_rentang_program')->label('Tanggal Mulai Rentang Program')->date()->sortable(),
                TextColumn::make('tanggal_selesai_rentang_program')->label('Tanggal Selesai Rentang Program')->date()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Pilih program kerja'),
            ]);
    }
}
