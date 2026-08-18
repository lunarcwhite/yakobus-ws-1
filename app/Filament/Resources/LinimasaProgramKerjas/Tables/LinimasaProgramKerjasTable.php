<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\ProgramKerja;
use App\Models\LinimasaProgramKerja;

class LinimasaProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                ProgramKerja::query()
                    ->when(
                        $user && optional($user->defaultOrganization())->nama_organization != 'SUPER_ADMIN' && optional($user->defaultOrganization())->nama_organization != 'PLH',
                        fn($query) => $query->whereIn('id_organization', $user->organizationIds())
                    )
            )
            ->columns([
                TextColumn::make('nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                // TextColumn::make('LinimasaAktifitas.Linimasa')
                //     ->label('Linimasa')
                //     ->searchable()
                //     ->sortable(),
                // TextColumn::make('aktivitas_kunci')
                //     ->label('Kegiatan Utama')
                //     ->html()
                //     ->default(function ($record) {
                //         $items = $record->aktifitasKunci->pluck('aktivitas_kunci');

                //         if ($items->isEmpty()) {
                //             return '-';
                //         }

                //         return $items->values()->map(function ($item, $index) {
                //             $number = $index + 1;

                //             return "{$number}. {$item}";
                //         })->join('<br>');
                //     }),
                //     TextColumn::make('rencana_mulai')
                //         ->label('Rencana Mulai')
                //         ->date('Y-m-d')
                //         ->searchable()
                //         ->sortable(),
                //     TextColumn::make('rencana_selesai')
                //         ->label('Rencana Selesai')
                //         ->date('Y-m-d')
                //         ->searchable()
                //         ->sortable(),
                //     TextColumn::make('programKerja.firstAktor.darci.darci')
                //         ->label('PIC')
                //         ->searchable()
                //         ->sortable(),
                //     TextColumn::make('aktual_selesai')
                //         ->label('Aktual Selesai')
                //         ->date('Y-m-d')
                //         ->searchable()
                //         ->sortable(),
                //     IconColumn::make('status')
                //         ->boolean()
                //         ->label('Status')

                //         ->searchable()
                //         ->sortable(),
            ])
            // ->filters([
            //     SelectFilter::make('programKerja')
            //         ->relationship('programKerja', 'nama_program_kerja')
            //         ->label('Program Kerja')
            //         ->searchable()
            //         ->preload(),

            // ])
            ->recordUrl(function ($record) {
                $idLinimasa = LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($record) {
                    $q->where('id_program_kerja', $record->id);
                })->value('id');

                return $idLinimasa ? route('filament.admin.resources.linimasa-program-kerjas.view', ['record' => $idLinimasa]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.linimasa-program-kerjas.view', [
                            'record' => LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($record) {
                                $q->where('id_program_kerja', $record->id);
                            })->value('id'),
                        ]),
                    )
                    ->visible(fn($record) => !is_null(LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($record) {
                        $q->where('id_program_kerja', $record->id);
                    })->value('id'))),
                EditAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.linimasa-program-kerjas.edit', [
                            'record' => LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($record) {
                                $q->where('id_program_kerja', $record->id);
                            })->value('id'),
                        ]),
                    )
                    ->visible(fn($record) => !is_null(LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($record) {
                        $q->where('id_program_kerja', $record->id);
                    })->value('id'))),

            ])
            ->allowDuplicates(false);
    }
}
