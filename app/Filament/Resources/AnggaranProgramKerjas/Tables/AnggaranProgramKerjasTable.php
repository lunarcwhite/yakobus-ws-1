<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Tables;

use App\Models\AnggaranProgramKerja;
use App\Models\ProgramKerja;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnggaranProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                ProgramKerja::query()
                    ->when(
                        $user && optional($user->organization)->nama_organization !== 'SUPER_ADMIN',
                        fn ($query) => $query->where('id_organization', $user->id_organization)
                    )
                    ->withSum('anggaranProgramKerja', 'total')
            )

            ->columns([
                            TextColumn::make('nama_program_kerja')
                                ->label('Program Kerja')
                                ->searchable()

                                ->sortable(),
                            TextColumn::make('anggaran_program_kerja_sum_total')
                                ->default(0)
                                ->label('Jumlah Total Anggaran')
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
                $anggaranId = AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id');

                return $anggaranId ? route('filament.admin.resources.anggaran-program-kerjas.view', ['record' => $anggaranId]) : null;
            })

            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.anggaran-program-kerjas.view', [
                        'record' => AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                    ]))
                    ->visible(fn ($record) => ! is_null(
                        AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id')
                    )),

                EditAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.anggaran-program-kerjas.edit', [
                        'record' => AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                    ]))
                    ->visible(fn ($record) => ! is_null(
                        AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id')
                    )),

            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ])->allowDuplicates(false);
    }
}
