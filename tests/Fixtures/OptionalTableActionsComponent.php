<?php

namespace Tests\Fixtures;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Table;

class OptionalTableActionsComponent extends TableActionsComponent
{
    public string $mode = 'hidden';

    public bool $paginate = false;

    public bool $defer = false;

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->deferLoading($this->defer)
            ->records(function (?string $search, int|string $page) {
                $records = collect([
                    'alpha' => ['name' => 'Project Alpha', 'status' => 'draft'],
                    'beta' => ['name' => 'Project Beta', 'status' => 'approved'],
                ])->filter(fn (array $record): bool => $search === null || $search === '' || str_contains($record['name'], $search));

                return $this->paginate
                    ? new \Illuminate\Pagination\LengthAwarePaginator($records->slice(((int) $page) - 1, 1), $records->count(), 1, (int) $page)
                    : $records;
            })
            ->headerActions([Action::make('create')->label('Tambah')])
            ->recordActions($this->mode === 'none' ? [] : [
                ActionGroup::make([
                    Action::make('optional')->label('Opsional')
                        ->visible(fn (array $record): bool => $this->role === 'ED'
                            && ($this->mode === 'disabled' || ($this->mode === 'mixed' && $record['status'] === 'approved')))
                        ->disabled(fn (): bool => $this->mode === 'disabled')
                        ->action(function (array $record): void {
                            $this->selectedRecord = $record['name'];
                        }),
                ]),
            ]);
    }
}
