<?php

namespace App\Filament\Resources\DaftarMateris\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\ProgramKerja;
use App\Models\DaftarMateri;

use App\Utils\Database\QueryUtils;

class DaftarMaterisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(ProgramKerja::query())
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
                $idMateri = DaftarMateri::where('id_program_kerja', $record->id)->value('id');

                return $idMateri ? route('filament.admin.resources.daftar-materis.view', ['record' => $idMateri]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.daftar-materis.view', [
                            'record' => DaftarMateri::where('id_program_kerja', $record->id)->value('id'),
                        ]),
                    )
                    ->visible(fn($record) => !is_null(DaftarMateri::where('id_program_kerja', $record->id)->value('id'))),

                EditAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.daftar-materis.edit', [
                            'record' => DaftarMateri::where('id_program_kerja', $record->id)->value('id'),
                        ]),
                    )
                    ->visible(fn($record) => !is_null(DaftarMateri::where('id_program_kerja', $record->id)->value('id'))),
            ])
            ->allowDuplicates(false);
    }
}
