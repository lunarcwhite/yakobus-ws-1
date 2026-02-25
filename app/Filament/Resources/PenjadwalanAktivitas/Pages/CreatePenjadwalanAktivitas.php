<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Models\TanggalFrekuensiPenjadwalanEvent;
use App\Utils\ScheduleConflict\DraftPenjadwalanAktivitasScheduleConflict;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class CreatePenjadwalanAktivitas extends CreateRecord
{
    protected static string $resource = PenjadwalanAktivitasResource::class;

    public bool $ignoreConflicts = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function getHeading(): string|Htmlable
    {
        return 'Tambah Event';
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
            ->modalSubmitActionLabel('Tetap Buat (Abaikan Konflik)')
            ->color('warning')
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->create();
            });
    }

    protected function beforeCreate(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $state = $this->form->getRawState();

        // Validasi minimal (biar tidak ngecek konflik saat tanggal kosong)
        if (empty($state['tanggal_mulai']) || empty($state['tanggal_selesai'])) {
            return;
        }

        // Pakai draft checker terbaru (yang grouped + include aktivitas vs proker + aktivitas vs aktivitas)
        $conflicts = app(DraftPenjadwalanAktivitasScheduleConflict::class)->execute(
            state: $state,
            bufferMinutes: 0, // kalau mau tolerance, ganti sesuai kebutuhan
        );

        if (! empty($conflicts)) {
            $this->mountAction('openConflictConfirmation', [
                'message' => $conflicts,
            ]);

            $this->halt();
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::user()->id_organization;

        // Ensure id_program_kerja is explicitly null (optional, depending on DB default)
        $data['id_program_kerja'] = null;

        return $data;
    }

    protected function afterCreate(): void
    {
        $activity = $this->record;

        $start = Carbon::parse($activity->tanggal_mulai);
        $end = Carbon::parse($activity->tanggal_selesai);
        $includeWeekend = $activity->include_weekend ?? false;

        $dates = $this->generateDates($activity, $start, $end, $includeWeekend);

        $this->insertTanggalFrekuensi($activity, $dates);
        $this->handleApprovals($activity);
    }

    private function generateDates($activity, Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        return match ($activity->frekuensi) {
            StatusFrekuensi::Sekali => [$start->copy()],

            StatusFrekuensi::Harian => $this->generateByInterval($start, $end, 'addDay', $includeWeekend),

            StatusFrekuensi::Mingguan => $this->generateByInterval($start, $end, 'addWeek', $includeWeekend),

            StatusFrekuensi::Bulanan => $this->generateByInterval($start, $end, 'addMonth', $includeWeekend),

            StatusFrekuensi::BiWeekly => $this->generateBiWeekly($activity, $start, $end, $includeWeekend),

            default => [],
        };
    }

    private function generateByInterval(
        Carbon $start,
        Carbon $end,
        string $incrementMethod,
        bool $includeWeekend
    ): array {
        $dates = [];
        $current = $start->copy();

        while ($current->lte($end)) {
            if (! $current->isWeekend() || $includeWeekend) {
                $dates[] = $current->copy();
            }

            $current->{$incrementMethod}();
        }

        return $dates;
    }

    private function generateBiWeekly($activity, Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        $dates = [];
        $config = $activity->biWeeklyDatesEvent;

        if (! $config) {
            return $dates;
        }

        $targetDays = [
            Hari::carbonDowFromIndo($config->hari1),
            Hari::carbonDowFromIndo($config->hari2),
        ];

        $current = $start->copy();

        while ($current->lte($end)) {
            if (
                (! $current->isWeekend() || $includeWeekend) &&
                in_array($current->dayOfWeek, $targetDays)
            ) {
                $dates[] = $current->copy();
            }

            $current->addDay();
        }

        return $dates;
    }

    private function insertTanggalFrekuensi($activity, array $dates): void
    {
        if (empty($dates)) {
            return;
        }

        $now = now();

        $insertData = collect($dates)->map(fn ($date) => [
            'id_penjadwalan_aktivitas' => $activity->id,
            'tanggal_mulai' => $date->format('Y-m-d'),
            'tanggal_selesai' => $date->format('Y-m-d'),
            'jam_mulai' => $activity->jam_mulai,
            'jam_selesai' => $activity->jam_selesai,
            'created_at' => $now,
            'updated_at' => $now,
        ])->toArray();

        TanggalFrekuensiPenjadwalanEvent::insert($insertData);
    }

    private function handleApprovals($activity): void
    {
        $currentUserOrgId = Auth::user()->id_organization;

        foreach ($activity->organisasi as $unit) {
            $status = $unit->id == $currentUserOrgId ? 'approved' : 'pending';

            PenjadwalanAktivitasApproval::create([
                'activity_id' => $activity->id,
                'unit_id' => $unit->id,
                'status' => $status,
            ]);

            if ($status === 'approved') {
                PenjadwalanAktivitasUnit::create([
                    'activity_id' => $activity->id,
                    'unit_id' => $unit->id,
                ]);
            }
        }
    }
}
