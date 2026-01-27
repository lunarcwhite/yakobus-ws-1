<?php

namespace App\Utils;

use App\Enums\StatusApproval;
use App\Models\ItemAnggaran;
use App\Models\Organization;
use App\Utils\FormatAngkaJadiMataUang;
use App\Utils\QueryUtils;

class UnitBudgetPlafonGuard
{
    public static function check(int $idItemAnggaran, float $rate, float $stretchPercent = 20.0)
    {
        $idItemAnggaran = ItemAnggaran::find($idItemAnggaran);

        $standarRate = (float) $idItemAnggaran->budget_item_anggaran;

        // 2. Logika jika plafon belum diatur
        if ($standarRate <= 0) {
            return [
                'status' => 'no_limit',
                'message' => 'Plafon organisasi belum ditetapkan.',
                'plafon' => FormatAngkaJadiMataUang::asArray(0),
                'total' => FormatAngkaJadiMataUang::asArray(0),
                'limit' => FormatAngkaJadiMataUang::asArray(0),
                'ratio' => 0,
            ];
        }
    }
}
