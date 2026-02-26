<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Organization;
use App\Models\Peran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Services\CreateUserForEmployee;
use App\Services\SyncToCalendar;
use App\Traits\HandlesDraftAction;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\HtmlString;

class CreateProgramKerja extends CreateRecord
{
    use HandlesDraftAction;

    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Buat Desain Project';

    public bool $ignoreConflicts = false;

    /**
     * Format:
     * [
     *   $draftKey => [
     *      'title' => 'Program — Kegiatan',
     *      'items' => [ conflict1, conflict2, ... ],
     *   ],
     * ]
     */
    protected array $draftConflicts = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        if ($user && $user->id_organization) {
            $data['id_organization'] = $user->id_organization;
        } else {
            $data['id_organization'] = Organization::where('nama_organization', 'SUPER_ADMIN')->value('id')
                ?? Organization::inRandomOrder()->value('id');
        }

        return $data;
    }

    /**
     * Pastikan action modal ini "terdaftar" agar bisa di-mount dari beforeCreate(),
     * tapi tidak perlu ditampilkan sebagai tombol.
     */
    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            $this->openConflictConfirmationAction()
                ->hidden(), // supaya tidak muncul sebagai tombol
        ];
    }

    protected function beforeCreate(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $state = $this->form->getRawState();

        $message = app(DraftProgramKerjaScheduleConflict::class)
            ->execute(state: $state, excludeEventId: null, bufferMinutes: 0);

        if ($message) {
            $this->mountAction('openConflictConfirmation', ['message' => $message]);
            throw new Halt;
        }
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalWidth('2xl')
            ->modalDescription(fn (array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Buat (Abaikan Konflik)')
            ->modalCancelActionLabel('Ubah Data')
            ->color('warning')
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->create();
            });
    }

    protected function afterCreate(): void
    {
        $record = $this->record;
        $data = $this->data;
        $faseState = $this->form->getRawState();

        foreach ($faseState as $key => $items) {
            if (str_starts_with($key, 'aktivitas_fase_') && is_array($items)) {
                $faseId = str_replace('aktivitas_fase_', '', $key);
                $faseProgram = $record->faseProgramKerja()->updateOrCreate(['id_fase_aktifitas' => $faseId]);

                foreach ($items as $item) {
                    $faseProgram->aktivitasKunci()->create([
                        'aktivitas_kunci' => $item['aktivitas_kunci'],
                        'output_kunci' => $item['output_kunci'],
                        'id_fase_aktifitas' => $faseId,
                    ]);
                }
            }
        }

        if (! empty($data['aktor']) && is_array($data['aktor'])) {
            foreach ($data['aktor'] as $item) {
                // dd($item);
                // if (($item['is_locked2'] ?? false) && ($item['id_employee'] ?? null)) {
                //     app(CreateUserForEmployee::class)->execute($item['id_employee']);
                // }
                $pic = Peran::where('id', $item['id_peran'])->value('peran');

                if ($pic == 'PIC Project' && $item['id_employee'] ?? null) {
                    app(CreateUserForEmployee::class)->execute($item['id_employee']);
                }
            }
        }

        app(SyncToCalendar::class)->execute($record);

        if ($data['proker_pembinaan'] ?? false) {
            $record->prokerPengembanganPembinaanHR()->updateOrCreate([], ['id_program_kerja' => $record->id]);
        }

        $kegiatans = $record->tanggalPelaksanaanKegiatan()->get();

        foreach ($kegiatans as $kegiatan) {
            $this->generateOccurrences($kegiatan);
        }

        Notification::make()->success()->title('Project & Jadwal Berhasil Dibuat')->send();
    }

    private function generateOccurrences($kegiatan): void
    {
        // Make sure we have dates to work with
        if (! $kegiatan->tanggal_mulai_kegiatan || ! $kegiatan->tanggal_selesai_kegiatan) {
            return;
        }

        $loopStart = Carbon::parse($kegiatan->tanggal_mulai_kegiatan);
        $loopEnd = Carbon::parse($kegiatan->tanggal_selesai_kegiatan);
        $freq = $kegiatan->frekuensi;
        $includeWeekend = $kegiatan->pelaksanaan_termasuk_hari_weekend ?? false;

        $datesToProcess = [];

        // CASE: Sekali (0)
        if ($freq === StatusFrekuensi::Sekali) {
            $datesToProcess[] = $loopStart->copy();
        }
        // CASE: Harian (1)
        elseif ($freq === StatusFrekuensi::Harian) {
            $curr = $loopStart->copy();
            while ($curr->lte($loopEnd)) {
                if ($curr->isWeekend() && ! $includeWeekend) {
                    $curr->addDay();

                    continue;
                }
                $datesToProcess[] = $curr->copy();
                $curr->addDay();
            }
        }
        // CASE: Mingguan (2)
        elseif ($freq === StatusFrekuensi::Mingguan) {
            $curr = $loopStart->copy();
            while ($curr->lte($loopEnd)) {
                if ($curr->isWeekend() && ! $includeWeekend) {
                    $curr->addWeek();

                    continue;
                }
                $datesToProcess[] = $curr->copy();
                $curr->addWeek();
            }
        }
        // CASE: Bulanan (3)
        elseif ($freq === StatusFrekuensi::Bulanan) {
            $curr = $loopStart->copy();
            while ($curr->lte($loopEnd)) {
                if ($curr->isWeekend() && ! $includeWeekend) {
                    $curr->addMonth();

                    continue;
                }
                $datesToProcess[] = $curr->copy();
                $curr->addMonth();
            }
        }
        // CASE: Bi-Weekly (4)
        elseif ($freq === StatusFrekuensi::BiWeekly) {
            $biWeeklyConfig = $kegiatan->biWeeklyDates; // Uses the updated relation name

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

        // --- Save to Database ---
        $insertData = [];
        foreach ($datesToProcess as $date) {
            $insertData[] = [
                'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
                'tanggal_mulai' => $date->format('Y-m-d'),
                'tanggal_selesai' => $date->format('Y-m-d'), // Single occurrence date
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

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
