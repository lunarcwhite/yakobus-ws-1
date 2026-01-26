<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Organization;
use App\Services\CreateUserForEmployee;
use App\Services\SyncToCalendar;
use App\Traits\HandlesDraftAction;
use App\Utils\ScheduleConflictChecker;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\HtmlString;

class CreateProgramKerja extends CreateRecord
{
    use HandlesDraftAction;

    protected static string $resource = ProgramKerjaResource::class;
    protected static ?string $title = 'Buat Desain Project';
    public $ignoreConflicts = false;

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

    protected function beforeCreate(): void
    {
        if ($this->ignoreConflicts) return;

        $activities = $this->data['tanggal_pelaksanaan_kegiatan'] ?? [];

        foreach ($activities as $item) {
            if (empty($item['tanggal_mulai_kegiatan']) || empty($item['tanggal_selesai_kegiatan'])) {
                Notification::make()->warning()->title('Tanggal mulai / selesai kegiatan belum diisi.')->send();
                $this->halt();
            }
        }

        $orgId = $this->data['id_organization'] ?? auth()->user()?->id_organization;

        $conflictMessage = (new ScheduleConflictChecker())
            ->setActivities($activities)
            ->setOrganizationId($orgId)
            ->getFormattedHtmlResult();

        if ($conflictMessage) {
            $this->mountAction('openConflictConfirmation', ['message' => $conflictMessage]);
            $this->halt();
        }
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn(array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Buat (Abaikan Konflik)')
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

        // 1. Clear Draft Script
        $this->clearDraftScript();

        // 2. Simpan Fase & Aktivitas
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

        // 3. Logic Aktor & User Creation
        if (!empty($data['aktor']) && is_array($data['aktor'])) {
            foreach ($data['aktor'] as $item) {
                if (($item['is_locked2'] ?? false) && ($item['id_employee'] ?? null)) {
                    app(CreateUserForEmployee::class)->execute($item['id_employee']);
                }
            }
        }

        // 4. Penjadwalan Otomatis (Menggunakan service)
        app(SyncToCalendar::class)->execute($record);

        // 5. Checkbox Pembinaan
        if ($data['proker_pembinaan'] ?? false) {
            $record->prokerPengembanganPembinaanHR()->updateOrCreate([], ['id_program_kerja' => $record->id]);
        }

        Notification::make()->success()->title('Program Kerja & Jadwal Berhasil Dibuat')->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->getClearDraftAction(), // Panggil Action hapus draft dari Trait
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
