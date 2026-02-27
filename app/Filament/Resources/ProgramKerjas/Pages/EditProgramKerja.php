<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AktivitasKunci;
use App\Models\Peran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Services\CreateUserForEmployee;
use App\Services\SyncToCalendar;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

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
            $key = 'aktivitas_fase_'.$faseProgram->id_fase_aktifitas;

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
            ->modalDescription(fn (array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->modalCancelActionLabel('Ubah Data')
            ->color('warning')
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->save();
            });
    }

    protected function beforeSave(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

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
        $state = $this->form->getRawState();

        // ✅ cek konflik draft (service baru kamu)
        $message = app(DraftProgramKerjaScheduleConflict::class)
            /**
             * excludeEventId: null
             * Karena service sudah kita buat support exclude per item (draftKey numeric / item['id']).
             */
            ->execute(state: $state, excludeEventId: null, bufferMinutes: 0);

        if ($message) {
            $this->mountAction('openConflictConfirmation', ['message' => $message]);
            throw new Halt;
        }

        $this->oldKegiatanData = $this->record->tanggalPelaksanaanKegiatan()
            ->with('biWeeklyDates')
            ->get()
            ->keyBy('id')
            ->toArray();
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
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

            AktivitasKunci::whereHas('faseProgramKerja', fn ($q) => $q->where('id_program_kerja', $record->id))
                ->whereNotIn('id', $processedAktivitasIds)
                ->delete();

            $record->faseProgramKerja->each(function ($fase) {
                if ($fase->aktivitasKunci()->count() === 0) {
                    $fase->delete();
                }
            });

            $this->processKegiatanOccurrences($record, $this->oldKegiatanData);
        });

        app(SyncToCalendar::class)->execute($record);

        if ($data['proker_pembinaan'] ?? false) {
            $record->prokerPengembanganPembinaanHR()->updateOrCreate([], ['id_program_kerja' => $record->id]);
        } else {
            $record->prokerPengembanganPembinaanHR()?->delete();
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
                $this->generateOccurrences($kegiatan);

                continue;
            }

            $old = $oldKegiatanData[$kegiatan->id];

            // Normalize Enums for comparison
            $oldFrekuensiValue = is_array($old['frekuensi']) ? ($old['frekuensi']['value'] ?? null) : $old['frekuensi'];
            $newFrekuensiValue = $kegiatan->frekuensi instanceof StatusFrekuensi ? $kegiatan->frekuensi->value : $kegiatan->frekuensi;

            // Check if core calendar rules changed
            $datesChanged = (
                $kegiatan->tanggal_mulai_kegiatan !== $old['tanggal_mulai_kegiatan'] ||
                $kegiatan->tanggal_selesai_kegiatan !== $old['tanggal_selesai_kegiatan'] ||
                $newFrekuensiValue !== $oldFrekuensiValue ||
                (bool) $kegiatan->pelaksanaan_termasuk_hari_weekend !== (bool) $old['pelaksanaan_termasuk_hari_weekend']
            );

            // Check Bi-Weekly settings specifically
            $oldBiweekly = $old['bi_weekly_dates'] ?? null;
            $newBiweekly = $kegiatan->biWeeklyDates;

            if ($newFrekuensiValue === StatusFrekuensi::BiWeekly->value) {
                if (
                    (! $oldBiweekly && $newBiweekly) ||
                    ($oldBiweekly && ! $newBiweekly) ||
                    ($oldBiweekly && $newBiweekly && ($oldBiweekly['hari1'] !== $newBiweekly->hari1 || $oldBiweekly['hari2'] !== $newBiweekly->hari2))
                ) {
                    $datesChanged = true;
                }
            }

            // Check if only time changed
            $timesChanged = (
                $kegiatan->jam_mulai !== $old['jam_mulai'] ||
                $kegiatan->jam_selesai !== $old['jam_selesai']
            );

            // Execute logic based on what changed
            if ($datesChanged) {
                TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id)->delete();
                $this->generateOccurrences($kegiatan);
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
    private function generateOccurrences($kegiatan): void
    {
        if (! $kegiatan->tanggal_mulai_kegiatan || ! $kegiatan->tanggal_selesai_kegiatan) {
            return;
        }

        $loopStart = Carbon::parse($kegiatan->tanggal_mulai_kegiatan);
        $loopEnd = Carbon::parse($kegiatan->tanggal_selesai_kegiatan);
        $freq = $kegiatan->frekuensi;
        $includeWeekend = $kegiatan->pelaksanaan_termasuk_hari_weekend ?? false;

        $datesToProcess = [];

        if ($freq === StatusFrekuensi::Sekali) {
            $datesToProcess[] = $loopStart->copy();
        } elseif ($freq === StatusFrekuensi::Harian) {
            $curr = $loopStart->copy();
            while ($curr->lte($loopEnd)) {
                if ($curr->isWeekend() && ! $includeWeekend) {
                    $curr->addDay();

                    continue;
                }
                $datesToProcess[] = $curr->copy();
                $curr->addDay();
            }
        } elseif ($freq === StatusFrekuensi::Mingguan) {
            $curr = $loopStart->copy();
            while ($curr->lte($loopEnd)) {
                if ($curr->isWeekend() && ! $includeWeekend) {
                    $curr->addWeek();

                    continue;
                }
                $datesToProcess[] = $curr->copy();
                $curr->addWeek();
            }
        } elseif ($freq === StatusFrekuensi::Bulanan) {
            $curr = $loopStart->copy();
            while ($curr->lte($loopEnd)) {
                if ($curr->isWeekend() && ! $includeWeekend) {
                    $curr->addMonth();

                    continue;
                }
                $datesToProcess[] = $curr->copy();
                $curr->addMonth();
            }
        } elseif ($freq === StatusFrekuensi::BiWeekly) {
            $biWeeklyConfig = $kegiatan->biWeeklyDates;
            if ($biWeeklyConfig) {
                $targetDays = [
                    Hari::carbonDowFromIndo($biWeeklyConfig->hari1),
                    Hari::carbonDowFromIndo($biWeeklyConfig->hari2),
                ];

                $curr = $loopStart->copy();
                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addDay();

                        continue;
                    }
                    if (in_array($curr->dayOfWeek, $targetDays)) {
                        $datesToProcess[] = $curr->copy();
                    }
                    $curr->addDay();
                }
            }
        }

        $insertData = [];
        foreach ($datesToProcess as $date) {
            $insertData[] = [
                'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
                'tanggal_mulai' => $date->format('Y-m-d'),
                'tanggal_selesai' => $date->format('Y-m-d'),
                'jam_mulai' => $kegiatan->jam_mulai,
                'jam_selesai' => $kegiatan->jam_selesai,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (! empty($insertData)) {
            TanggalFrekuensiPelaksanaanProject::insert($insertData);
        }
    }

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

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
