<?php

namespace App\Utils\Honor;

use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;

class RekapHonorMatcher
{
    /**
     * Cari atau buat entri RekapHonorPerOrang untuk pengajuan honor yang diberikan.
     * Mengelompokkan berdasarkan bulan dan identitas person (nama / id_employee / pelatih_id)
     * lintas unit organisasi.
     */
    public static function findOrCreateForPengajuan(PengajuanHonor $record): ?RekapHonorPerOrang
    {
        if (!$record->bulan) {
            return null;
        }

        $bulan = (int) $record->bulan;
        $rawName = $record->nama_employee ?? $record->employee?->nama ?? '';
        $normalizedName = filled($rawName) ? mb_strtoupper(trim($rawName), 'UTF-8') : null;

        if (blank($normalizedName) && !$record->id_employee) {
            return null;
        }

        $pelatihId = null;
        if ($record->honorable instanceof HonorEkskur 
            || $record->honorable instanceof HonorBinaPrestasiAkademik 
            || $record->honorable instanceof HonorBinaPrestasiNonAkademik
            || $record->honorable instanceof HonorPendalamanMateri) {
            $pelatihId = $record->honorable->pelatih_id;
        }

        $idEmployee = $record->id_employee;

        $rekap = null;

        // 1. Prioritas utama: cari berdasarkan id_employee jika tersedia
        if ($idEmployee) {
            $rekap = RekapHonorPerOrang::query()
                ->where('bulan', $bulan)
                ->where('id_employee', $idEmployee)
                ->first();
        }

        // 2. Jika belum ditemukan, cari berdasarkan pelatih_id (pastikan tidak bentrok dengan pegawai lain)
        if (!$rekap && $pelatihId) {
            $rekap = RekapHonorPerOrang::query()
                ->where('bulan', $bulan)
                ->where('pelatih_id', $pelatihId)
                ->where(function ($q) use ($idEmployee, $normalizedName) {
                    if ($idEmployee) {
                        $q->where('id_employee', $idEmployee)->orWhereNull('id_employee');
                    }
                    if (filled($normalizedName)) {
                        $q->orWhere('nama', $normalizedName);
                    }
                })
                ->first();
        }

        // 3. Jika belum ditemukan, cari berdasarkan nama yang cocok
        if (!$rekap && filled($normalizedName)) {
            $rekap = RekapHonorPerOrang::query()
                ->where('bulan', $bulan)
                ->where('nama', $normalizedName)
                ->where(function ($q) use ($idEmployee) {
                    if ($idEmployee) {
                        $q->where('id_employee', $idEmployee)->orWhereNull('id_employee');
                    }
                })
                ->first();
        }

        if (!$rekap) {
            $rekap = RekapHonorPerOrang::create([
                'bulan' => $bulan,
                'nama' => $normalizedName,
                'id_employee' => $idEmployee,
                'pelatih_id' => $pelatihId,
                'id_organization' => $record->id_organization,
                'total_honor' => 0,
                'dibayarkan' => 0,
            ]);
        } else {
            $updates = [];
            if (!$rekap->id_employee && $idEmployee) {
                $updates['id_employee'] = $idEmployee;
            }
            if (!$rekap->pelatih_id && $pelatihId) {
                $updates['pelatih_id'] = $pelatihId;
            }
            if (blank($rekap->nama) && filled($normalizedName)) {
                $updates['nama'] = $normalizedName;
            }
            if (!empty($updates)) {
                $rekap->update($updates);
            }
        }

        return $rekap;
    }
}
