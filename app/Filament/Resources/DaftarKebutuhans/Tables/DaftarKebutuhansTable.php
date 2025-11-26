<?php

namespace App\Filament\Resources\DaftarKebutuhans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\ProgramKerja;
use App\Models\DaftarKebutuhan;
class DaftarKebutuhansTable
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
            )
            ->columns([
                TextColumn::make('nama_program_kerja')
                    ->label('Program Kerja')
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
                $idMateri = DaftarKebutuhan::where('id_program_kerja', $record->id)->value('id');

                return $idMateri ? route('filament.admin.resources.daftar-kebutuhans.view', ['record' => $idMateri]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.daftar-kebutuhans.view', [
                            'record' => DaftarKebutuhan::where('id_program_kerja', $record->id)->value('id'),
                        ]),
                    )
                    ->visible(fn($record) => !is_null(DaftarKebutuhan::where('id_program_kerja', $record->id)->value('id'))),

                EditAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.daftar-kebutuhans.edit', [
                            'record' => DaftarKebutuhan::where('id_program_kerja', $record->id)->value('id'),
                        ]),
                    )
                    ->visible(fn($record) => !is_null(DaftarKebutuhan::where('id_program_kerja', $record->id)->value('id'))),
            ])
            ->allowDuplicates(false);
    }
}
