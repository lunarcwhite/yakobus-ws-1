<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanEfektif;
use App\Models\ProgramKerja;
use App\Utils\Penjadwalan\AcademicCalendar;
use App\Utils\Penjadwalan\JpCalculator;
use App\Utils\ScheduleConflict\ConflictMatrixEngine;
use App\Utils\Scorecard\PenjadwalanScorecardDetailHelper;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PenjadwalanStatsOverview extends BaseWidget implements HasActions, HasForms
{
    use HasPageShield;
    use InteractsWithPageFilters;
    use InteractsWithActions;
    use InteractsWithForms;

    protected static ?int $sort = 0;

    protected ?string $pollingInterval = null;

    protected string $view = 'filament.widgets.penjadwalan.penjadwalan-stats-overview';

    public function viewPenjadwalanDetailAction(): Action
    {
        return Action::make('viewPenjadwalanDetail')
            ->modalHeading(fn(array $arguments) => $arguments['heading'] ?? 'Rincian Scorecard Penjadwalan')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(function (array $arguments) {
                $key = $arguments['key'] ?? '';
                $data = PenjadwalanScorecardDetailHelper::getDetailData($key, $this->filters);
                return view('filament.widgets.penjadwalan.penjadwalan-scorecard-detail-modal', [
                    'key'  => $key,
                    'data' => $data,
                ]);
            });
    }

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $jpCalc = app(JpCalculator::class);
        $calendar = app(AcademicCalendar::class);

        $orgId = $this->filters['organization_id'] ?? $this->filters['id_organization'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        $kelasQuery = Kelas::query()->with('jenjang');
        if ($orgId !== null) {
            $kelasQuery->where('id_organization', $orgId);
        } elseif ($user && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN'])) {
            $orgIds = $user->organizationIds();
            if (!empty($orgIds)) {
                $kelasQuery->whereIn('id_organization', $orgIds);
            } else {
                $kelasQuery->whereRaw('1 = 0');
            }
        }

        $kelasList = $kelasQuery->get();
        $totalKelas = $kelasList->count();

        $totalHariEfektifSum = 0;
        $totalSupplyJp = 0.0;
        $totalKbmJp = 0.0;
        $totalDemandJp = 0.0;

        foreach ($kelasList as $kelas) {
            $totalHariEfektifSum += $jpCalc->calcHariEfektifSekolah($kelas->id);
            $totalSupplyJp += (float) $jpCalc->hitungJpSupplyPerKelas($kelas->id);
            $totalDemandJp += (float) $jpCalc->hitungJpDemandPerKelas($kelas->id);

            $kbmData = $jpCalc->hitungJpPembelajaranPerKelas($kelas->id);
            $totalKbmJp += (float) ($kbmData['totalJp'] ?? 0);
        }

        $avgHariEfektif = $totalKelas > 0 ? (int) round($totalHariEfektifSum / $totalKelas) : 0;
        $selisihJp = $totalSupplyJp - $totalDemandJp;

        // Distribusi Program Kerja Prioritas
        $prokerQuery = ProgramKerja::query()
            ->join('kategori_outcomes', 'program_kerja.id_kategori_outcome', '=', 'kategori_outcomes.id')
            ->join('pj_categories', 'kategori_outcomes.id_pj_categories', '=', 'pj_categories.id');

        if ($tahunPelajaran) {
            $prokerQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
        }
        if ($orgId !== null) {
            $prokerQuery->where('program_kerja.id_organization', $orgId);
        } elseif ($user && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN'])) {
            $orgIds = $user->organizationIds();
            if (!empty($orgIds)) {
                $prokerQuery->whereIn('program_kerja.id_organization', $orgIds);
            } else {
                $prokerQuery->whereRaw('1 = 0');
            }
        }
        $totalEvents = $prokerQuery->count();

        // Deteksi Bentrok Lintas Unit via ConflictMatrixEngine
        $engine = app(ConflictMatrixEngine::class);
        if ($tahunPelajaran) {
            $engine->eventQueryModifier = function ($query) use ($tahunPelajaran) {
                $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->whereHas('programKerja', fn($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_tahun_pelajaran', $tahunPelajaran));
            };
        }

        $allUnits = Organization::yangPerluDitampilkan()->get();
        $rowUnits = $orgId
            ? $allUnits->where('id', $orgId)
            : ($user && $user->organizationId() && !$user->hasAnyRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN']) ? $allUnits->whereIn('id', $user->organizationIds()) : $allUnits);

        $matrix = $engine->buildMatrix($allUnits);
        $totalConflicts = 0;
        foreach ($rowUnits as $uA) {
            foreach ($allUnits as $uB) {
                if ($uA->id !== $uB->id) {
                    $totalConflicts += (int) ($matrix[$uA->id][$uB->id] ?? 0);
                }
            }
        }
        $displayConflicts = ($orgId === null && $user && $user->hasAnyRole(['SUPER_ADMIN', 'PLH'])) ? (int) ($totalConflicts / 2) : $totalConflicts;

        return [
            Stat::make('Hari Efektif Sekolah', number_format($avgHariEfektif, 0, ',', '.') . ' Hari')
                ->description('Rata-rata kalender efektif belajar')
                ->color('info')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewPenjadwalanDetail', { key: 'hari_efektif', heading: 'Rincian Hari Efektif & Kalender Akademik' })",
                    'title'     => 'Klik untuk melihat rincian hari kalender, libur nasional & yayasan',
                ]),

            Stat::make('Modal Waktu (Supply JP)', \App\Utils\Formater\FilamentNumberFormatter::formatDecimal($totalSupplyJp, decimalSeparator: ',', thousandsSeparator: '.') . ' JP')
                ->description('Total kapasitas jam pelajaran tersedia')
                ->color('success')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewPenjadwalanDetail', { key: 'jp_supply', heading: 'Rincian Modal Waktu (Supply JP)' })",
                    'title'     => 'Klik untuk melihat alokasi supply jam pelajaran per kelas',
                ]),

            Stat::make('JP Pembelajaran (KBM)', \App\Utils\Formater\FilamentNumberFormatter::formatDecimal($totalKbmJp, decimalSeparator: ',', thousandsSeparator: '.') . ' JP')
                ->description('Jam tatap muka kurikulum murni')
                ->color('primary')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewPenjadwalanDetail', { key: 'jp_kbm', heading: 'Rincian JP Pembelajaran (KBM)' })",
                    'title'     => 'Klik untuk melihat rincian jam pelajaran tatap muka per kelas',
                ]),

            Stat::make('Demand JP Kegiatan', \App\Utils\Formater\FilamentNumberFormatter::formatDecimal($totalDemandJp, decimalSeparator: ',', thousandsSeparator: '.') . ' JP')
                ->description('Kebutuhan P1 + beririsan P2–P4')
                ->color($totalDemandJp > $totalSupplyJp ? 'danger' : 'warning')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewPenjadwalanDetail', { key: 'jp_demand', heading: 'Rincian Kebutuhan Waktu (Demand JP)' })",
                    'title'     => 'Klik untuk melihat rincian kebutuhan waktu dan event penyerap JP terbesar',
                ]),

            Stat::make('Neraca Keseimbangan JP', ($selisihJp > 0 ? '+' : '') . \App\Utils\Formater\FilamentNumberFormatter::formatDecimal($selisihJp, decimalSeparator: ',', thousandsSeparator: '.') . ' JP')
                ->description($selisihJp >= 0 ? 'Surplus Waktu Belajar' : 'Defisit (Over-Demand)')
                ->color($selisihJp >= 0 ? 'success' : 'danger')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewPenjadwalanDetail', { key: 'jp_balance', heading: 'Neraca & Keseimbangan Waktu Belajar' })",
                    'title'     => 'Klik untuk melihat formula rekonsiliasi neraca waktu belajar per kelas',
                ]),

            Stat::make('Event Terjadwal (P1–P4)', $totalEvents . ' Project')
                ->description('Distribusi prioritas program kerja')
                ->color('info')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewPenjadwalanDetail', { key: 'prioritas_events', heading: 'Rincian Distribusi Prioritas Kegiatan' })",
                    'title'     => 'Klik untuk melihat klasifikasi prioritas kegiatan (P1 s/d P4)',
                ]),

            Stat::make('Potensi Konflik Jadwal', $displayConflicts . ' Konflik')
                ->description($displayConflicts > 0 ? 'Tabrakan jadwal terdeteksi' : 'Seluruh jadwal aman')
                ->color($displayConflicts > 0 ? 'danger' : 'success')
                ->extraAttributes([
                    'x-on:click' => "\$wire.mountAction('viewPenjadwalanDetail', { key: 'jadwal_bentrok', heading: 'Analisis Jadwal Beririsan' })",
                    'title'     => 'Klik untuk melihat analisis deteksi tabrakan waktu lintas unit',
                ]),
        ];
    }
}
