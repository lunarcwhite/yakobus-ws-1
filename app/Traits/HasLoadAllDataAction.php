<?php

namespace App\Traits;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

trait HasLoadAllDataAction
{
    protected function getRecurringPlanCopyAction(): Action
    {
        return Action::make('loadAllEventData')
            ->label('Salin Rencana dari Pelaksanaan Sebelumnya')
            ->icon('heroicon-m-document-duplicate')
            ->color('warning')
            ->hidden(fn () => ! (auth()->user()?->hasRole(['PIC', 'PIC_EVENT']) ?? false))
            ->requiresConfirmation()
            ->modalHeading('Salin Rencana dari Pelaksanaan Sebelumnya?')
            ->modalDescription('Pilih pelaksanaan sumber, lalu periksa rencana yang akan menggantikan data tujuan.')
            ->modalWidth('4xl')
            ->extraModalWindowAttributes(['class' => 'recurring-plan-copy-modal'])
            ->stickyModalFooter()
            ->modalSubmitActionLabel('Salin Rencana')
            ->modalCancelActionLabel('Batal')
            ->schema([
                Select::make('source_event')
                    ->label('Frekuensi sumber — perencanaan disetujui')
                    ->placeholder('Pilih pelaksanaan sumber')
                    ->options(fn ($livewire) => app(\App\Services\RecurringEventPlanCopy::class)->options($livewire->getRecord()))
                    ->default(fn ($livewire) => app(\App\Services\RecurringEventPlanCopy::class)->latestOptionId($livewire->getRecord()))
                    ->native(false)
                    ->searchable()
                    ->wrapOptionLabels()
                    ->live()
                    ->required(),
                \Filament\Forms\Components\Radio::make('timeline_date_mode')
                    ->label('Penyesuaian tanggal linimasa')
                    ->options([
                        \App\Services\RecurringEventPlanCopy::DATE_MODE_PERIOD => 'Sesuaikan ke periode event tujuan (otomatis per fase)',
                        \App\Services\RecurringEventPlanCopy::DATE_MODE_SHIFT => 'Geser sesuai selisih hari dari jadwal sumber',
                    ])
                    ->default(\App\Services\RecurringEventPlanCopy::DATE_MODE_PERIOD)
                    ->live()
                    ->required(),
                \Filament\Forms\Components\Placeholder::make('copy_summary')
                    ->hiddenLabel()
                    ->content(function (\Filament\Schemas\Components\Utilities\Get $get, $livewire) {
                        $sourceId = $get('source_event');
                        if (! $sourceId) {
                            return view('filament.components.recurring-plan-copy-summary', ['summary' => null]);
                        }

                        $dateMode = $get('timeline_date_mode') ?: \App\Services\RecurringEventPlanCopy::DATE_MODE_PERIOD;

                        return view('filament.components.recurring-plan-copy-summary', [
                            'summary' => app(\App\Services\RecurringEventPlanCopy::class)->summary($livewire->getRecord(), (int) $sourceId, $dateMode),
                        ]);
                    }),
                \Filament\Forms\Components\Checkbox::make('confirm_replace')
                    ->label('Saya memahami bagian rencana tujuan di atas akan diganti, termasuk jika sumber kosong.')
                    ->accepted(),
            ])
            ->action(function (array $data, $livewire) {
                if (($data['confirm_replace'] ?? false) !== true) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['confirm_replace' => 'Konfirmasi penggantian rencana diperlukan.']);
                }
                $dateMode = $data['timeline_date_mode'] ?? \App\Services\RecurringEventPlanCopy::DATE_MODE_PERIOD;
                app(\App\Services\RecurringEventPlanCopy::class)->execute($livewire->getRecord(), (int) ($data['source_event'] ?? 0), $dateMode);
                $livewire->getRecord()->refresh();
                $livewire->dispatch('dataUpdated');
                $livewire->dispatch('linimasaUpdated');
                Notification::make()->title('Rencana frekuensi terpilih berhasil disalin')->success()->send();
            });
    }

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
            ->hidden(fn() => ! (auth()->user()?->hasRole(['PIC', 'PIC_EVENT']) ?? false))
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Tarik Semua Data dari Event Sebelumnya?')
            ->modalDescription('Data lama pada semua tab akan dihapus dan diganti dengan data dari event yang dipilih.')
            ->schema([
                Select::make('source_event')
                    ->label('Pilih Data Sumber Event')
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

                if (get_class($event) === get_class($record) && $event->id === $record->id) {
                    Notification::make()->title('Tidak bisa menarik dari data yang sama')->danger()->send();
                    return;
                }

                DB::transaction(function () use ($record, $event, $relationsConfig, $foreignKeyMappings) {
                    $sourceDate = $event->tanggal_mulai_kegiatan ?? $event->tanggal_mulai ?? null;
                    $targetDate = $record->tanggal_mulai ?? null;
                    $diffDays = 0;
                    if ($sourceDate && $targetDate) {
                        try {
                            $diffDays = (int) \Illuminate\Support\Carbon::parse($sourceDate)->diffInDays(\Illuminate\Support\Carbon::parse($targetDate), false);
                        } catch (\Throwable $e) {
                            $diffDays = 0;
                        }
                    }

                    // Array untuk menyimpan history "ID Lama => ID Baru"
                    $idMapping = [];

                    foreach ($relationsConfig as $relation => $config) {
                        // Khusus penanganan linimasa
                        if ($relation === 'linimasaProgramKerja') {
                            $sourceLinimasa = $event->linimasaProgramKerja ?? collect();
                            if ($sourceLinimasa->isEmpty() && method_exists($event, 'tanggalFrekuensiPelaksanaanProject')) {
                                $freqWithLinimasa = $event->tanggalFrekuensiPelaksanaanProject()
                                    ->whereHas('linimasaProgramKerja')
                                    ->first();
                                if ($freqWithLinimasa) {
                                    $sourceLinimasa = $freqWithLinimasa->linimasaProgramKerja;
                                }
                            }

                            if ($sourceLinimasa->isEmpty()) {
                                continue;
                            }

                            $record->linimasaProgramKerja()->delete();

                            foreach ($sourceLinimasa as $item) {
                                $isPlanning = in_array(strtolower($item->input_phase ?? ''), ['planning', 'design'])
                                    || in_array($item->kegiatan, [
                                        'Membuat daftar panitia',
                                        'Membuat daftar materi event',
                                        'Membuat daftar kebutuhan',
                                        'Membuat daftar rundown',
                                        'Membuat daftar SDM non panitia',
                                        'Membuat sasaran peserta',
                                        'Membuat rancangan anggaran',
                                        'Membuat proposal event',
                                    ]);

                                // Date shifting untuk rencana_mulai & rencana_selesai
                                $rencanaMulai = null;
                                if ($item->rencana_mulai) {
                                    $rencanaMulai = \Illuminate\Support\Carbon::parse($item->rencana_mulai)->addDays($diffDays)->toDateString();
                                } elseif ($targetDate) {
                                    $rencanaMulai = \Illuminate\Support\Carbon::parse($targetDate)->subMonth()->toDateString();
                                }

                                $rencanaSelesai = null;
                                if ($item->rencana_selesai) {
                                    $rencanaSelesai = \Illuminate\Support\Carbon::parse($item->rencana_selesai)->addDays($diffDays)->toDateString();
                                } elseif ($targetDate) {
                                    $rencanaSelesai = \Illuminate\Support\Carbon::parse($targetDate)->subWeek()->toDateString();
                                }

                                // Status & Aktual Selesai:
                                // Planning otomatis selesai (status=1, aktual=hari ini), lainnya di-reset (status=0, aktual=null)
                                if ($isPlanning) {
                                    $status = 1;
                                    $aktualSelesai = now()->toDateString();
                                } else {
                                    $status = 0;
                                    $aktualSelesai = null;
                                }

                                // Sesuaikan slug ke ID frekuensi baru jika ada
                                $slug = $item->slug;
                                if ($slug && isset($record->id)) {
                                    $slug = preg_replace('/^\d+\//', "{$record->id}/", $slug);
                                }

                                $record->linimasaProgramKerja()->create([
                                    'id_aktivitas_kunci' => $item->id_aktivitas_kunci,
                                    'id_employee' => $item->id_employee ?? $record->id_employee ?? auth()->user()?->employee?->id,
                                    'rencana_mulai' => $rencanaMulai,
                                    'rencana_selesai' => $rencanaSelesai,
                                    'kegiatan' => $item->kegiatan,
                                    'output' => $item->output,
                                    'aktual_selesai' => $aktualSelesai,
                                    'status' => $status,
                                    'input_phase' => $item->input_phase,
                                    'slug' => $slug,
                                ]);
                            }

                            continue;
                        }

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

                                // Date shifting untuk kolom tanggal di parent jika ada
                                if ($diffDays !== 0) {
                                    if (isset($parentData['tanggal'])) {
                                        try {
                                            $parentData['tanggal'] = \Illuminate\Support\Carbon::parse($parentData['tanggal'])->addDays($diffDays)->toDateString();
                                        } catch (\Throwable $e) {}
                                    }
                                    if (isset($parentData['tanggal_mulai_dibutuhkan'])) {
                                        try {
                                            $parentData['tanggal_mulai_dibutuhkan'] = \Illuminate\Support\Carbon::parse($parentData['tanggal_mulai_dibutuhkan'])->addDays($diffDays)->toDateString();
                                        } catch (\Throwable $e) {}
                                    }
                                }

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

                $livewire->dispatch('dataUpdated');
                $livewire->dispatch('linimasaUpdated');

                Notification::make()->title('Semua Data Event Berhasil Ditarik!')->success()->send();

                $livewire->redirect(request()->header('Referer') ?? url()->current());
            })
            ->after(function () {
                $this->dispatch('dataUpdated');
                $this->dispatch('linimasaUpdated');
            });
    }
}
