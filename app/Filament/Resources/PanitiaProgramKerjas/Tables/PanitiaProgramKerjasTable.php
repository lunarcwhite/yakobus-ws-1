<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\ProgramKerja;
use App\Models\PanitiaProgramKerja;

class PanitiaProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();
        
        return $table
            ->query(
                ProgramKerja::query()
                    ->when(
                        $user && optional($user->defaultOrganization())->nama_organization != 'SUPER_ADMIN' && optional($user->defaultOrganization())->nama_organization != 'PLH',
                        fn ($query) => $query->whereIn('id_organization', $user->organizationIds())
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
            ])
            ->filters([
                //
            ])
            ->recordUrl(function ($record) {
                $anggaranId = PanitiaProgramKerja::where('id_program_kerja', $record->id)->value('id');

                return $anggaranId ? route('filament.admin.resources.panitia-program-kerjas.view', ['record' => $anggaranId]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.panitia-program-kerjas.view', [
                            'record' => PanitiaProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                        ]),
                    )
                    ->visible(fn($record) => !is_null(PanitiaProgramKerja::where('id_program_kerja', $record->id)->value('id'))),

                EditAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.panitia-program-kerjas.edit', [
                            'record' => PanitiaProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                        ]),
                    )
                    ->visible(fn($record) => !is_null(PanitiaProgramKerja::where('id_program_kerja', $record->id)->value('id'))),
            ])
            ->allowDuplicates(false);
    }
}
