<?php

namespace App\Filament\Helpers;

use App\Utils\Budget\BudgetItemCounter;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Illuminate\Support\HtmlString;

class CountJumlahItemAnggaranProjectTooltipHelper
{
    /**
     * Tooltip untuk jumlah kategori, jumlah item, customized rate + detail kategori.
     */
    public static function make(int $idProgramKerja, ?bool $noGap = false)
    {
        if (! $idProgramKerja) {
            return false;
        }

        $result = app(BudgetItemCounter::class)->count($idProgramKerja);

        $cfg = [
            'icon' => '📊',
        ];

        /**
         * -------------------------------------
         * Tambahan: detail kategori + item
         * -------------------------------------
         */
        $kategoriDetailText = '';

        if (! empty($result['kategoriGrouped'])) {

            foreach ($result['kategoriGrouped'] as $kategori) {

                // Tambahkan nama kategori
                $kategoriDetailText .= "- {$kategori['nama_kategori_item_anggaran']} (Total : ".FormatAngkaJadiMataUang::rupiah($kategori['total_budget_kategori']).")\n";

                // Tambahkan item di bawah kategori
                foreach ($kategori['items'] as $item) {

                    if ($item['is_customized_rate']) {
                        $kategoriDetailText .=
                            "   • {$item['nama_item_anggaran']} : ".FormatAngkaJadiMataUang::rupiah($item['total_budget_line'])."\n".
                            "       (Customized rate! Standar rate: {$item['standar_rate']} | Perubahan: {$item['persentase_perubahan']})\n";
                    } else {
                        $kategoriDetailText .=
                            "   • {$item['nama_item_anggaran']} : ".FormatAngkaJadiMataUang::rupiah($item['total_budget_line'])."\n";
                    }
                }

                $kategoriDetailText .= "\n"; // spasi antar kategori
            }
        }

        // Tooltip utama tetap seperti sebelumnya + kategori detail
        $detail =
            "Jumlah budget category: {$result['jumlahKategoriItemAnggaran']} | ".
            "Jumlah budget item: {$result['jumlahItemAnggaran']} | ".
            "Jumlah customized rate: {$result['jumlahCustomizedRate']}\n\n".
            "Detail:\n".
            $kategoriDetailText;

        return self::returnHtml($detail, $cfg, $noGap);

    }

    public static function returnHtml($detail, $cfg, $noGap)
    {
        // if you want the icon have no gap
        if ($noGap) {
            return new HtmlString("
                            <span
                                title=\"{$detail}\"
                                style=\"
                                    display:inline-flex;
                                    align-items:center;
                                    padding:1px, 8px, 1px, 8px;
                                    font-size:12px;
                                    font-weight:700;
                                    cursor:help;
                                \"
                            >
                                <span style='font-size:12px;'>{$cfg['icon']}</span>
                            </span>
                        ");
        }

        return new HtmlString("
            <span
                title=\"{$detail}\"
                style=\"
                    display:inline-flex;
                    align-items:center;
                    gap:6px;
                    padding:2px 8px;
                    font-size:12px;
                    font-weight:700;
                    cursor:help;
                \"
            >
                <span style='font-size:12px;'>{$cfg['icon']}</span>
            </span>
        ");
    }
}
