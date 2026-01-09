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
                TextColumn::make('nama_program_kerja')->label('Nama Project')->searchable(),
                TextColumn::make('organization.nama_organization')->label('Unit/division')->searchable()->sortable(),
                TextColumn::make('kriteria_sasaran_peserta')
                    ->label('Sasaran Peserta')
                    ->state(function ($record) {
                        return $record->sasaranPeserta
                            ->map(function ($sasaran) {
                                return trim(
                                    $sasaran->jumlah_peserta . ' ' .
                                        ($sasaran->satuanPeserta->satuan_peserta ?? '') . ' ' .
                                        ($sasaran->jenjang->jenjang ?? '')
                                );
                            })
                            ->implode(', ');
                    }),
                TextColumn::make('tanggal_mulai_rentang_program')->label('Tanggal Mulai Rentang Project')->date()->sortable(),
                TextColumn::make('tanggal_selesai_rentang_program')->label('Tanggal Selesai Rentang Project')->date()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Pilih project'),
            ]);
    }
}
