<?php

namespace App\Utils\Event;

use App\Models\TanggalPelaksanaanKegiatan;

class EventDeactivationHelper
{
    public static function canBeDeactivated(TanggalPelaksanaanKegiatan $event): bool
    {
        return !$event->pengajuanPencairanAnggaran()->exists();
    }
}
