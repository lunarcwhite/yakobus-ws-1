<?php

namespace App\Services;

use App\Models\ProgramKerja;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Auth\Authenticatable;

class BuatCatatanRevisi
{
    /**
     * @param bool $updateStatus apakah status program kerja ikut di-update
     */
    public function execute(
        ProgramKerja $record,
        array $data,
        ?Authenticatable $actor = null,
    ): void {
        $actor ??= auth()->user();

        $this->storeManualRevisi($record, $data, $actor);
        $this->storeAutoRevisi($record, $data, $actor);

        $this->notifySuccess();
    }

    protected function storeManualRevisi(ProgramKerja $record, array $data, Authenticatable $actor): void
    {
        foreach (($data['revisi'] ?? []) as $revisi) {
            $record->revisiProgramKerja()->create([
                'id_user' => $actor->getAuthIdentifier(),
                'bagian_yang_perlu_direvisi' => $revisi['bagian_yang_perlu_direvisi'] ?? null,
                'keterangan_revisi' => $revisi['keterangan_revisi'] ?? null,
            ]);
        }
    }

    protected function storeAutoRevisi(ProgramKerja $record, array $data, Authenticatable $actor): void
    {
        foreach (($data['revisi_issue_picker'] ?? []) as $revisiAuto) {
            $record->revisiProgramKerja()->create([
                'id_user' => $actor->getAuthIdentifier(),
                'bagian_yang_perlu_direvisi' => 'Tanggal pelaksanaan event',
                'keterangan_revisi' => $revisiAuto['keterangan_revisi'] ?? null,
                'status_revisi' => 1,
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
