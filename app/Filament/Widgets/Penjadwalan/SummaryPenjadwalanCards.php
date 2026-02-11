<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Traits\HasKelasFilter;
use App\Traits\UpdatesChartOnFilterChange;
use App\Utils\JpCalculator;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SummaryPenjadwalanCards extends StatsOverviewWidget
{
    use HasFiltersSchema;
    use HasKelasFilter;
    use UpdatesChartOnFilterChange;

    protected function getColumns(): int
    {
        return 3;
    }

    public function filters(): array
    {
        return [
            'kelas_id' => $this->getDefaultKelasId(),
        ];
    }

    public function filtersSchema(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kelas_id')
                ->label('Kelas')
                ->options(fn() => $this->getKelasOptions())
                ->default(fn() => (string) ($this->getDefaultKelasId() ?? ''))
                ->live(),
        ]);
    }

    // StatsOverviewWidget tidak pakai updateOptions(), jadi kita refresh
    public function updatedFilters(): void
    {
        $this->dispatch('$refresh');
    }

    protected function getStats(): array
    {
        $orgId = $this->getOrgId();

        // butuh jamIstirahat agar JpCalculator bisa hitung durasi bersih
        $kelas = $this->getSelectedKelas(with: ['jamIstirahat']);

        if (! $kelas) {
            return $this->emptyStats();
        }

        $calc = app(JpCalculator::class)->calcAll($orgId, $kelas);

        $hariEfektif = (int) ($calc['kalkulasi']['hari_efektif'] ?? 0);

        // spreadsheet: basis 5 hari / minggu
        $targetMinggu = $hariEfektif / 5;
        $aktualMinggu = $targetMinggu; // sementara sama dulu

        $jumlahJpPerMinggu = (int) ($kelas->jumlah_jp_per_minggu ?? 0);
        $durasiPerJp = max(1, (int) ($kelas->durasi_per_jp ?? 1));

        // Target JP: target minggu * JP per minggu (model)
        $targetJp = $targetMinggu * $jumlahJpPerMinggu;

        // Aktual JP: pakai hasil kalkulasi JP total pembelajaran dari JpCalculator
        $aktualJp = (float) ($calc['kalkulasi']['jp_total_pembelajaran'] ?? 0.0);

        // Menit KBM
        $targetMenit = $targetJp * $durasiPerJp;
        $aktualMenit = $aktualJp * $durasiPerJp;

        return [
            Stat::make('Target Minggu Efektif', number_format($targetMinggu, 2, ',', '.')),
            Stat::make('Aktual Minggu Efektif', number_format($aktualMinggu, 2, ',', '.')),
            Stat::make('Total Target JP', number_format((float) $targetJp, 0, ',', '.')),
            Stat::make('Total Aktual JP', number_format((float) $aktualJp, 0, ',', '.')),
            Stat::make('Target Waktu KBM (Menit)', number_format((float) $targetMenit, 0, ',', '.')),
            Stat::make('Aktual Waktu KBM (Menit)', number_format((float) $aktualMenit, 0, ',', '.')),
        ];
    }

    private function emptyStats(): array
    {
        return [
            Stat::make('Target Minggu Efektif', '-'),
            Stat::make('Aktual Minggu Efektif', '-'),
            Stat::make('Total Target JP', '-'),
            Stat::make('Total Aktual JP', '-'),
            Stat::make('Target Waktu KBM (Menit)', '-'),
            Stat::make('Aktual Waktu KBM (Menit)', '-'),
        ];
    }
}
