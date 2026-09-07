<?php

namespace App\Services;

use App\Models\ProgramKerja;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Auth\Authenticatable;

class BuatCatatanRevisi
{
    /**
     * @param  bool  $updateStatus  apakah status program kerja ikut di-update
     */
    public function execute(
        ProgramKerja $record,
        array $data,
        ?Authenticatable $actor = null,
    ): void {
        $actor ??= auth()->user();

        $statusRevisi = 1;

        if ($actor->hasRole('PLH')) {
            $statusRevisi = 2;
        }

        $this->storeManualRevisi($record, $data, $actor, $statusRevisi);
        $this->storeAutoRevisi($record, $data, $actor, $statusRevisi);

        $this->notifySuccess();
    }

    protected function storeManualRevisi(ProgramKerja $record, array $data, Authenticatable $actor, int $statusRevisi): void
    {
        $reviewService = app(\App\Services\ReviewNotes\ReviewNoteService::class);
        $noteType = $actor->hasRole('PLH') 
            ? \App\Enums\ReviewNoteType::SUPERVISORY_NOTE 
            : \App\Enums\ReviewNoteType::REVISION_REJECT;

        foreach (($data['revisi'] ?? []) as $revisi) {
            if (!empty($revisi['bagian_yang_perlu_direvisi']) && !empty($revisi['keterangan_revisi'])) {
                // 1. Legacy write
                $record->revisiProgramKerja()->create([
                    'id_user' => $actor->getAuthIdentifier(),
                    'bagian_yang_perlu_direvisi' => $revisi['bagian_yang_perlu_direvisi'] ?? null,
                    'keterangan_revisi' => $revisi['keterangan_revisi'] ?? null,
                    'status_revisi' => $statusRevisi,
                ]);

                // 2. Unified review notes write
                $reviewService->createNote(
                    notable: $record,
                    note: $revisi['keterangan_revisi'],
                    type: $noteType,
                    section: $revisi['bagian_yang_perlu_direvisi'],
                    userId: $actor->getAuthIdentifier()
                );
            }
        }
    }

    protected function storeAutoRevisi(ProgramKerja $record, array $data, Authenticatable $actor, int $statusRevisi): void
    {
        $reviewService = app(\App\Services\ReviewNotes\ReviewNoteService::class);

        foreach (($data['revisi_issue_picker'] ?? []) as $revisiAuto) {
            if (!empty($revisiAuto['keterangan_revisi'])) {
                // 1. Legacy write
                $record->revisiProgramKerja()->create([
                    'id_user' => $actor->getAuthIdentifier(),
                    'bagian_yang_perlu_direvisi' => 'Tanggal pelaksanaan event',
                    'keterangan_revisi' => $revisiAuto['keterangan_revisi'] ?? null,
                    'status_revisi' => $statusRevisi,
                ]);

                // 2. Unified review notes write
                $reviewService->createNote(
                    notable: $record,
                    note: $revisiAuto['keterangan_revisi'],
                    type: \App\Enums\ReviewNoteType::REVISION_REJECT,
                    section: 'Tanggal pelaksanaan event',
                    userId: $actor->getAuthIdentifier()
                );
            }
        }
    }

    protected function notifySuccess(): void
    {
        Notification::make()
            ->title('Catatan revisi berhasil disimpan')
            ->success()
            ->send();
    }
}
