<?php

namespace App\Utils;

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Utils\FormatAngkaJadiMataUang;
use App\Utils\QueryUtils;

class UnitBudgetPlafonGuard
{
    public static function check(int $organizationId, ?int $tahun = null, float $stretchPercent = 5.0): array
    {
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

        $total = QueryUtils::getGrandTotalOwnerUnit([
            'organization_id' => $organizationId,
            'tahun' => $tahun,
            'status_approval' => array_map(fn($s) => $s->value, StatusApproval::canCalculateAnggaran()),
        ]);

        $stretchLimit = $plafon * (1 + ($stretchPercent / 100));
        $ratio = $total / $plafon;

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
        ];
    }
}

// public static function check(
//         int $organizationId,
//         ?int $tahun = null,
//         float $stretchPercent = 5.0
//     ): array {
//         $org = Organization::find($organizationId);

//         $plafon = (float) ($org?->anggaran_organization ?? 0);

//         // Kalau plafon belum diset (0/null), anggap tidak dibatasi (atau kamu bisa block)
//         if ($plafon <= 0) {
//             return [
//                 'status' => 'no_limit',
//                 'message' => 'Plafon /division belum ditetapkan.',
//                 'plafon' => FormatAngkaJadiMataUang::asArray($plafon),
//                 'total' => FormatAngkaJadiMataUang::asArray(0),
//                 'limit' => FormatAngkaJadiMataUang::asArray(0),
//                 'ratio' => 0,
//             ];
//         }

//         $total = QueryUtils::getGrandTotalOwnerUnit([
//             'organization_id' => $organizationId,
//             'tahun' => $tahun,
//             'status_approval' => array_map(fn($s) => $s->value, StatusApproval::canCalculateAnggaran()),
//         ]);

//         $stretchLimit = $plafon * (1 + ($stretchPercent / 100));
//         $ratio = $plafon > 0 ? ($total / $plafon) : 0;

//         // status keputusan
//         if ($total > $stretchLimit) {
//             $status = 'blocked';
//             $message = "Total budget unit/division melebihi plafon +{$stretchPercent}% (stretching limit).";
//         } elseif ($total > $plafon) {
//             $status = 'warning';
//             $message = "Total budget unit/division melewati plafon, tapi masih dalam batas stretching (+{$stretchPercent}%).";
//         } else {
//             $status = 'ok';
//             $message = 'Total budget unit/division masih dalam plafon.';
//         }

//         return [
//             'status' => $status,
//             'message' => $message,
//             'ratio' => $ratio,

//             // mentah + rupiah siap pakai UI
//             'total' => FormatAngkaJadiMataUang::asArray($total),
//             'plafon' => FormatAngkaJadiMataUang::asArray($plafon),
//             'limit' => FormatAngkaJadiMataUang::asArray($stretchLimit),
//         ];
//     }
