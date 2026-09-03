<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\ProgramKerja;
use App\Models\LinimasaProgramKerja;

use App\Utils\Database\QueryUtils;

class LinimasaProgramKerjasTable
{
    protected static array $linimasaIdCache = [];

    public static function getLinimasaId(int|string|null $programKerjaId): ?int
    {
        if (blank($programKerjaId)) {
            return null;
        }

        if (array_key_exists($programKerjaId, static::$linimasaIdCache)) {
            return static::$linimasaIdCache[$programKerjaId];
        }

        return static::$linimasaIdCache[$programKerjaId] = LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($programKerjaId) {
            $q->where('id_program_kerja', $programKerjaId);
        })->value('id');
    }

    public static function resetLinimasaIdCache(): void
    {
        static::$linimasaIdCache = [];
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
            ->recordUrl(function ($record) {
                $idLinimasa = static::getLinimasaId($record->id);

                return $idLinimasa ? route('filament.admin.resources.linimasa-program-kerjas.view', ['record' => $idLinimasa]) : null;
            })
            ->recordActions([
                ViewAction::make()
                    ->url(fn($record) => ($id = static::getLinimasaId($record->id)) ? route('filament.admin.resources.linimasa-program-kerjas.view', ['record' => $id]) : null)
                    ->visible(fn($record) => !is_null(static::getLinimasaId($record->id))),
                EditAction::make()
                    ->url(fn($record) => ($id = static::getLinimasaId($record->id)) ? route('filament.admin.resources.linimasa-program-kerjas.edit', ['record' => $id]) : null)
                    ->visible(fn($record) => !is_null(static::getLinimasaId($record->id))),
            ])
            ->allowDuplicates(false);
    }
}
