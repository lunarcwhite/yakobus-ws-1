<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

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
            ->modalDescription(fn (array $arguments) => $arguments['message'] ?? 'Terdapat konflik jadwal.')
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->color('danger')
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

        $data = $this->data;
        $organizationId = Auth::user()->id_organization;

        $startDate = $data['tanggal_mulai'] ?? null;
        $endDate = $data['tanggal_selesai'] ?? null;

        if (! $startDate || ! $endDate) {
            return;
        }

        $readableMin = Carbon::parse($startDate)->translatedFormat('d F Y');
        $readableMax = Carbon::parse($endDate)->translatedFormat('d F Y');

        $conflictMessage = null;

        // Check for conflicts
        $scheduleConflict = PenjadwalanAktivitas::query()
            ->whereIn('kategori', ['cat-1', 'cat-2']) // Check both Pembelajaran Efektif and Program
            ->where('created_by', $organizationId)
                   // CRITICAL: Exclude the current record from the check so it doesn't conflict with itself
            ->where('id', '!=', $this->record->id)
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('tanggal_mulai', [$startDate, $endDate])
                    ->orWhereBetween('tanggal_selesai', [$startDate, $endDate])
                    ->orWhere(function ($sub) use ($startDate, $endDate) {
                        $sub->where('tanggal_mulai', '<=', $startDate)
                            ->where('tanggal_selesai', '>=', $endDate);
                    });
            })
            ->exists();
        if ($scheduleConflict) {
            $conflictMessage = "Terdapat jadwal aktivitas dengan prioritas lebih tinggi pada rentang tanggal $readableMin s/d $readableMax.";
        }

        if ($conflictMessage) {

            Notification::make()
                ->warning()
                ->title('Konflik Jadwal Terdeteksi')
                ->body($conflictMessage)
                ->send();

            $this->mountAction('openConflictConfirmation', [
                'message' => $conflictMessage,
            ]);

            $this->halt();
        }
    }

    protected function afterSave(): void
    {

        $attachedUnits = $this->record->organisasi;

        foreach ($attachedUnits as $unit) {

            PenjadwalanAktivitasApproval::firstOrCreate(
                [
                    'activity_id' => $this->record->id,
                    'unit_id' => $unit->id,
                ],
                [
                    'status' => 'pending', // Default status for new additions
                ]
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
                ->url(fn (PenjadwalanAktivitas $record): string => route('filament.admin.resources.program-kerjas.view', ['record' => $record->id_program_kerja])),
            DeleteAction::make(),
        ];
    }
}
