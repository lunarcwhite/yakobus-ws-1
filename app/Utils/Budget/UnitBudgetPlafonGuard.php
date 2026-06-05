<?php

namespace App\Utils\Budget;

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Budget\BudgetStat;
use Illuminate\Support\Facades\Cache;

class UnitBudgetPlafonGuard
{
    public static function check(int $organizationId, ?int $tahun = null, float $stretchPercent = 5.0): array
    {
        $version = \App\Utils\Cache\CacheStd::getCacheVersion($organizationId);
        $cacheKey = 'plafon_guard_' . $organizationId . '_' . ($tahun ?? 'all') . '_' . $stretchPercent . '_' . $version;

        return \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($organizationId, $tahun, $stretchPercent) {
            $org = Organization::find($organizationId);

            // 1. Cek keberadaan data
            if (!$org) {
                return [
                    'status' => 'error',
                    'message' => 'Data organisasi tidak ditemukan.',
                    'ratio' => 0,
                ];
            }

            $plafon = (float) $org->anggaran_organization;

            // 2. Logika jika plafon belum diatur
            if ($plafon <= 0) {
                return [
                    'status' => 'no_limit',
                    'message' => 'Plafon organisasi belum ditetapkan.',
                    'plafon' => FormatAngkaJadiMataUang::asArray(0),
                    'total' => FormatAngkaJadiMataUang::asArray(0),
                    'limit' => FormatAngkaJadiMataUang::asArray(0),
                    'ratio' => 0,
                ];
            }

            $total = BudgetStat::getGrandTotalOwnerUnit([
                'organization_id' => $organizationId,
                'tahun' => $tahun,
                'status_approval' => array_map(fn($s) => $s->value, StatusApproval::canCalculateAnggaran()),
            ]);

            $stretchLimit = $plafon * (1 + ($stretchPercent / 100));
            $ratio = $total / $plafon;
            $kelebihan = $total - $plafon;

            // 3. Penentuan Status
            [$status, $message] = match (true) {
                $total > $stretchLimit => ['blocked', "Total budget melebihi plafon +{$stretchPercent}%."],
                $total > $plafon       => ['warning', "Total budget melewati plafon, dalam batas toleransi."],
                default                => ['ok', 'Total budget masih dalam plafon.'],
            };

            return [
                'status'  => $status,
                'message' => $message,
                'ratio'   => $ratio,
                'total'   => FormatAngkaJadiMataUang::asArray($total),
                'plafon'  => FormatAngkaJadiMataUang::asArray($plafon),
                'limit'   => FormatAngkaJadiMataUang::asArray($stretchLimit),
                'kelebihan' => FormatAngkaJadiMataUang::asArray($kelebihan),
            ];
        }, 10080);
    }
}
