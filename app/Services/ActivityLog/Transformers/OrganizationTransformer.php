<?php

namespace App\Services\ActivityLog\Transformers;

use Illuminate\Database\Eloquent\Model;

class OrganizationTransformer extends BaseActivityTransformer
{
    public function getLogName(Model $model): string
    {
        return 'organization';
    }

    public function generateDescription(Model $model, string $event, array $oldAttributes, array $newAttributes): string
    {
        $namaOrg = $model->nama_organization ?? ($oldAttributes['nama_organization'] ?? "#{$model->getKey()}");

        if (strtolower($event) === 'created') {
            return sprintf('Menambah Unit "%s"', $namaOrg);
        }

        if (strtolower($event) === 'deleted' || strtolower($event) === 'forcedeleted') {
            return sprintf('Menghapus Unit "%s"', $namaOrg);
        }

        if (strtolower($event) === 'restored') {
            return sprintf('Memulihkan Unit "%s"', $namaOrg);
        }

        // Handle updated event with rich comparative narrative
        $descriptionParts = [];

        if (array_key_exists('anggaran_awal', $newAttributes)) {
            $oldBudgetAwal = (float) ($oldAttributes['anggaran_awal'] ?? 0);
            $newBudgetAwal = (float) ($newAttributes['anggaran_awal'] ?? 0);
            if ($oldBudgetAwal !== $newBudgetAwal) {
                $descriptionParts[] = sprintf(
                    'Budget Awal Unit dari Rp %s menjadi Rp %s',
                    number_format($oldBudgetAwal, 0, ',', '.'),
                    number_format($newBudgetAwal, 0, ',', '.')
                );
            }
        }

        if (array_key_exists('anggaran_organization', $newAttributes)) {
            $oldBudget = (float) ($oldAttributes['anggaran_organization'] ?? 0);
            $newBudget = (float) ($newAttributes['anggaran_organization'] ?? 0);
            if ($oldBudget !== $newBudget) {
                $descriptionParts[] = sprintf(
                    'Baseline Budget Unit dari Rp %s menjadi Rp %s',
                    number_format($oldBudget, 0, ',', '.'),
                    number_format($newBudget, 0, ',', '.')
                );
            }
        }

        if (array_key_exists('jumlah_siswa', $newAttributes)) {
            $oldSiswa = (int) ($oldAttributes['jumlah_siswa'] ?? 0);
            $newSiswa = (int) ($newAttributes['jumlah_siswa'] ?? 0);
            if ($oldSiswa !== $newSiswa) {
                $descriptionParts[] = sprintf('Jumlah Siswa dari %d menjadi %d', $oldSiswa, $newSiswa);
            }
        }

        if (array_key_exists('anggaran_per_siswa', $newAttributes)) {
            $oldPerSiswa = (float) ($oldAttributes['anggaran_per_siswa'] ?? 0);
            $newPerSiswa = (float) ($newAttributes['anggaran_per_siswa'] ?? 0);
            if (abs($oldPerSiswa - $newPerSiswa) > 0.01) {
                $descriptionParts[] = sprintf(
                    'Anggaran per Siswa dari Rp %s menjadi Rp %s',
                    number_format($oldPerSiswa, 0, ',', '.'),
                    number_format($newPerSiswa, 0, ',', '.')
                );
            }
        }

        if (array_key_exists('anggaran_event_peserta_didik', $newAttributes)) {
            $oldEventBudget = (float) ($oldAttributes['anggaran_event_peserta_didik'] ?? 0);
            $newEventBudget = (float) ($newAttributes['anggaran_event_peserta_didik'] ?? 0);
            if (abs($oldEventBudget - $newEventBudget) > 0.01) {
                $descriptionParts[] = sprintf(
                    'Anggaran Event Peserta Didik dari Rp %s menjadi Rp %s',
                    number_format($oldEventBudget, 0, ',', '.'),
                    number_format($newEventBudget, 0, ',', '.')
                );
            }
        }

        if (empty($descriptionParts)) {
            $description = sprintf('Mengubah Unit "%s"', $namaOrg);
        } else {
            $description = sprintf('Mengubah Unit "%s": %s', $namaOrg, implode(', ', $descriptionParts));
        }

        if (! empty($model->triggered_by_event)) {
            $eventName = $model->triggered_by_event->nama_kegiatan ?? 'Event';
            $description .= sprintf(' (Disetujui melalui Event: "%s")', $eventName);
        }

        return $description;
    }
}
