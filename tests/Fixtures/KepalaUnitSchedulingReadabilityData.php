<?php

namespace Tests\Fixtures;

final class KepalaUnitSchedulingReadabilityData
{
    public const UNIT = 'Unit Pendidikan dan Pengembangan Kompetensi Peserta Didik';
    public const HOLIDAY = 'REFERENSIABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function data(): array
    {
        return [
            'type' => 'jp_supply', 'title' => 'Rincian Kapasitas Jam Pelajaran',
            'class_breakdown' => [[
                'nama_kelas' => KepalaUnitKelasReadabilityComponent::NAME, 'unit' => self::UNIT,
                'hari_efektif' => 190, 'durasi_per_jp' => 35, 'jp_kbm' => 1200, 'jp_program' => 120, 'total_supply' => 1320,
            ]],
            'holidays' => [['nama' => self::HOLIDAY, 'jenis' => 'Hari Yayasan', 'badge_type' => 'warning', 'tanggal' => '23 Oktober 2026']],
        ];
    }

    public static function variants(): array
    {
        $event = [
            'nama_kegiatan' => self::HOLIDAY, 'program_kerja' => KepalaUnitKelasReadabilityComponent::NAME,
            'unit' => self::UNIT, 'prioritas' => 'P2', 'jadwal_display' => '23 Oktober 2026',
        ];

        return [
            ['type' => 'jp_demand', 'top_events' => [$event + ['target_kelas' => KepalaUnitKelasReadabilityComponent::NAME, 'demand_jp' => 120]]],
            ['type' => 'prioritas_events', 'recent_events' => [$event], 'priority_breakdown' => [[
                'priority' => 'P2', 'name' => self::HOLIDAY, 'color' => 'primary', 'count' => 3, 'percentage' => '100%',
            ]]],
            ['type' => 'jadwal_bentrok', 'conflict_pairs' => [[
                'unit_a' => self::UNIT, 'unit_b' => self::HOLIDAY, 'badge' => 'danger', 'severity' => 'Tinggi', 'total' => 3,
            ]]],
        ];
    }
}
