<?php

namespace App\Services\Honor;

use App\Enums\StatusApprovalProposal;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Cache\CacheStd;
use App\Utils\Honor\RekapHonorMatcher;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class HonorMonthBulkUpdater
{
    /**
     * Memperbarui bulan pelaksanaan/pengajuan honor secara massal.
     * Record yang belum disetujui atau sudah disetujui Finance tetapi BELUM DIBAYARKAN (dibayarkan == 0)
     * dapat diproses. Record yang sudah dibayarkan (dibayarkan > 0) akan otomatis dilewati.
     * Record yang terikat rekapitulasi lama akan dilepas dan rekap lama dihitung ulang.
     * Untuk record yang sudah disetujui Finance, otomatis ditautkan ke rekapitulasi bulan baru.
     *
     * @param  \Illuminate\Support\Collection|array  $records
     * @param  int  $targetBulan (1-12)
     * @return array{updated_count: int, skipped_count: int, total_count: int}
     */
    public static function updateMonth(\Illuminate\Support\Collection|array $records, int $targetBulan): array
    {
        if ($targetBulan < 1 || $targetBulan > 12) {
            throw new InvalidArgumentException("Bulan tujuan tidak valid: {$targetBulan}. Harus antara 1 dan 12.");
        }

        $records = $records instanceof \Illuminate\Support\Collection ? $records : collect($records);

        if ($records->isEmpty()) {
            return [
                'updated_count' => 0,
                'skipped_count' => 0,
                'total_count' => 0,
            ];
        }

        // Tentukan target tahun ajaran
        $tp = TahunPelajaran::current() ?? TahunPelajaran::getActive();
        $startYear = $tp ? $tp->getStartYear() : now()->year;
        $endYear = $tp ? $tp->getEndYear() : (now()->year + 1);
        $targetTahun = $targetBulan >= 7 ? $startYear : $endYear;

        $updatedCount = 0;
        $skippedCount = 0;
        $affectedOldRekapIds = [];

        DB::transaction(function () use (
            $records,
            $targetBulan,
            $targetTahun,
            &$updatedCount,
            &$skippedCount,
            &$affectedOldRekapIds
        ) {
            foreach ($records as $record) {
                $record->loadMissing('pengajuanHonor');
                $pengajuan = $record->pengajuanHonor;

                $status = $pengajuan?->status_approval;

                // Proteksi: Lewati record yang sudah disetujui Finance dan SUDAH DIBAYARKAN pada rekap
                if ($status === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                    $oldRekap = $pengajuan->rekap_honor_per_orang_id
                        ? RekapHonorPerOrang::find($pengajuan->rekap_honor_per_orang_id)
                        : null;

                    if ($oldRekap && (float) $oldRekap->dibayarkan > 0) {
                        $skippedCount++;
                        continue;
                    }
                }

                // Catat ID rekapitulasi lama jika ada
                if ($pengajuan?->rekap_honor_per_orang_id) {
                    $affectedOldRekapIds[] = $pengajuan->rekap_honor_per_orang_id;
                }

                // 1. Update record honor induk
                $record->bulan = $targetBulan;
                $record->save();

                // 2. Update pengajuan honor
                if ($pengajuan) {
                    $pengajuan->bulan = (string) $targetBulan;
                    $pengajuan->tahun = $targetTahun;
                    $pengajuan->rekap_honor_per_orang_id = null;
                    $pengajuan->save();

                    // Jika record sudah DIAPPROVE_FINANCE, segera tautkan ke rekap bulan baru
                    if ($status === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                        $newRekap = RekapHonorMatcher::findOrCreateForPengajuan($pengajuan);
                        if ($newRekap) {
                            $pengajuan->rekap_honor_per_orang_id = $newRekap->id;
                            $pengajuan->save();
                        }
                    }
                }

                $updatedCount++;
            }

            // 3. Rekalkulasi atau hapus rekapitulasi lama yang terdampak
            $affectedOldRekapIds = array_unique(array_filter($affectedOldRekapIds));
            foreach ($affectedOldRekapIds as $rekapId) {
                $oldParent = RekapHonorPerOrang::find($rekapId);
                if (! $oldParent) {
                    continue;
                }

                $remainingCount = $oldParent->pengajuanHonor()->count();
                if ($remainingCount === 0 && (float) $oldParent->dibayarkan == 0) {
                    $oldParent->delete();
                } else {
                    $oldParent->update([
                        'total_honor' => (float) $oldParent->pengajuanHonor()->sum('total_amount'),
                    ]);
                }
            }
        });

        // Invalidation cache terpusat
        if ($updatedCount > 0) {
            CacheStd::incrementEkskurHonorCacheVersion();
            CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
            CacheStd::incrementBinaPrestasiNonAkademikHonorCacheVersion();
            CacheStd::incrementPendalamanMateriHonorCacheVersion();
            Cache::forget('badge_approval_honor_keuangan');
            SisaBudgetHelper::clearRuntimeCache();
        }

        return [
            'updated_count' => $updatedCount,
            'skipped_count' => $skippedCount,
            'total_count' => $records->count(),
        ];
    }
}
