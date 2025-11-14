<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas\Tables;

use App\Models\ProgramKerja;
use App\Models\UpdateAnggaranProgramKerja;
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
                ProgramKerja::query()
                    ->when(
                        $user && optional($user->organization)->nama_organization != 'SUPER_ADMIN' && optional($user->organization)->nama_organization != 'PLH',
                        fn ($query) => $query->where('id_organization', $user->id_organization)
                    )
                    ->withSum('anggaranProgramKerja', 'total')
                    ->withSum('updateAnggaranProgramKerja', 'total')
            )
            ->columns([
                TextColumn::make('nama_program_kerja')
                    ->label('Program Kerja')
                    ->searchable()

                    ->sortable(),
                TextColumn::make('anggaran_program_kerja_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Anggaran RKT')
                    ->money('IDR', true) // optional formatting
                    ->sortable(),
                TextColumn::make('update_anggaran_program_kerja_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Anggaran RKB')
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

                EditAction::make()
                    ->label('Edit') // optional, just to clarify the behavior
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
                            'id_program_kerja' => $record->id, // optional, pass context if needed
                        ]);
                    }),

            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ])->allowDuplicates(false);
    }
}
