<?php

namespace App\Filament\Resources\RealisasiAnggarans\Tables;

use App\Models\BulanPelaporanLPJ;
use App\Models\RealisasiAnggaran;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RealisasiAnggaransTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                BulanPelaporanLPJ::query()
                    ->when(
                        $user && optional($user->organization)->nama_organization != 'SUPER_ADMIN' && optional($user->organization)->nama_organization != 'PLH',
                        callback: fn ($query) => $query->whereHas('programKerja', fn ($q) => $q->where('id_organization', $user->id_organization)
                        )
                    )
                    ->withSum('realisasiAnggaran', 'total')
            )
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Program Kerja')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bulan_pelaporan')
                    ->label('Bulan Pelaporan')
                    ->sortable(),
                TextColumn::make('realisasi_anggaran_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Realisasi Anggaran')
                    ->money('IDR', true) // optional formatting
                    ->sortable(),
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
                SelectFilter::make('bulan_pelaporan')
                    ->label('Bulan')
                    ->options([
                        'Januari' => 'Januari',
                        'Februari' => 'Februari',
                        'Maret' => 'Maret',
                        'April' => 'April',
                        'Mei' => 'Mei',
                        'Juni' => 'Juni',
                        'Juli' => 'Juli',
                        'Agustus' => 'Agustus',
                        'September' => 'September',
                        'Oktober' => 'Oktober',
                        'November' => 'November',
                        'Desember' => 'Desember',
                    ])
                    ->placeholder('Semua Bulan'),
            ])
            ->recordUrl(function ($record) {
                $realisasiAnggaranId = RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $record->id)->value('id');

                return $realisasiAnggaranId ? route('filament.admin.resources.realisasi-anggarans.view', ['record' => $realisasiAnggaranId]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.realisasi-anggarans.view', [
                        'record' => RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $record->id)->value('id'),
                    ]))
                    ->visible(fn ($record) => ! is_null(
                        RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $record->id)->value('id')
                    )),
                EditAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.realisasi-anggarans.edit', [
                        'record' => RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $record->id)->value('id'),
                    ]))
                    ->visible(fn ($record) => ! is_null(
                        RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $record->id)->value('id')
                    )),

            ])
            ->toolbarActions([
                //   BulkActionGroup::make([
                //       DeleteBulkAction::make(),
                //   ]),
            ]);
    }
}
