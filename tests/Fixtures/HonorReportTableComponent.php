<?php

namespace Tests\Fixtures;

use Filament\Pages\Page;
use Filament\Schemas\Schema;

/** Renders production report templates without external API or database calls. */
class HonorReportTableComponent extends Page
{
    public bool $hasFetched = true;

    public ?array $summary = null;

    public ?array $submissionStatus = null;

    public string $bulan = '10';

    public string $tahun = '2026';

    public array $laporanData = [];

    public function mount(string $reportView): void
    {
        $this->view = $reportView;
        $this->laporanData = [[
            'unit' => 'Unit Contoh',
            'nama_kelas' => 'Kelas Contoh',
            'bina_prestasi' => 'Kegiatan Contoh',
            'bina_prestasi_non_akademik' => 'Kegiatan Contoh',
            'nama_pm' => 'Kegiatan Contoh',
            'ekstrakurikuler' => 'Kegiatan Contoh',
            'guru_aktor_pendukung' => 'Pengajar Contoh',
            'link_absensi' => 'https://example.com/absensi',
            'detail_pertemuan' => [['tanggal' => '2026-10-01', 'link_absensi' => 'https://example.com/absensi']],
        ]];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function getFee(array $row): float
    {
        return 1000;
    }

    public function getEkskurLokal(mixed ...$arguments): array
    {
        return ['fee_pertemuan' => 1000];
    }

    public function hitungTotalFee(array $row): float
    {
        return 1000;
    }
}
