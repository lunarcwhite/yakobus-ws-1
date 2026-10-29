<?php

namespace Tests\Fixtures;

use App\Filament\Pages\ScheduleConflict\ConflictDetailPage;

/** Original conflict page and links, with a fixed in-memory conflict result. */
class KepalaUnitConflictReadabilityPage extends ConflictDetailPage
{
    public function getConflicts()
    {
        return [[
            'tanggal' => '23 Oktober 2026', 'id_program_kerja_a' => 10, 'id_program_kerja_b' => 20,
            'event_a' => KepalaUnitKelasReadabilityComponent::NAME,
            'event_b' => KepalaUnitSchedulingReadabilityData::HOLIDAY,
            'unit_a' => KepalaUnitSchedulingReadabilityData::UNIT, 'unit_b' => 'Unit Pendidikan Lain',
            'peserta' => 'Peserta Didik Pendidikan Menengah Lintas Unit dan Jenjang',
        ]];
    }
}
