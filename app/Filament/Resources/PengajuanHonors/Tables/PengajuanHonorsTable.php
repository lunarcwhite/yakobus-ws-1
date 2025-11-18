<?php

namespace App\Filament\Resources\PengajuanHonors\Tables;

use App\Models\PengajuanHonor;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PengajuanHonorsTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                PengajuanHonor::query()
                    ->when(
                        $user
                        && optional($user->organization)->nama_organization !== 'SUPER_ADMIN'
                        && optional($user->organization)->nama_organization !== 'PLH',
                        fn ($query) => $query->whereHas('programKerja', function ($q) use ($user) {
                            $q->where('id_organization', $user->id_organization);
                        })
                    )
            )

            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Program Kerja')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.nama')
                    ->searchable()
                    ->label('Pegawai')
                    ->sortable(),
                TextColumn::make('bulan')
                    ->searchable(),
                TextColumn::make('kegiatan')
                    ->searchable(),
                TextColumn::make('tanggal_mulai_kegiatan')
                    ->date()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal_selesai_kegiatan')
                    ->date()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jumlah_frekuensi')
                    ->numeric()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('satuanFrekuensi.satuan_frekuensi')
                    ->searchable()
                    ->label('Satuan Frekuensi')
                    ->sortable(),
                TextColumn::make('anggaran_per_kegiatan')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format($state, 0, ',', '.'))

                    ->searchable()
                    ->label('Anggaran Per Kegiatan')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->state(function ($record) {
                        return $record->jumlah_frekuensi * $record->anggaran_per_kegiatan;
                    })
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->searchable()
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
