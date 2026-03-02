<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Utils\FrekuensiTanggal\GenerateOccuranceDatesEvent;
use App\Utils\ScheduleConflict\DraftPenjadwalanAktivitasScheduleConflict;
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

        app(GenerateOccuranceDatesEvent::class)->execute($activity);

        $this->handleApprovals($activity);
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
