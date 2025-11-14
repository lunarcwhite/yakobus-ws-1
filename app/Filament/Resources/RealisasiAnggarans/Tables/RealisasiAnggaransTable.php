<?php

namespace App\Filament\Resources\RealisasiAnggarans\Tables;

use App\Models\BulanPelaporanLPJ;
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
            )
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Program Kerja')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bulan_pelaporan')
                    ->label('Bulan Pelaporan')
                    ->formatStateUsing(fn ($state) => \Carbon\Carbon::parse($state)->translatedFormat('F'))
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
                SelectFilter::make('program_kerja')
                    ->label('Program Kerja')
                    ->relationship('programKerja', 'nama_program_kerja'),
                SelectFilter::make('bulan_pelaporan')
                    ->label('Bulan')
                    ->options([
                        '2000-01-01' => 'Januari',
                        '2000-02-01' => 'Februari',
                        '2000-03-01' => 'Maret',
                        '2000-04-01' => 'April',
                        '2000-05-01' => 'Mei',
                        '2000-06-01' => 'Juni',
                        '2000-07-01' => 'Juli',
                        '2000-08-01' => 'Agustus',
                        '2000-09-01' => 'September',
                        '2000-10-01' => 'Oktober',
                        '2000-11-01' => 'November',
                        '2000-12-01' => 'Desember',
                    ])
                    ->placeholder('Semua Bulan')
                    ->query(function ($query, $value) {
                        if ($value) {
                            $query->whereDate('bulan_pelaporan', $value);
                        }
                    }),

            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                //   BulkActionGroup::make([
                //       DeleteBulkAction::make(),
                //   ]),
            ]);
    }
}
