<?php

namespace App\Utils\Formater;

use Carbon\Carbon;

class FormatRangeTanggal
{
    public static function format($start, $end, $withTime = true): string
    {
        $s = Carbon::parse($start);
        $e = Carbon::parse($end);

        if ($s->isSameDay($e)) {
            if ($withTime) {
                return $s->isoFormat('D MMM YYYY H:i');
            } else {
                return $s->isoFormat('D MMM YYYY');
            }
        }

        if ($withTime) {
            return $s->isoFormat('D MMM YYYY') . ' s/d ' . $e->isoFormat('D MMM YYYY');
        } else {
            return $s->isoFormat('D MMM YYYY') . ' s/d ' . $e->isoFormat('D MMM YYYY');
        }
    }
}
