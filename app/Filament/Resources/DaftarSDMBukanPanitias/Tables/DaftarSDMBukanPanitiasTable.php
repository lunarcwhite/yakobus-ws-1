<?php

namespace App\Filament\Resources\DaftarSDMBukanPanitias\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\ProgramKerja;
use App\Models\DaftarSDMBukanPanitia;

use App\Utils\Database\QueryUtils;

class DaftarSDMBukanPanitiasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(ProgramKerja::query())->with('daftarSDMBukanPanitia')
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
                $idSdm = $record->daftarSDMBukanPanitia->first()?->id;

                return $idSdm ? route('filament.admin.resources.daftar-s-d-m-bukan-panitias.view', ['record' => $idSdm]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(
                        fn($record) => $record->daftarSDMBukanPanitia->first()?->id
                            ? route('filament.admin.resources.daftar-s-d-m-bukan-panitias.view', [
                                'record' => $record->daftarSDMBukanPanitia->first()->id,
                            ])
                            : null,
                    )
                    ->visible(fn($record) => !is_null($record->daftarSDMBukanPanitia->first()?->id)),

                EditAction::make()
                    ->url(
                        fn($record) => $record->daftarSDMBukanPanitia->first()?->id
                            ? route('filament.admin.resources.daftar-s-d-m-bukan-panitias.edit', [
                                'record' => $record->daftarSDMBukanPanitia->first()->id,
                            ])
                            : null,
                    )
                    ->visible(fn($record) => !is_null($record->daftarSDMBukanPanitia->first()?->id)),
            ])
            ->allowDuplicates(false);
    }
}
