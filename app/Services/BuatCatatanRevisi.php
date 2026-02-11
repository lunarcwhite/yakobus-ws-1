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
        foreach (($data['revisi'] ?? []) as $revisi) {
            if ($revisi['bagian_yang_perlu_direvisi']) {
                $record->revisiProgramKerja()->create([
                    'id_user' => $actor->getAuthIdentifier(),
                    'bagian_yang_perlu_direvisi' => $revisi['bagian_yang_perlu_direvisi'] ?? null,
                    'keterangan_revisi' => $revisi['keterangan_revisi'] ?? null,
                    'status_revisi' => $statusRevisi,
                ]);
            }
        }
    }

    protected function storeAutoRevisi(ProgramKerja $record, array $data, Authenticatable $actor, int $statusRevisi): void
    {
        foreach (($data['revisi_issue_picker'] ?? []) as $revisiAuto) {
            $record->revisiProgramKerja()->create([
                'id_user' => $actor->getAuthIdentifier(),
                'bagian_yang_perlu_direvisi' => 'Tanggal pelaksanaan event',
                'keterangan_revisi' => $revisiAuto['keterangan_revisi'] ?? null,
                'status_revisi' => $statusRevisi,
            ]);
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
