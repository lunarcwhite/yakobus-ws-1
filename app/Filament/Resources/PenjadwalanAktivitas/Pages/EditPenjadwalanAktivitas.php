<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\BiWeeklyDatesEvent;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\TanggalFrekuensiPenjadwalanEvent;
use App\Utils\ScheduleConflict\DraftPenjadwalanAktivitasScheduleConflict;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\HtmlString;

class EditPenjadwalanAktivitas extends EditRecord
{
    protected static string $resource = PenjadwalanAktivitasResource::class;

    public bool $ignoreConflicts = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(
                fn (array $arguments) => new HtmlString(
                    $arguments['message'] ?? '',
                ),
            )
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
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

        $state = $this->form->getRawState();

        // Validasi minimal (biar tidak ngecek konflik saat tanggal kosong)
        if (empty($state['tanggal_mulai']) || empty($state['tanggal_selesai'])) {
            return;
        }

        $excludeActivityId = (int) ($this->record->id ?? 0);

        // Pakai draft checker terbaru (yang grouped + include aktivitas vs proker + aktivitas vs aktivitas)
        $conflicts = app(DraftPenjadwalanAktivitasScheduleConflict::class)->execute(
            state: $state,
            excludeActivityId: $excludeActivityId,
            bufferMinutes: 0, // kalau mau tolerance, ganti sesuai kebutuhan
        );

        if (! empty($conflicts)) {
            $this->mountAction('openConflictConfirmation', [
                'message' => $conflicts,
            ]);

            $this->halt();
        }
    }

    protected function afterSave(): void
    {
        $activity = $this->record;

        // 1. Define which fields strictly affect the CALENDAR DATES
        // Add any other fields that would necessitate a complete date reset
        $dateFieldsChanged = $activity->wasChanged([
            'tanggal_mulai',
            'tanggal_selesai',
            'frekuensi',
            'pelaksanaan_termasuk_hari_weekend', // If you have this field
        ]);

        // 2. Define which fields only affect the TIME
        $timeFieldsChanged = $activity->wasChanged([
            'jam_mulai',
            'jam_selesai',
        ]);

        // --- SCENARIO A: Dates or Frequency Changed ---
        if ($dateFieldsChanged) {
            // Wipe out the old occurrences because the core schedule rules changed
            TanggalFrekuensiPenjadwalanEvent::where('id_penjadwalan_aktivitas', $activity->id)->delete();

            // Re-run the date generation logic (Same as your Create hook)
            $this->generateOccurrences($activity);
        }
        // --- SCENARIO B: Only the Time Changed ---
        elseif ($timeFieldsChanged) {
            // Don't delete! Just update the times on the existing occurrences
            TanggalFrekuensiPenjadwalanEvent::where('id_penjadwalan_aktivitas', $activity->id)
                ->update([
                    'jam_mulai' => $activity->jam_mulai,
                    'jam_selesai' => $activity->jam_selesai,
                ]);
        }

        $attachedUnits = $this->record->organisasi;

        $frekuensi = $this->record->frekuensi;

        if ($frekuensi->value != 4) {
            BiWeeklyDatesEvent::where('id_tgl_penjadwalan', $this->record->id)->delete();
        }

        foreach ($attachedUnits as $unit) {
            PenjadwalanAktivitasApproval::firstOrCreate(
                [
                    'activity_id' => $this->record->id,
                    'unit_id' => $unit->id,
                ],
                [
                    'status' => 'pending', // Default status for new additions
                ],
            );
        }

        PenjadwalanAktivitasApproval::where('activity_id', $this->record->id)
            ->whereNotIn('unit_id', $attachedUnits->pluck('id'))
            ->delete();
    }

    private function generateOccurrences($activity): void
    {
        $loopStart = Carbon::parse($activity->tanggal_mulai);
        $loopEnd = Carbon::parse($activity->tanggal_selesai);
        $freq = $activity->frekuensi;
        $includeWeekend = $activity->pelaksanaan_termasuk_hari_weekend ?? false;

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
            $biWeeklyConfig = $activity->biWeeklyDatesEvent;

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

        // Save to Database
        $insertData = [];
        foreach ($datesToProcess as $date) {
            $insertData[] = [
                'id_penjadwalan_aktivitas' => $activity->id,
                'tanggal_mulai' => $date->format('Y-m-d'),
                'tanggal_selesai' => $date->format('Y-m-d'),
                'jam_mulai' => $activity->jam_mulai,
                'jam_selesai' => $activity->jam_selesai,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (! empty($insertData)) {
            TanggalFrekuensiPenjadwalanEvent::insert($insertData);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('programKerjaSee')
                ->icon('heroicon-m-link')
                ->label('Lihat Program Kerja')
                ->visible(function (PenjadwalanAktivitas $record) {
                    return $record->id_program_kerja != null;
                })
                ->url(
                    fn (PenjadwalanAktivitas $record): string => route(
                        'filament.admin.resources.program-kerjas.view',
                        ['record' => $record->id_program_kerja],
                    ),
                ),
            DeleteAction::make(),
        ];
    }
}
