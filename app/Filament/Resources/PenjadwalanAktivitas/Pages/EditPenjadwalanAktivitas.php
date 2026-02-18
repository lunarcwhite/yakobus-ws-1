<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\BiWeeklyDatesEvent;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Utils\ScheduleConflict\DraftPenjadwalanAktivitasScheduleConflict;
use App\Utils\ScheduleConflictChecker;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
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
                fn(array $arguments) => new HtmlString(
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
                    fn(PenjadwalanAktivitas $record): string => route(
                        'filament.admin.resources.program-kerjas.view',
                        ['record' => $record->id_program_kerja],
                    ),
                ),
            DeleteAction::make(),
        ];
    }
}
