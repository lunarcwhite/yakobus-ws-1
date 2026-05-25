<?php

namespace App\Utils\Budget;

class BudgetCalculation
{
    /**
     * Hitung total satu budgetLine.
     */
    public static function calculateLine(array $line): float
    {
        $harga = (float)($line['harga_satuan'] ?? 0);
        $q1 = (float)($line['q1_kuantitas'] ?? 0);
        $q2 = (float)($line['q2_frekuensi'] ?? 1);
        $q3 = (float)($line['q3_volume'] ?? 1);

        return $harga * $q1 * $q2 * $q3;
    }

    /**
     * Hitung total seluruh line dalam satu item.
     */
    public static function calculateItem(array $item): float
    {
        $total = 0;

        foreach ($item['budgetLine'] ?? [] as $line) {
            $total += self::calculateLine($line);
        }

        return $total;
    }

    /**
     * Hitung total seluruh item dalam satu kategori.
     */
    public static function calculateCategory(array $category): float
    {
        $total = 0;

        foreach ($category['items'] ?? [] as $item) {
            $total += self::calculateItem($item);
        }

        return $total;
    }

    /**
     * Hitung total seluruh kategori dalam satu event.
     */
    public static function calculateEvent(array $event): float
    {
        $total = 0;

        foreach ($event['budgetCategory'] ?? [] as $category) {
            $total += self::calculateCategory($category);
        }

        return $total;
    }

    /**
     * Hitung grand total dari semua event.
     */
    public static function calculateGrandTotal(array $events): float
    {
        $total = 0;

        foreach ($events as $event) {
            $total += self::calculateEvent($event);
        }

        return $total;
    }
}
