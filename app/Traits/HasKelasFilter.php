<?php

namespace App\Traits;

use App\Models\Kelas;
use Illuminate\Support\Facades\Auth;

trait HasKelasFilter
{
    protected function getOrgId(): int
    {
        return (int) Auth::user()->id_organization;
    }

    /**
     * Default kelas (pertama berdasarkan nama_kelas).
     */
    protected function getDefaultKelasId(): ?int
    {
        $orgId = $this->getOrgId();

        return Kelas::query()
            ->where('id_organization', $orgId)
            ->orderBy('nama_kelas')
            ->value('id');
    }

    /**
     * Options dropdown kelas: [id => nama_kelas]
     */
    protected function getKelasOptions(): array
    {
        $orgId = $this->getOrgId();

        return Kelas::query()
            ->where('id_organization', $orgId)
            ->orderBy('nama_kelas')
            ->pluck('nama_kelas', 'id')
            ->toArray();
    }

    /**
     * Ambil kelas terpilih dari $this->filters['kelas_id'].
     * Bisa eager load relasi (default: ['jamIstirahat']).
     */
    protected function getSelectedKelas(array $with = ['penjadwalanKelas.jamIstirahat']): ?Kelas
    {
        $kelasId = $this->getSelectedKelasId();

        if (! $kelasId) {
            return null;
        }

        $query = Kelas::query();

        if (! empty($with)) {
            $query->with($with);
        }

        return $query->find($kelasId);
    }

    /**
     * ID kelas dari filters.
     */
    protected function getSelectedKelasId(): ?int
    {
        // Aman untuk chart widget yang pakai HasFiltersSchema
        $kelasId = $this->filters['kelas_id'] ?? null;

        return $kelasId ? (int) $kelasId : null;
    }

    /**
     * Helper cepat kalau butuh jenjang.
     */
    protected function getSelectedJenjangId(): ?int
    {
        $kelas = $this->getSelectedKelas(with: []);

        return $kelas?->id_jenjang ? (int) $kelas->id_jenjang : null;
    }
}
