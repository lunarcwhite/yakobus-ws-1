<?php

namespace App\Traits;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

trait HasLoadDataAction
{
    protected function getLoadDataAction(
        string $sourceModel,
        string $labelField,
        string $programField = 'id_program_kerja',
        array $relations = [],
        array|string|null $relasi = null,
        bool $doesntHaveIdProgramKerja = false,
        array $nullifyFields = []
    ): Action {
        return Action::make('loadData')
            ->label('Tarik Data')
            ->icon('heroicon-m-arrow-down-tray')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Tarik Data Event Sebelumnya?')
            ->modalDescription('Data lama akan dihapus dan diganti dengan data dari event yang dipilih.')
            ->schema([
                Select::make('source_event')
                    ->label('Pilih Data Sumber')
                    ->options(fn($record) => \App\Utils\Event\EventPlanningHelper::getSourceEventOptions(
                        record: $record,
                        sourceModel: $sourceModel,
                        labelField: $labelField,
                        programField: $programField,
                        relasi: $relasi,
                        doesntHaveIdProgramKerja: $doesntHaveIdProgramKerja
                    ))
                    ->preload()
                    ->required()
            ])
            ->action(function (array $data, $livewire) use ($sourceModel, $relations, $nullifyFields) {

                $record = $livewire->getRecord();

                $event = $sourceModel::with(array_keys($relations))
                    ->find($data['source_event']);

                if (!$event) return;

                if ($event->id === $record->id) {
                    Notification::make()
                        ->title('Tidak bisa menarik dari data yang sama')
                        ->danger()
                        ->send();
                    return;
                }

                DB::transaction(function () use ($record, $event, $relations, $nullifyFields) {

                    foreach ($relations as $relation => $fields) {
                        if ($event->{$relation}->isEmpty()) {
                            continue; // atau skip / warning
                        }
                        // delete lama
                        $record->{$relation}()->delete();

                        // mapping data
                        $dataInsert = $event->{$relation}
                            ->map(function ($item) use ($fields, $nullifyFields) {
                                $mappedItem = collect($item->toArray())
                                    ->only($fields)
                                    ->toArray();

                                // MENGUBAH NILAI MENJADI NULL JIKA ADA DI $nullifyFields
                                foreach ($nullifyFields as $nullField) {
                                    if (array_key_exists($nullField, $mappedItem)) {
                                        $mappedItem[$nullField] = null;
                                    }
                                }

                                return $mappedItem;
                            })
                            ->values()
                            ->toArray();

                        // insert baru
                        $record->{$relation}()->createMany($dataInsert);
                    }
                });

                // refresh form
                $livewire->refreshFormData(array_keys($relations));

                Notification::make()
                    ->title('Data berhasil ditarik')
                    ->success()
                    ->send();
            });
    }
}
