<?php

namespace Tests\Fixtures;

use App\Filament\Tables\TableReadability;
use Filament\Tables\Table;

class ReadableTableComponent extends HeaderActionsComponent
{
    public function table(Table $table): Table
    {
        return parent::table($table)->tap(fn (Table $table) => TableReadability::apply(
            $table,
            textColumns: ['name'],
            optionalColumns: ['status'],
        ));
    }
}
