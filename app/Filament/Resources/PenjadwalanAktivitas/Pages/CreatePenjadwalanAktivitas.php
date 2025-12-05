<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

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
        return 'Tambah Kegiatan';
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn (array $arguments) => $arguments['message'] ?? 'Terdapat konflik jadwal.')
            ->modalSubmitActionLabel('Tetap Buat (Abaikan Konflik)')
            ->color('danger')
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

        $scheduleConflict = PenjadwalanAktivitas::query()
            ->whereIn('kategori', ['cat-1', 'cat-2']) // Check both Pembelajaran Efektif and Program
            ->where('created_by', $organizationId)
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

    protected function mutateFormDataBeforeCreate(array $data): array
    {

        $data['created_by'] = Auth::user()->id_organization;

        // Ensure id_program_kerja is explicitly null (optional, depending on DB default)
        $data['id_program_kerja'] = null;

        return $data;
    }

    protected function afterCreate(): void
    {

        $attachedUnits = $this->record->organisasi;
        $currentUserOrgId = Auth::user()->id_organization;

        foreach ($attachedUnits as $unit) {

            $status = ($unit->id == $currentUserOrgId) ? 'approved' : 'pending';

            PenjadwalanAktivitasApproval::create([
                'activity_id' => $this->record->id,
                'unit_id' => $unit->id,
                'status' => $status,
            ]);

            if ($status == 'approved') {
                PenjadwalanAktivitasUnit::create([
                    'activity_id' => $this->record->id,
                    'unit_id' => $unit->id,
                ]);
            }
        }
    }
}
