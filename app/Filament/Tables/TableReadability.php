<?php

namespace App\Filament\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use InvalidArgumentException;

/** Opt-in presentation: each table explicitly chooses its text and supporting columns. */
final class TableReadability
{
    public static function apply(Table $table, array $textColumns = [], array $optionalColumns = []): void
    {
        $columns = $table->getColumns();

        foreach (array_unique([...$textColumns, ...$optionalColumns]) as $name) {
            if (! isset($columns[$name])) {
                throw new InvalidArgumentException("Unknown readability column: {$name}");
            }
        }

        foreach ($columns as $column) {
            $column->wrapHeader();
        }

        foreach ($textColumns as $name) {
            $column = $columns[$name];
            if (! $column instanceof TextColumn) {
                throw new InvalidArgumentException("Readability text column must be a TextColumn: {$name}");
            }

            $column->wrap()->extraAttributes(['class' => 'table-readable-text'], merge: true);
        }

        foreach ($optionalColumns as $name) {
            $columns[$name]->toggleable(isToggledHiddenByDefault: true);
        }
    }
}
