<?php

namespace App\Filament\Resources\RealisasiAnggarans\Tables;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\RealisasiAnggaran;
use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Filters\BulanSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RealisasiAnggaransTable
{
    protected static array $realisasiIdCache = [];

    public static function getRealisasiId(int|string|null $tglFrekuensiId): ?int
    {
        if (blank($tglFrekuensiId)) {
            return null;
        }

        if (array_key_exists($tglFrekuensiId, static::$realisasiIdCache)) {
            return static::$realisasiIdCache[$tglFrekuensiId];
        }

        return static::$realisasiIdCache[$tglFrekuensiId] = RealisasiAnggaran::where('id_tgl_frekuensi', $tglFrekuensiId)->value('id');
    }

    public static function resetRealisasiIdCache(): void
    {
        static::$realisasiIdCache = [];
    }

    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                QueryUtils::applyAccessControl(
                    TanggalFrekuensiPelaksanaanProject::query()->with(['programKerja']),
                    'programKerja'
                )
                    ->withSum('realisasiAnggaran', 'total')
            )
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bulan_pelaporan')
                    ->label('Bulan Pelaporan')
                    ->sortable(),
                TextColumn::make('realisasi_anggaran_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Realisasi Budget')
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
                BulanSelectFilter::make('bulan_pelaporan')
                    ->matchByName()
                    ->placeholder('Semua Bulan'),
            ])
            ->recordUrl(function ($record) {
                $realisasiAnggaranId = static::getRealisasiId($record->id);

                return $realisasiAnggaranId ? route('filament.admin.resources.realisasi-anggarans.view', ['record' => $realisasiAnggaranId]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => ($id = static::getRealisasiId($record->id)) ? route('filament.admin.resources.realisasi-anggarans.view', ['record' => $id]) : null)
                    ->visible(fn ($record) => ! is_null(static::getRealisasiId($record->id))),
                EditAction::make()
                    ->url(fn ($record) => ($id = static::getRealisasiId($record->id)) ? route('filament.admin.resources.realisasi-anggarans.edit', ['record' => $id]) : null)
                    ->visible(fn ($record) => ! is_null(static::getRealisasiId($record->id))),
            ])
            ->toolbarActions([
                //   BulkActionGroup::make([
                //       DeleteBulkAction::make(),
                //   ]),
            ]);
    }
}
