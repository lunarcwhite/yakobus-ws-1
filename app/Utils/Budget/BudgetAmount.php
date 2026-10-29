<?php

namespace App\Utils\Budget;

/** Keep source precision; round only when formatting the final monetary value. */
final class BudgetAmount
{
    public static function sum(iterable $amounts): float
    {
        $sum = 0.0;
        $correction = 0.0;
        foreach ($amounts as $amount) {
            if (! is_numeric($amount) || ! is_finite((float) $amount)) {
                throw new \DomainException('Nominal anggaran harus berupa angka finite.');
            }
            $value = (float) $amount;
            $next = $sum + $value;
            $correction += abs($sum) >= abs($value) ? ($sum - $next) + $value : ($value - $next) + $sum;
            $sum = $next;
        }

        return $sum + $correction;
    }
}
