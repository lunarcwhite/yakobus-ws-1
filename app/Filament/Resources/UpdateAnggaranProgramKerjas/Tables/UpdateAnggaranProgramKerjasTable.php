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
                $anggaranId = UpdateAnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id');

                return $anggaranId ? route('filament.admin.resources.anggaran-program-kerjas.view', ['record' => $anggaranId]) : null;
            })

            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.update-anggaran-program-kerjas.view', [
                        'record' => UpdateAnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                    ]))
                    ->visible(fn ($record) => ! is_null(
                        UpdateAnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id')
                    )),

                EditAction::make('editUpdateAnggaran')
                    ->label('Ubah Budget')
                    ->icon('heroicon-m-chart-bar')
                    ->url(function ($record) {
                        $existingId = UpdateAnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id');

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
