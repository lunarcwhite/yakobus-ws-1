<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Jobs\OccuranceDatesProjectJob;
use App\Models\AktivitasKunci;
use App\Models\Peran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Services\CreateUserForEmployee;
use App\Services\SyncToCalendar;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\On;

class EditProgramKerja extends EditRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Ubah Desain Project';

    public bool $ignoreConflicts = false;

    protected array $oldKegiatanData = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $faseProgramKerjas = $this->record->faseProgramKerja()->with('aktivitasKunci')->get();

        foreach ($faseProgramKerjas as $faseProgram) {
            $key = 'aktivitas_fase_' . $faseProgram->id_fase_aktifitas;

            foreach ($faseProgram->aktivitasKunci as $aktivitas) {
                $data[$key][] = [
                    'id' => $aktivitas->id,
                    'aktivitas_kunci' => $aktivitas->aktivitas_kunci,
                    'output_kunci' => $aktivitas->output_kunci,
                    'id_fase_aktifitas' => $faseProgram->id_fase_aktifitas,
                ];
            }
        }

        return $data;
    }

    protected function afterFill(): void
    {
        $this->data['proker_pembinaan'] = $this->record->prokerPengembanganPembinaanHR()->exists();
        $this->data['proker_investasi'] = $this->record->programKerjaInvestasi()->exists();
    }

    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            $this->openConflictConfirmationAction()
                ->hidden(), // supaya tidak muncul sebagai tombol
        ];
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->modalCancelActionLabel('Ubah Data')
            ->color('warning')
            ->schema(function () {
                $state = $this->form->getRawState();
                $rawConflicts = app(DraftProgramKerjaScheduleConflict::class)
                    ->executeRaw(state: $state, excludeEventId: null, bufferMinutes: 0);
                $grouped = $rawConflicts['grouped'] ?? [];
                
                $totalPages = count($grouped);
                $hasConflict = !empty($grouped);
                
                $conflictOptions = [];
                $index = 1;
                foreach ($grouped as $g) {
                    $title = $g['title'] ?? 'Event';
                    $titleClean = str_contains($title, ' — ') ? explode(' — ', $title, 2)[1] : $title;
                    $conflictOptions[$index] = "Event {$index} dari {$totalPages} ({$titleClean})";
                    $index++;
                }
 
                return [
                    \Filament\Infolists\Components\TextEntry::make('conflict_alert')
                        ->hiddenLabel()
                        ->visible($hasConflict)
                        ->state(function (\Filament\Schemas\Components\Utilities\Get $get) use ($state, $totalPages) {
                            $currentPage = (int) ($get('conflict_page') ?? 1);
                            $conflictResult = app(DraftProgramKerjaScheduleConflict::class)
                                ->executePaginated(
                                    state: $state,
                                    page: $currentPage,
                                    perPage: 1,
                                    excludeEventId: null,
                                    bufferMinutes: 0,
                                    maxItems: 20
                                );
                            
                            $htmlContent = $conflictResult['html'] ?? '';
                            return new HtmlString('
                            <div style="display: block;">
                                <style>
                                    @keyframes conflict-pulse {
                                        0%, 100% { opacity: 1; }
                                        50% { opacity: .4; }
                                    }
                                </style>
                                <div wire:loading.remove style="display: block;">
                                    ' . $htmlContent . '
                                </div>
                                <div wire:loading style="display: none; animation: conflict-pulse 1.5s infinite; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; background: #f9fafb;">
                                    <div style="height: 20px; background: #e5e7eb; border-radius: 4px; width: 60%; margin-bottom: 10px;"></div>
                                    <div style="height: 14px; background: #e5e7eb; border-radius: 4px; width: 40%; margin-bottom: 20px;"></div>
                                    <div style="height: 40px; background: #e5e7eb; border-radius: 6px; width: 100%;"></div>
                                </div>
                            </div>
                            ');
                        }),
                    \Filament\Forms\Components\Select::make('conflict_page')
                        ->label('Pilih Event Beririsan')
                        ->options($conflictOptions)
                        ->default(1)
                        ->selectablePlaceholder(false)
                        ->live()
                        ->visible($hasConflict && $totalPages > 1),
                ];
            })
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->save();
            });
    }
 
    protected function beforeSave(): void
    {
        $this->oldKegiatanData = $this->record->tanggalPelaksanaanKegiatan()
            ->with('biWeeklyDates')
            ->get()
            ->keyBy('id')
            ->toArray();
 
        // Log::debug(['BeforeSave oldKegiatanData', $this->oldKegiatanData]);
 
        if ($this->ignoreConflicts) {
            return;
        }
 
        $state = $this->form->getRawState();
        // ✅ gunakan raw state (penting untuk nested repeater/relationship)
 
        $events = $state['tanggal_pelaksanaan_kegiatan'] ?? [];
        if (! empty($events) && is_array($events)) {
            // Validasi input tanggal minimal (biar UX tetap seperti versi lama)
            foreach ($events as $item) {
                if (empty($item['tanggal_mulai_kegiatan']) || empty($item['tanggal_selesai_kegiatan'])) {
                    Notification::make()
                        ->warning()
                        ->title('Tanggal mulai / selesai kegiatan belum diisi.')
                        ->send();
 
                    return;
                }
            }
        }
 
        // ✅ cek konflik draft (service baru kamu)
        $message = app(DraftProgramKerjaScheduleConflict::class)
            /**
             * excludeEventId: null
             * Karena service sudah kita buat support exclude per item (draftKey numeric / item['id']).
             */
            ->execute(state: $state, excludeEventId: null, bufferMinutes: 0);
 
        if ($message) {
            $this->mountAction('openConflictConfirmation');
            throw new Halt;
        }
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // dd($data);
        $record->update($data);

        $repeaterAktor = $data['aktor'] ?? $this->data['aktor'] ?? [];
        if (! empty($repeaterAktor) && is_array($repeaterAktor)) {
            foreach ($repeaterAktor as $item) {
                $pic = Peran::where('id', $item['id_peran'])->value('peran');

                if ($pic == 'PIC Project' && $item['id_employee'] ?? null) {
                    app(CreateUserForEmployee::class)->execute($item['id_employee']);
                }
                // if (($item['is_locked2'] ?? false) && ($item['id_employee'] ?? null)) {
                //     app(CreateUserForEmployee::class)->execute($item['id_employee']);
                // }
            }
        }

        return $record;
    }

    protected function afterSave(): void
    {
        $record = $this->record;
        $data = $this->data;

        DB::transaction(function () use ($record) {
            $faseState = $this->form->getRawState();
            $processedAktivitasIds = [];

            foreach ($faseState as $key => $items) {
                if (str_starts_with($key, 'aktivitas_fase_') && is_array($items)) {
                    $faseId = str_replace('aktivitas_fase_', '', $key);
                    $faseProgram = $record->faseProgramKerja()
                        ->firstOrCreate(['id_fase_aktifitas' => $faseId]);

                    foreach ($items as $item) {
                        if (! empty($item['id'])) {
                            $activity = $faseProgram->aktivitasKunci()->updateOrCreate(
                                ['id' => $item['id']],
                                [
                                    'aktivitas_kunci' => $item['aktivitas_kunci'],
                                    'output_kunci' => $item['output_kunci'],
                                    'id_fase_aktifitas' => $faseId,
                                ]
                            );
                        } else {
                            $activity = $faseProgram->aktivitasKunci()->create([
                                'aktivitas_kunci' => $item['aktivitas_kunci'],
                                'output_kunci' => $item['output_kunci'],
                                'id_fase_aktifitas' => $faseId,
                            ]);
                        }

                        $processedAktivitasIds[] = $activity->id;
                    }
                }
            }

            AktivitasKunci::whereHas('faseProgramKerja', fn($q) => $q->where('id_program_kerja', $record->id))
                ->whereNotIn('id', $processedAktivitasIds)
                ->delete();

            $record->faseProgramKerja->each(function ($fase) {
                if ($fase->aktivitasKunci()->count() === 0) {
                    $fase->delete();
                }
            });

            // Log::debug(['AfterSave oldKegiatanData', $this->oldKegiatanData]);

            $this->processKegiatanOccurrences($record, $this->oldKegiatanData);
        });

        app(SyncToCalendar::class)->execute($record);

        if ($data['proker_pembinaan'] ?? false) {
            $record->prokerPengembanganPembinaanHR()->updateOrCreate([], ['id_program_kerja' => $record->id]);
        } else {
            $record->prokerPengembanganPembinaanHR()?->delete();
        }

        if ($data['proker_investasi'] ?? false) {
            $record->programKerjaInvestasi()->updateOrCreate([], ['id_program_kerja' => $record->id]);
        } else {
            $record->programKerjaInvestasi()?->delete();
        }
    }

    private function processKegiatanOccurrences($record, array $oldKegiatanData): void
    {
        $currentKegiatans = $record->tanggalPelaksanaanKegiatan()->with('biWeeklyDates')->get();
        $currentKegiatanIds = $currentKegiatans->pluck('id')->toArray();

        // A. Delete occurrences for any Kegiatan that was deleted from the repeater
        TanggalFrekuensiPelaksanaanProject::whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($record) {
            $q->where('id_program_kerja', $record->id);
        })->whereNotIn('id_tanggal_pelaksanaan_kegiatan', $currentKegiatanIds)->delete();
        // B. Check current items for changes
        foreach ($currentKegiatans as $kegiatan) {

            $isNew = ! array_key_exists($kegiatan->id, $oldKegiatanData);

            if ($isNew) {
                OccuranceDatesProjectJob::dispatch($kegiatan);

                continue;
            }

            $old = $oldKegiatanData[$kegiatan->id];

            // Normalize Enums for comparison
            $oldFrekuensiValue = is_array($old['frekuensi']) ? ($old['frekuensi']['value'] ?? null) : $old['frekuensi'];
            $newFrekuensiValue = $kegiatan->frekuensi instanceof StatusFrekuensi ? $kegiatan->frekuensi->value : $kegiatan->frekuensi;

            // SAFELY Normalize Dates for comparison to avoid strict object/string mismatch failures
            $oldStart = isset($old['tanggal_mulai_kegiatan']) ? \Carbon\Carbon::parse($old['tanggal_mulai_kegiatan'])->format('Y-m-d') : null;
            $newStart = $kegiatan->tanggal_mulai_kegiatan ? \Carbon\Carbon::parse($kegiatan->tanggal_mulai_kegiatan)->format('Y-m-d') : null;

            $oldEnd = isset($old['tanggal_selesai_kegiatan']) ? \Carbon\Carbon::parse($old['tanggal_selesai_kegiatan'])->format('Y-m-d') : null;
            $newEnd = $kegiatan->tanggal_selesai_kegiatan ? \Carbon\Carbon::parse($kegiatan->tanggal_selesai_kegiatan)->format('Y-m-d') : null;

            // Check if core calendar rules changed using the normalized strings
            $datesChanged = (
                $newStart != $oldStart ||
                $newEnd != $oldEnd ||
                $newFrekuensiValue != $oldFrekuensiValue ||
                (bool) $kegiatan->pelaksanaan_termasuk_hari_weekend != (bool) $old['pelaksanaan_termasuk_hari_weekend']
            );

            // Check Bi-Weekly settings specifically
            $oldBiweekly = $old['bi_weekly_dates'] ?? null;
            $newBiweekly = $kegiatan->biWeeklyDates;

            if ($newFrekuensiValue == StatusFrekuensi::BiWeekly->value) {
                if (
                    (! $oldBiweekly && $newBiweekly) ||
                    ($oldBiweekly && ! $newBiweekly) ||
                    ($oldBiweekly && $newBiweekly && ($oldBiweekly['hari1'] != $newBiweekly->hari1 || $oldBiweekly['hari2'] != $newBiweekly->hari2))
                ) {
                    $datesChanged = true;
                }
            }

            // Check if only time changed
            $timesChanged = (
                $kegiatan->jam_mulai != $old['jam_mulai'] ||
                $kegiatan->jam_selesai != $old['jam_selesai']
            );

            // Execute logic based on what changed
            if ($datesChanged) {
                TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id)->delete();
                OccuranceDatesProjectJob::dispatch($kegiatan);
            } elseif ($timesChanged) {
                TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id)
                    ->update([
                        'jam_mulai' => $kegiatan->jam_mulai,
                        'jam_selesai' => $kegiatan->jam_selesai,
                    ]);
            }
        }
    }

    /**
     * Loops through the rules and generates the concrete dates in the database.
     */
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->action(function ($record, DeleteAction $action) {
                    try {
                        $record->delete();
                        $action->success();
                    } catch (QueryException $exception) {
                        if ($exception->getCode() === '23000') {
                            Notification::make()
                                ->danger()
                                ->title('Gagal Menghapus')
                                ->body('Data terkait masih ada.')
                                ->persistent()
                                ->send();

                            return;
                        }
                        throw $exception;
                    }
                }),
        ];
    }

    #[On('save-wizard-draft')]
    public function saveDraft(): void
    {
        if (! $this->record) {
            return;
        }

        try {

            $data = $this->form->getRawState();

            $this->handleRecordUpdate($this->record, $data);

            // Tell Filament to save all standard Repeaters and Relationships automatically!

            $this->form->model($this->record)->saveRelationships();
        } catch (\Exception $e) {
            Log::error('Autosave Draft Failed: ' . $e->getMessage());
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
