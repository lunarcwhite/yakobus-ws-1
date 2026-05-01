<?php

namespace App\Traits;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

trait HasLoadNestedDataAction
{
    protected function getLoadNestedDataAction(
        string $sourceModel,
        string $labelField,
        string $programField = 'id_program_kerja',
        array $relations = [],
        array|string|null $relasi = null,
        bool $doesntHaveIdProgramKerja = false,
        array $nullifyFields = [] // Parameter nullifyFields
    ): Action {
        return Action::make('loadNestedData')
            ->label('Tarik Data')
            ->icon('heroicon-m-arrow-down-tray')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Tarik Data Event Sebelumnya?')
            ->modalDescription('Data lama akan dihapus dan diganti dengan data dari event yang dipilih.')
            ->schema([
                Select::make('source_event')
                    ->label('Pilih Data Sumber')
                    ->options(function ($record) use ($sourceModel, $labelField, $programField, $relasi, $doesntHaveIdProgramKerja) {
                        $query = $sourceModel::query();

                        if ($doesntHaveIdProgramKerja) {
                            $query->where($programField, $record->tanggalPelaksanaanKegiatan->id_program_kerja);
                        } else {
                            $query->where($programField, $record->{$programField})
                                ->where('id', '!=', $record->id);
                        }

                        if ($relasi) {
                            foreach ((array) $relasi as $r) {
                                $query->whereHas($r);
                            }
                        }

                        return $query->pluck($labelField, 'id');
                    })
                    ->required()
            ])
            ->action(function (array $data, $livewire) use ($sourceModel, $relations, $nullifyFields) {

                $record = $livewire->getRecord();

                // eager load nested relation juga
                $withRelations = [];

                foreach ($relations as $relation => $config) {
                    $withRelations[] = $relation;

                    if (!empty($config['children'])) {
                        foreach ($config['children'] as $childRelation => $childFields) {
                            $withRelations[] = $relation . '.' . $childRelation;
                        }
                    }
                }

                $event = $sourceModel::with($withRelations)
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

                    foreach ($relations as $relation => $config) {

                        $fields = $config['fields'] ?? [];
                        $children = $config['children'] ?? [];

                        if ($event->{$relation}->isEmpty()) {
                            continue;
                        }

                        // delete lama
                        $record->{$relation}()->delete();

                        foreach ($event->{$relation} as $item) {

                            // 1. PARENT MAPPING
                            $parentData = collect($item->toArray())
                                ->only($fields)
                                ->toArray();

                            // MENGUBAH NILAI PARENT MENJADI NULL JIKA ADA DI $nullifyFields
                            foreach ($nullifyFields as $nullField) {
                                if (array_key_exists($nullField, $parentData)) {
                                    $parentData[$nullField] = null;
                                }
                            }

                            $parent = $record->{$relation}()->create($parentData);

                            // 2. HANDLE CHILDREN
                            foreach ($children as $childRelation => $childFields) {

                                if (!$item->{$childRelation} || $item->{$childRelation}->isEmpty()) {
                                    continue;
                                }

                                $childData = $item->{$childRelation}
                                    ->map(function ($child) use ($childFields, $nullifyFields) {
                                        $mappedChild = collect($child->toArray())
                                            ->only($childFields)
                                            ->toArray();

                                        // MENGUBAH NILAI CHILD MENJADI NULL JIKA ADA DI $nullifyFields
                                        foreach ($nullifyFields as $nullField) {
                                            if (array_key_exists($nullField, $mappedChild)) {
                                                $mappedChild[$nullField] = null;
                                            }
                                        }

                                        return $mappedChild;
                                    })
                                    ->values()
                                    ->toArray();

                                $parent->{$childRelation}()->createMany($childData);
                            }
                        }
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
