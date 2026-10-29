<?php

namespace Tests\Fixtures;

use App\Filament\Pages\Event\TabelPersiapanEvent;
use Filament\Tables\Table;

/** Empty records isolate the real preparation column chooser from business queries. */
class PicEventPreparationReadabilityComponent extends TableActionsComponent
{
    public function table(Table $table): Table
    {
        return TabelPersiapanEvent::table($table)
            ->records(fn () => collect());
    }
}
