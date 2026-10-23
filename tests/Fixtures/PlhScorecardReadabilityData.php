<?php

namespace Tests\Fixtures;

final class PlhScorecardReadabilityData
{
    public const NAME = 'Program Pendampingan dan Pengembangan Kompetensi Peserta Didik Lintas Unit Sepanjang Tahun Pelajaran';
    public const UNIT = 'UNITABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    public static function cases(): array
    {
        $item = [
            'nama' => self::NAME, 'unit' => self::UNIT, 'pic' => 'Penanggung Jawab Program Pengembangan Kompetensi Lintas Unit',
            'url' => '/admin/program-kerjas/10', 'unit_url' => '/admin/organizations/1',
            'proker' => self::NAME, 'proker_url' => '/admin/program-kerjas/10',
            'status_color' => 'success', 'status_label' => 'Disetujui', 'created_at' => '23 Okt 2026',
            'tanggal' => '23 Okt 2026', 'jadwal_kegiatan' => '23 Oktober 2026',
            'total_anggaran' => 'Rp 12.500.000', 'frekuensi' => 'Sekali',
            'tanggal_color' => 'gray', 'tanggal_tooltip' => 'Jadwal kegiatan',
            'jadwal' => '23 Oktober 2026', 'nominal' => 'Rp 12.500.000', 'bulan' => 'Oktober',
        ];

        return [
            'total_project' => ['items' => [$item]],
            'approval_ed' => ['items' => [$item]],
            'approval_ku' => ['items' => [$item]],
            'budget_pelaksanaan' => ['categories' => [[
                'name' => self::NAME, 'perencanaan' => 'Rp 12.500.000', 'persiapan' => 'Rp 10.000.000',
                'pelaporan' => 'Rp 7.500.000', 'pct' => 75, 'sisa' => 'Rp 5.000.000',
            ]]],
            'perencanaan_selesai' => ['items' => [$item]],
            'budget_pelaporan' => ['monthly' => [[
                'name' => 'Oktober', 'is_current' => true, 'perencanaan' => 'Rp 12.500.000',
                'persiapan' => 'Rp 10.000.000', 'pelaporan' => 'Rp 7.500.000', 'pct_rencana' => 60, 'pct_cair' => 75,
            ]]],
            'capaian_outcome' => ['items' => [$item + ['indikator_count' => 4, 'pct' => 75, 'color' => 'success']]],
            'approval_keuangan_pencairan' => ['key' => 'approval_keuangan', 'pencairan' => [$item]],
            'approval_keuangan_honor' => ['key' => 'approval_keuangan', 'honor' => [$item]],
        ];
    }
}
