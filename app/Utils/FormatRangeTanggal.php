<?php

namespace App\Utils;

use Carbon\Carbon;

class FormatRangeTanggal
{
    public static function format($start, $end): string
    {
        $s = Carbon::parse($start);
        $e = Carbon::parse($end);

        if ($s->isSameDay($e)) {
            return $s->translatedFormat('d F Y H:i');
        }

        return $s->translatedFormat('d F Y H:i') . ' s/d ' . $e->translatedFormat('d F Y H:i');
    }
}
