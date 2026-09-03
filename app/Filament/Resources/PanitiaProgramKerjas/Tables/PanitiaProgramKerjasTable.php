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

use App\Utils\Database\QueryUtils;

class PanitiaProgramKerjasTable
{
    protected static array $panitiaIdCache = [];

    public static function getPanitiaId(int|string|null $programKerjaId): ?int
    {
        if (blank($programKerjaId)) {
            return null;
        }

        if (array_key_exists($programKerjaId, static::$panitiaIdCache)) {
            return static::$panitiaIdCache[$programKerjaId];
        }

        return static::$panitiaIdCache[$programKerjaId] = PanitiaProgramKerja::where('id_program_kerja', $programKerjaId)->value('id');
    }

    public static function resetPanitiaIdCache(): void
    {
        static::$panitiaIdCache = [];
    }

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
                $anggaranId = static::getPanitiaId($record->id);

                return $anggaranId ? route('filament.admin.resources.panitia-program-kerjas.view', ['record' => $anggaranId]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(fn($record) => ($id = static::getPanitiaId($record->id)) ? route('filament.admin.resources.panitia-program-kerjas.view', ['record' => $id]) : null)
                    ->visible(fn($record) => !is_null(static::getPanitiaId($record->id))),

                EditAction::make()
                    ->url(fn($record) => ($id = static::getPanitiaId($record->id)) ? route('filament.admin.resources.panitia-program-kerjas.edit', ['record' => $id]) : null)
                    ->visible(fn($record) => !is_null(static::getPanitiaId($record->id))),
            ])
            ->allowDuplicates(false);
    }
}
