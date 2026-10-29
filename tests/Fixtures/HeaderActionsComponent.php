<?php

namespace Tests\Fixtures;

use App\Filament\Tables\HeaderActionGroup;
use Filament\Actions\Action;
use Filament\Tables\Table;

class HeaderActionsComponent extends TableActionsComponent
{
    public bool $allowMaintenance = true;

    public int $syncCount = 0;

    public function table(Table $table): Table
    {
        return parent::table($table)->headerActions([
            Action::make('create')->label('Tambah'),
            HeaderActionGroup::make('Pemeliharaan', [
                Action::make('sync')->label('Sinkronisasi')->color('warning')
                    ->visible(fn (): bool => $this->allowMaintenance)
                    ->disabled(fn (): bool => $this->syncCount > 0)
                    ->requiresConfirmation()
                    ->action(function (): void {
                        $this->syncCount++;
                    }),
            ]),
            Action::make('export')->label('Export PDF')->url('/header-export?unit=42')->openUrlInNewTab(),
        ]);
    }
}
