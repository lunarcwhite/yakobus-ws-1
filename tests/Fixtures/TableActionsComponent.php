<?php

namespace Tests\Fixtures;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Livewire\Component;

/** In-memory records: no application database or business mutation is used. */
class TableActionsComponent extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public string $role = 'ED';

    public ?string $selectedRecord = null;

    public function table(Table $table): Table
    {
        return $table
            ->records(fn () => collect([
                'alpha' => ['name' => 'Project Alpha', 'status' => 'draft'],
                'beta' => ['name' => 'Project Beta', 'status' => 'approved'],
            ]))
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('status'),
            ])
            ->recordActions([
                Action::make('inspect')->label('Lihat')->button()
                    ->action(function (array $record): void {
                        $this->selectedRecord = $record['name'];
                    }),
                ActionGroup::make([
                    Action::make('approve')->label('Setujui')->button()
                        ->visible(fn (): bool => $this->role === 'ED')
                        ->disabled(fn (array $record): bool => $record['status'] === 'approved')
                        ->requiresConfirmation(),
                ])->label('Persetujuan'),
                Action::make('head')->visible(fn (): bool => $this->role === 'Head'),
            ], position: RecordActionsPosition::BeforeColumns);
    }

    public function render(): string
    {
        return '<div>{{ $this->table }}</div>';
    }
}
