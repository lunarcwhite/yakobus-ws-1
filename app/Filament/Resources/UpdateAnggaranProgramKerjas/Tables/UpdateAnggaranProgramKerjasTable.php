<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas\Tables;

use App\Models\ProgramKerja;
use App\Models\UpdateAnggaranProgramKerja;
use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UpdateAnggaranProgramKerjasTable
{
    protected static array $updateAnggaranIdCache = [];

    public static function getUpdateAnggaranId(int|string|null $programKerjaId): ?int
    {
        if (blank($programKerjaId)) {
            return null;
        }

        if (array_key_exists($programKerjaId, static::$updateAnggaranIdCache)) {
            return static::$updateAnggaranIdCache[$programKerjaId];
        }

        return static::$updateAnggaranIdCache[$programKerjaId] = UpdateAnggaranProgramKerja::where('id_program_kerja', $programKerjaId)->value('id');
    }

    public static function resetUpdateAnggaranIdCache(): void
    {
        static::$updateAnggaranIdCache = [];
    }

    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                QueryUtils::applyAccessControl(ProgramKerja::query(), null)
                    ->withSum('anggaranProgramKerja', 'total')
                    ->withSum('updateAnggaranProgramKerja', 'total')
            )
            ->columns([
                TextColumn::make('status_kepemilikan')
                    ->label('Status Kepemilikan')
                    ->hidden(function () use ($user) {
                        if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                            return true;
                        }
                    })
                    ->badge()
                    ->getStateUsing(function (ProgramKerja $record) use ($user) {

                        if (! $user->organizationId()) {
                            return 'Terhubung';
                        }

                        return in_array($record->id_organization, $user->organizationIds())
                            ? 'Milik Unit'
                            : 'Program Undangan';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Milik Unit' => 'success',
                        'Program Undangan' => 'warning',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'Milik Unit' => 'heroicon-m-home',
                        'Program Undangan' => 'heroicon-m-user-group',
                        default => 'heroicon-m-eye',
                    }),
                TextColumn::make('nama_program_kerja')
                    ->label('Project')
                    ->searchable()

                    ->sortable(),
                TextColumn::make('anggaran_program_kerja_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Budget RKT')
                    ->money('IDR', true) // optional formatting
                    ->sortable(),
                TextColumn::make('update_anggaran_program_kerja_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Budget RKB')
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
                //
            ])
            ->recordUrl(function ($record) {
                $anggaranId = static::getUpdateAnggaranId($record->id);

                return $anggaranId ? route('filament.admin.resources.anggaran-program-kerjas.view', ['record' => $anggaranId]) : null;
            })

            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => ($id = static::getUpdateAnggaranId($record->id)) ? route('filament.admin.resources.update-anggaran-program-kerjas.view', ['record' => $id]) : null)
                    ->visible(fn ($record) => ! is_null(static::getUpdateAnggaranId($record->id))),

                EditAction::make('editUpdateAnggaran')
                    ->label('Ubah Budget')
                    ->icon('heroicon-m-chart-bar')
                    ->url(function ($record) {
                        $existingId = static::getUpdateAnggaranId($record->id);

                        if ($existingId) {
                            // Go to edit page if record exists
                            return route('filament.admin.resources.update-anggaran-program-kerjas.edit', [
                                'record' => $existingId,
                            ]);
                        }

                        // Otherwise, go to create page
                        return route('filament.admin.resources.update-anggaran-program-kerjas.create', [
                            'id_program_kerja' => $record->id,
                        ]);
                    })
    // OWNERSHIP CHECK: Only the Unit that owns the program can edit/create updates
                    ->visible(fn ($record) => in_array($record->id_organization, auth()->user()->organizationIds())),

            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ])->allowDuplicates(false);
    }
}
