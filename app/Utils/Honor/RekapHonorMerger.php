<?php

namespace App\Utils\Honor;

use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use App\Utils\Cache\CacheStd;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RekapHonorMerger
{
    /**
     * Menggabungkan satu atau lebih record RekapHonorPerOrang (sumber) ke record target utama.
     *
     * @param RekapHonorPerOrang $target Rekap utama yang akan dipertahankan
     * @param Collection|array $sources Rekap duplikat yang akan digabungkan lalu dihapus
     * @param string|null $newNama Nama resmi baru (opsional, jika diisi akan menimpa nama target)
     * @return RekapHonorPerOrang
     * @throws InvalidArgumentException
     */
    public static function merge(RekapHonorPerOrang $target, Collection|array $sources, ?string $newNama = null): RekapHonorPerOrang
    {
        $sourcesCollection = collect($sources)->filter(function ($item) use ($target) {
            return $item instanceof RekapHonorPerOrang && $item->id !== $target->id;
        })->values();

        if ($sourcesCollection->isEmpty()) {
            return $target;
        }

        $targetBulan = (int) ($target->bulan instanceof \BackedEnum ? $target->bulan->value : $target->bulan);

        // Validasi: seluruh record harus berada pada bulan yang sama
        foreach ($sourcesCollection as $source) {
            $sourceBulan = (int) ($source->bulan instanceof \BackedEnum ? $source->bulan->value : $source->bulan);
            if ($sourceBulan !== $targetBulan) {
                throw new InvalidArgumentException("Tidak dapat menggabungkan rekapitulasi dengan periode bulan yang berbeda (Bulan target: {$targetBulan}, Bulan sumber: {$sourceBulan}).");
            }
        }

        return DB::transaction(function () use ($target, $sourcesCollection, $newNama) {
            $sourceIds = $sourcesCollection->pluck('id')->toArray();

            // 1. Alihkan seluruh rincian PengajuanHonor dari sumber ke target
            PengajuanHonor::whereIn('rekap_honor_per_orang_id', $sourceIds)
                ->update(['rekap_honor_per_orang_id' => $target->id]);

            // 2. Auto-enrichment data target dari sumber bila field target masih kosong
            $enrichIdEmployee = $target->id_employee;
            if (!$enrichIdEmployee) {
                $enrichIdEmployee = $sourcesCollection->pluck('id_employee')->filter()->first();
            }

            $enrichPelatihId = $target->pelatih_id;
            if (!$enrichPelatihId) {
                $enrichPelatihId = $sourcesCollection->pluck('pelatih_id')->filter()->first();
            }

            $enrichIdOrg = $target->id_organization;
            if (!$enrichIdOrg) {
                $enrichIdOrg = $sourcesCollection->pluck('id_organization')->filter()->first();
            }

            // Gabungkan catatan jika ada
            $allNotes = collect([$target->catatan])
                ->concat($sourcesCollection->pluck('catatan'))
                ->filter()
                ->unique()
                ->implode('; ');

            // Akumulasikan pembayaran jika ada
            $totalDibayarkan = (float) ($target->dibayarkan ?? 0) + (float) $sourcesCollection->sum('dibayarkan');
            $tanggalDibayarkan = $target->tanggal_dibayarkan ?? $sourcesCollection->pluck('tanggal_dibayarkan')->filter()->first();

            $updateData = [
                'id_employee' => $enrichIdEmployee,
                'pelatih_id' => $enrichPelatihId,
                'id_organization' => $enrichIdOrg,
                'catatan' => filled($allNotes) ? $allNotes : null,
                'dibayarkan' => $totalDibayarkan > 0 ? $totalDibayarkan : null,
                'tanggal_dibayarkan' => $tanggalDibayarkan,
            ];

            $finalNama = filled($newNama) ? mb_strtoupper(trim($newNama), 'UTF-8') : $target->nama;
            if (filled($finalNama)) {
                $updateData['nama'] = $finalNama;
            }

            // 3. Hitung ulang total honor secara realtime
            $totalAmount = (float) $target->pengajuanHonor()->sum('total_amount');
            $updateData['total_honor'] = $totalAmount;

            $target->update($updateData);

            // Sinkronkan nama_employee dan id_employee pada seluruh pengajuan_honors yang terhubung ke target
            $phUpdates = [];
            if (filled($finalNama)) {
                $phUpdates['nama_employee'] = $finalNama;
            }
            if (!empty($phUpdates)) {
                PengajuanHonor::where('rekap_honor_per_orang_id', $target->id)
                    ->update($phUpdates);
            }
            if ($enrichIdEmployee) {
                PengajuanHonor::where('rekap_honor_per_orang_id', $target->id)
                    ->whereNull('id_employee')
                    ->update(['id_employee' => $enrichIdEmployee]);
            }

            // 4. Hapus seluruh record sumber yang telah digabung
            foreach ($sourcesCollection as $source) {
                $source->delete();
            }

            // 5. Invalidate cache
            CacheStd::incrementEkskurHonorCacheVersion();
            CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();

            return $target->fresh();
        });
    }
}
