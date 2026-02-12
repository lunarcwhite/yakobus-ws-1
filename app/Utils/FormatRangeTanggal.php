<?php

namespace App\Utils;

use Carbon\Carbon;

class FormatRangeTanggal
{
    public static function format($start, $end, $withTime = true): string
    {
        $s = Carbon::parse($start);
        $e = Carbon::parse($end);

        if ($s->isSameDay($e)) {
            if ($withTime) {
                return $s->translatedFormat('d F Y H:i');
            } else {
                return $s->translatedFormat('d F Y');
            }
        }

        if ($withTime) {
            return $s->translatedFormat('d F Y H:i') . ' s/d ' . $e->translatedFormat('d F Y H:i');
        } else {
            return $s->translatedFormat('d F Y') . ' s/d ' . $e->translatedFormat('d F Y');
        }
    }
}
