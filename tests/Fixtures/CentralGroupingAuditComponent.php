<?php

namespace Tests\Fixtures;

use App\Filament\Tables\HeaderActionGroup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

/** Synthetic action targets only; never writes application records. */
class CentralGroupingAuditComponent extends TableActionsComponent
{
    public int $unit = 42;

    public bool $allowHeader = true;

    public array $capturedHeader = [];

    public array $capturedBulk = [];

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->headerActions([
                HeaderActionGroup::make('Audit Header', [
                    Action::make('probeHeader')
                        ->visible(fn(): bool => $this->allowHeader && $this->role === 'ED')
                        ->modalHeading(fn(array $arguments): string => 'Header '.$arguments['label'])
                        ->schema(fn(): array => [TextInput::make('memo')->required()])
                        ->fillForm(fn(array $arguments): array => ['memo' => $arguments['memo']])
                        ->action(function (array $arguments, array $data): void {
                            abort_unless($this->allowHeader && $this->role === 'ED', 403);
                            $this->capturedHeader = ['unit' => $this->unit, 'label' => $arguments['label'], 'memo' => $data['memo']];
                        }),
                    Action::make('probeExport')->label('Audit Export')
                        ->url(fn(): string => '/audit/export?unit='.$this->unit)
                        ->openUrlInNewTab(),
                ]),
            ])
            ->pushRecordActions([
                ActionGroup::make([
                    Action::make('probeRecord')->label('Audit Record')
                        ->modalHeading(fn(array $record): string => $record['name'])
                        ->requiresConfirmation()
                        ->action(function (array $record): void {
                            $this->selectedRecord = $record['name'];
                        }),
                    Action::make('probeLink')->label('Audit Link')
                        ->url(fn(array $record): string => '/audit/record/'.rawurlencode($record['name']))
                        ->openUrlInNewTab(),
                ])->label('Audit Nested')->visible(fn(): bool => $this->role === 'ED'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('probeBulk')->label('Audit Bulk')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $this->capturedBulk = $records->pluck('name')->values()->all();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
