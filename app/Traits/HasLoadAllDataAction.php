<?php

namespace App\Traits;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

trait HasLoadAllDataAction
{
    protected function getLoadAllDataAction(
        string $sourceModel,
        string $labelField,
        string $programField = 'id_program_kerja',
        array $relationsConfig = [],
        array|string|null $relasi = null,
        bool $doesntHaveIdProgramKerja = false,
        array $foreignKeyMappings = [] // <-- PARAMETER BARU UNTUK MAPPING FK
    ): Action {
        return Action::make('loadAllEventData')
            ->label('Tarik Semua Data Event')
            ->icon('heroicon-m-document-duplicate')
            ->hidden(!auth()->user()->hasRole(['PIC', 'PIC_EVENT']))
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Tarik Semua Data dari Event Sebelumnya?')
            ->modalDescription('Data lama pada semua tab akan dihapus dan diganti dengan data dari event yang dipilih.')
            ->schema([
                Select::make('source_event')
                    ->label('Pilih Data Sumber Event')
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
                    ->preload()
                    ->required()
            ])
            ->action(function (array $data, $livewire) use ($sourceModel, $relationsConfig, $foreignKeyMappings) {
                $record = $livewire->getRecord();

                $withRelations = [];
                foreach ($relationsConfig as $relation => $config) {
                    $withRelations[] = $relation;
                    if (isset($config['children']) && !empty($config['children'])) {
                        foreach ($config['children'] as $childRelation => $childFields) {
                            $withRelations[] = $relation . '.' . $childRelation;
                        }
                    }
                }

                $event = $sourceModel::with($withRelations)->find($data['source_event']);

                if (!$event) return;

                if ($event->id === $record->id) {
                    Notification::make()->title('Tidak bisa menarik dari data yang sama')->danger()->send();
                    return;
                }

                DB::transaction(function () use ($record, $event, $relationsConfig, $foreignKeyMappings) {

                    // Array untuk menyimpan history "ID Lama => ID Baru"
                    $idMapping = [];

                    foreach ($relationsConfig as $relation => $config) {

                        if ($event->{$relation}->isEmpty()) {
                            continue;
                        }

                        $record->{$relation}()->delete();

                        $isNested = isset($config['fields']) || isset($config['children']);

                        if (!$isNested) {
                            // --- LOGIKA FLAT ---
                            $fields = $config;
                            foreach ($event->{$relation} as $item) {
                                $dataInsert = collect($item->toArray())->only($fields)->toArray();

                                // Mapping Foreign Key jika ada
                                foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                                    if (array_key_exists($fkCol, $dataInsert) && $dataInsert[$fkCol] !== null) {
                                        $oldId = $dataInsert[$fkCol];
                                        $dataInsert[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                                    }
                                }

                                $newChild = $record->{$relation}()->create($dataInsert);
                                // Simpan mapping ID lama ke baru
                                $idMapping[$relation][$item->id] = $newChild->id;
                            }
                        } else {
                            // --- LOGIKA NESTED ---
                            $fields = $config['fields'] ?? [];
                            $children = $config['children'] ?? [];

                            foreach ($event->{$relation} as $item) {
                                $parentData = collect($item->toArray())->only($fields)->toArray();

                                // Mapping Foreign Key Parent
                                foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                                    if (array_key_exists($fkCol, $parentData) && $parentData[$fkCol] !== null) {
                                        $oldId = $parentData[$fkCol];
                                        $parentData[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                                    }
                                }

                                $parent = $record->{$relation}()->create($parentData);
                                $idMapping[$relation][$item->id] = $parent->id;

                                // Proses Child
                                foreach ($children as $childRelation => $childFields) {
                                    if (!$item->{$childRelation} || $item->{$childRelation}->isEmpty()) {
                                        continue;
                                    }

                                    foreach ($item->{$childRelation} as $childItem) {
                                        $childData = collect($childItem->toArray())->only($childFields)->toArray();

                                        // Mapping Foreign Key Child
                                        foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                                            if (array_key_exists($fkCol, $childData) && $childData[$fkCol] !== null) {
                                                $oldId = $childData[$fkCol];
                                                $childData[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                                            }
                                        }

                                        $newNestedChild = $parent->{$childRelation}()->create($childData);
                                        // Opsional: track ID untuk nested child jika ada cucunya nanti
                                        $idMapping[$childRelation][$childItem->id] = $newNestedChild->id;
                                    }
                                }
                            }
                        }
                    }
                });

                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(array_keys($relationsConfig));
                }

                Notification::make()->title('Semua Data Event Berhasil Ditarik!')->success()->send();

                $livewire->redirect(request()->header('Referer') ?? url()->current());
            })
            ->after(function () {
                $this->dispatch('dataUpdated');
            });
    }
}
