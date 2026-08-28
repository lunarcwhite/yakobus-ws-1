<?php

namespace App\Utils\Scorecard;

use App\Enums\StatusApproval;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Penjadwalan\AcademicCalendar;
use App\Utils\Penjadwalan\JpCalculator;
use App\Utils\ScheduleConflict\ConflictMatrixEngine;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class PenjadwalanScorecardDetailHelper
{
    /**
     * Entry point untuk mendapatkan data drill-down modal berdasarkan key scorecard.
     *
     * @param string $key Kunci metrik penjadwalan
     * @param array $filters Filter halaman (organization_id, tahun_pelajaran, dll)
     * @return array
     */
    public static function getDetailData(string $key, array $filters = []): array
    {
        return match ($key) {
            'hari_efektif'     => self::getHariEfektifDetail($filters),
            'jp_supply'        => self::getJpSupplyDetail($filters),
            'jp_kbm'           => self::getJpKbmDetail($filters),
            'jp_demand'        => self::getJpDemandDetail($filters),
            'jp_balance'       => self::getJpBalanceDetail($filters),
            'prioritas_events' => self::getPrioritasEventsDetail($filters),
            'jadwal_bentrok'   => self::getJadwalBentrokDetail($filters),
            default            => self::getFallbackDetail($key, $filters),
        };
    }

    /**
     * Resolves filtered Kelas query and authorized Organization IDs.
     */
    protected static function getScopedKelasQuery(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $user = auth()->user();
        $query = Kelas::query()->with(['organization', 'jenjang'])->orderBy('nama_kelas');

        $orgId = $filters['organization_id'] ?? $filters['id_organization'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        if ($orgId !== null) {
            $query->where('id_organization', $orgId);
        } elseif ($user && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN'])) {
            $orgIds = $user->organizationIds();
            if (!empty($orgIds)) {
                $query->whereIn('id_organization', $orgIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query;
    }

    /**
     * 1. Rincian Hari Efektif Sekolah & Kalender Akademik
     */
    protected static function getHariEfektifDetail(array $filters): array
    {
        $kelasList = self::getScopedKelasQuery($filters)->get();
        $calendar = app(AcademicCalendar::class);
        $jpCalc = app(JpCalculator::class);

        $totalKelas = $kelasList->count();
        $totalHariEfektifSum = 0;
        $totalHariKalenderSum = 0;
        $totalLiburNasionalSum = 0;
        $totalLiburYayasanSum = 0;

        $classBreakdown = [];

        foreach ($kelasList as $kelas) {
            [$minDate, $maxDate] = $calendar->getYearRange($kelas->id);
            $hariEfektif = $jpCalc->calcHariEfektifSekolah($kelas->id);
            $liburNasional = $calendar->countNationalHolidayDays($kelas->id, $minDate, $maxDate);
            $liburYayasan = $calendar->countFoundationHolidayDays($kelas->id, $minDate, $maxDate);

            $kalenderTotal = PenjadwalanEfektif::query()
                ->where('id_kelas', $kelas->id)
                ->whereHas('penjadwalanEfektifKelas', fn($q) => $q->where('status', 1))
                ->distinct('tanggal_mulai')
                ->count('tanggal_mulai');

            $totalHariEfektifSum += $hariEfektif;
            $totalHariKalenderSum += $kalenderTotal;
            $totalLiburNasionalSum += $liburNasional;
            $totalLiburYayasanSum += $liburYayasan;

            $classBreakdown[] = [
                'id'             => $kelas->id,
                'nama_kelas'     => $kelas->nama_kelas,
                'unit'           => $kelas->organization?->nama_organization ?? '-',
                'jenjang'        => $kelas->jenjang?->nama_jenjang ?? '-',
                'durasi_jp'      => $kelas->durasi_per_jp . ' Menit',
                'hari_kalender'  => $kalenderTotal,
                'libur_nasional' => $liburNasional,
                'libur_yayasan'  => $liburYayasan,
                'hari_efektif'   => $hariEfektif,
                'periode_range'  => ($minDate && $maxDate) ? Carbon::parse($minDate)->format('d M Y') . ' - ' . Carbon::parse($maxDate)->format('d M Y') : 'Belum Diatur',
            ];
        }

        $avgHariEfektif = $totalKelas > 0 ? (int) round($totalHariEfektifSum / $totalKelas) : 0;
        $avgHariKalender = $totalKelas > 0 ? (int) round($totalHariKalenderSum / $totalKelas) : 0;
        $avgLiburNasional = $totalKelas > 0 ? (int) round($totalLiburNasionalSum / $totalKelas) : 0;
        $avgLiburYayasan = $totalKelas > 0 ? (int) round($totalLiburYayasanSum / $totalKelas) : 0;

        // Daftar Hari Libur
        $liburNasionalList = PenjadwalanHariLibur::query()->orderBy('start_date')->get();
        $liburYayasanList = PenjadwalanHariPondasi::query()->orderBy('start_date')->get();

        $holidays = [];
        foreach ($liburNasionalList as $h) {
            $holidays[] = [
                'nama'       => $h->name ?? $h->keterangan ?? 'Libur Nasional',
                'jenis'      => 'Nasional',
                'badge_type' => 'danger',
                'tanggal'    => $h->start_date ? Carbon::parse($h->start_date)->format('d M Y') . ($h->end_date && $h->end_date !== $h->start_date ? ' s/d ' . Carbon::parse($h->end_date)->format('d M Y') : '') : '-',
            ];
        }
        foreach ($liburYayasanList as $h) {
            $holidays[] = [
                'nama'       => $h->name ?? $h->keterangan ?? 'Foundation Board Day',
                'jenis'      => 'Yayasan',
                'badge_type' => 'warning',
                'tanggal'    => $h->start_date ? Carbon::parse($h->start_date)->format('d M Y') . ($h->end_date && $h->end_date !== $h->start_date ? ' s/d ' . Carbon::parse($h->end_date)->format('d M Y') : '') : '-',
            ];
        }

        return [
            'type'        => 'hari_efektif',
            'title'       => 'Rincian Hari Efektif Sekolah & Kalender Akademik',
            'description' => 'Ringkasan distribusi hari kalender akademik efektif dan pengecualian hari libur.',
            'kpis'        => [
                [
                    'label' => 'Rata-rata Hari Efektif',
                    'value' => number_format($avgHariEfektif, 0, ',', '.') . ' Hari',
                    'color' => 'info',
                ],
                [
                    'label' => 'Rata-rata Hari Kalender',
                    'value' => number_format($avgHariKalender, 0, ',', '.') . ' Hari',
                    'color' => 'gray',
                ],
                [
                    'label' => 'Libur Nasional',
                    'value' => number_format($avgLiburNasional, 0, ',', '.') . ' Hari',
                    'color' => 'danger',
                ],
                [
                    'label' => 'Foundation Board Day',
                    'value' => number_format($avgLiburYayasan, 0, ',', '.') . ' Hari',
                    'color' => 'warning',
                ],
            ],
            'class_breakdown' => $classBreakdown,
            'holidays'        => $holidays,
        ];
    }

    /**
     * 2. Rincian Modal Waktu (Supply JP)
     */
    protected static function getJpSupplyDetail(array $filters): array
    {
        $kelasList = self::getScopedKelasQuery($filters)->get();
        $jpCalc = app(JpCalculator::class);

        $totalSupplyJp = 0.0;
        $classBreakdown = [];

        foreach ($kelasList as $kelas) {
            $supply = (float) $jpCalc->hitungJpSupplyPerKelas($kelas->id);
            $totalSupplyJp += $supply;

            $hariEfektif = $jpCalc->calcHariEfektifSekolah($kelas->id);
            $kbmData = $jpCalc->hitungJpPembelajaranPerKelas($kelas->id);
            $kbmJp = (float) ($kbmData['totalJp'] ?? 0);
            $programJp = max(0.0, $supply - $kbmJp);

            $classBreakdown[] = [
                'id'            => $kelas->id,
                'nama_kelas'    => $kelas->nama_kelas,
                'unit'          => $kelas->organization?->nama_organization ?? '-',
                'jenjang'       => $kelas->jenjang?->nama_jenjang ?? '-',
                'hari_efektif'  => $hariEfektif . ' Hari',
                'durasi_per_jp' => $kelas->durasi_per_jp . ' Menit',
                'jp_kbm'        => number_format($kbmJp, 1, ',', '.') . ' JP',
                'jp_program'    => number_format($programJp, 1, ',', '.') . ' JP',
                'total_supply'  => number_format($supply, 1, ',', '.') . ' JP',
                'supply_raw'    => $supply,
            ];
        }

        $totalKelas = $kelasList->count();
        $avgSupply = $totalKelas > 0 ? $totalSupplyJp / $totalKelas : 0.0;

        return [
            'type'        => 'jp_supply',
            'title'       => 'Rincian Modal Waktu (Supply JP)',
            'description' => 'Kapasitas total jam pelajaran efektif yang tersedia untuk kegiatan belajar mengajar dan program kerja terstruktur.',
            'kpis'        => [
                [
                    'label' => 'Total Modal JP (Supply)',
                    'value' => number_format($totalSupplyJp, 1, ',', '.') . ' JP',
                    'color' => 'success',
                ],
                [
                    'label' => 'Rata-rata per Kelas',
                    'value' => number_format($avgSupply, 1, ',', '.') . ' JP',
                    'color' => 'info',
                ],
                [
                    'label' => 'Total Kelas Terdaftar',
                    'value' => $totalKelas . ' Kelas',
                    'color' => 'primary',
                ],
            ],
            'class_breakdown' => $classBreakdown,
        ];
    }

    /**
     * 3. Rincian JP Pembelajaran (KBM Tatap Muka)
     */
    protected static function getJpKbmDetail(array $filters): array
    {
        $kelasList = self::getScopedKelasQuery($filters)->get();
        $jpCalc = app(JpCalculator::class);

        $totalKbmJp = 0.0;
        $classBreakdown = [];

        foreach ($kelasList as $kelas) {
            $kbmData = $jpCalc->hitungJpPembelajaranPerKelas($kelas->id);
            $kbmJp = (float) ($kbmData['totalJp'] ?? 0);
            $hariEfektif = (int) ($kbmData['hariEfektif'] ?? $jpCalc->calcHariEfektifSekolah($kelas->id));
            $totalKbmJp += $kbmJp;

            $avgJpPerHari = $hariEfektif > 0 ? ($kbmJp / $hariEfektif) : 0.0;
            $avgJpPerMinggu = $avgJpPerHari * 5; // Standar 5 hari sekolah

            $classBreakdown[] = [
                'id'               => $kelas->id,
                'nama_kelas'       => $kelas->nama_kelas,
                'unit'             => $kelas->organization?->nama_organization ?? '-',
                'jenjang'          => $kelas->jenjang?->nama_jenjang ?? '-',
                'hari_efektif'     => $hariEfektif . ' Hari',
                'durasi_per_jp'    => $kelas->durasi_per_jp . ' Menit',
                'total_jp_kbm'     => number_format($kbmJp, 1, ',', '.') . ' JP',
                'avg_jp_per_hari'  => number_format($avgJpPerHari, 1, ',', '.') . ' JP/Hari',
                'avg_jp_per_minggu'=> number_format($avgJpPerMinggu, 1, ',', '.') . ' JP/Minggu',
                'kbm_raw'          => $kbmJp,
            ];
        }

        $totalKelas = $kelasList->count();
        $avgKbm = $totalKelas > 0 ? $totalKbmJp / $totalKelas : 0.0;

        return [
            'type'        => 'jp_kbm',
            'title'       => 'Rincian JP Pembelajaran (KBM Tatap Muka)',
            'description' => 'Total alokasi jam pelajaran tatap muka kurikulum murni untuk Kegiatan Belajar Mengajar reguler.',
            'kpis'        => [
                [
                    'label' => 'Total JP Pembelajaran (KBM)',
                    'value' => number_format($totalKbmJp, 1, ',', '.') . ' JP',
                    'color' => 'primary',
                ],
                [
                    'label' => 'Rata-rata JP KBM per Kelas',
                    'value' => number_format($avgKbm, 1, ',', '.') . ' JP',
                    'color' => 'info',
                ],
                [
                    'label' => 'Total Kelas',
                    'value' => $totalKelas . ' Kelas',
                    'color' => 'gray',
                ],
            ],
            'class_breakdown' => $classBreakdown,
        ];
    }

    /**
     * 4. Rincian Kebutuhan Waktu (Demand JP Kegiatan)
     */
    protected static function getJpDemandDetail(array $filters): array
    {
        $kelasList = self::getScopedKelasQuery($filters)->get();
        $jpCalc = app(JpCalculator::class);

        $totalDemandJp = 0.0;
        $classBreakdown = [];

        foreach ($kelasList as $kelas) {
            $supply = (float) $jpCalc->hitungJpSupplyPerKelas($kelas->id);
            $demand = (float) $jpCalc->hitungJpDemandPerKelas($kelas->id);
            $totalDemandJp += $demand;

            $gap = $supply - $demand;

            $classBreakdown[] = [
                'id'            => $kelas->id,
                'nama_kelas'    => $kelas->nama_kelas,
                'unit'          => $kelas->organization?->nama_organization ?? '-',
                'jenjang'       => $kelas->jenjang?->nama_jenjang ?? '-',
                'supply_jp'     => number_format($supply, 1, ',', '.') . ' JP',
                'demand_jp'     => number_format($demand, 1, ',', '.') . ' JP',
                'bentrok_jp'    => number_format(max(0.0, $demand - $supply), 1, ',', '.') . ' JP',
                'status'        => $gap >= 0 ? 'Tercukupi' : 'Over-Demand',
                'badge_color'   => $gap >= 0 ? 'success' : 'danger',
                'demand_raw'    => $demand,
            ];
        }

        // Top Demand Events
        $studentJenjangIds = $kelasList->pluck('id_jenjang')->filter()->unique()->toArray();
        $topEvents = [];

        if (!empty($studentJenjangIds)) {
            $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;
            $eventsQuery = TanggalPelaksanaanKegiatan::query()
                ->where('is_active', 1)
                ->doesntHave('excludeFromCalculateJp')
                ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', '!=', 1));

            if ($tahunPelajaran) {
                $eventsQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->whereHas('programKerja', fn($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_tahun_pelajaran', $tahunPelajaran));
            }

            $events = $eventsQuery
                ->with(['programKerja.organization', 'sasaranPeserta', 'programKerja.kategoriOutcome.penjadwalanKategori'])
                ->get();

            foreach ($events as $event) {
                $eventClasses = $kelasList->filter(fn($k) => $event->sasaranPeserta->contains('id_jenjang', $k->id_jenjang));
                $maxJp = 0.0;
                $targetClassNames = [];

                foreach ($eventClasses as $k) {
                    $totalMenit = $jpCalc->hitungTotalMenitEvent($event);
                    $jpDemand = $k->durasi_per_jp > 0 ? ($totalMenit / $k->durasi_per_jp) : 0.0;
                    if ($jpDemand > $maxJp) {
                        $maxJp = $jpDemand;
                    }
                    $targetClassNames[] = $k->nama_kelas;
                }

                if ($maxJp > 0) {
                    $priorityObj = $event->programKerja?->kategoriOutcome?->penjadwalanKategori;
                    $topEvents[] = [
                        'id'             => $event->id,
                        'nama_kegiatan'  => $event->nama_kegiatan ?? 'Unnamed Event',
                        'program_kerja'  => $event->programKerja?->nama_program_kerja ?? '-',
                        'unit'           => $event->programKerja?->organization?->nama_organization ?? '-',
                        'prioritas'      => $priorityObj ? 'P' . $priorityObj->priority . ' (' . $priorityObj->name . ')' : 'P2-P4',
                        'target_kelas'   => !empty($targetClassNames) ? implode(', ', $targetClassNames) : '-',
                        'demand_jp'      => number_format($maxJp, 1, ',', '.') . ' JP',
                        'demand_raw'     => $maxJp,
                        'jadwal_display' => DisplayJadwalPelaksanaan::fetch($event)[0] ?? '-',
                    ];
                }
            }

            usort($topEvents, fn($a, $b) => $b['demand_raw'] <=> $a['demand_raw']);
            $topEvents = array_slice($topEvents, 0, 10);
        }

        $totalKelas = $kelasList->count();
        $avgDemand = $totalKelas > 0 ? $totalDemandJp / $totalKelas : 0.0;

        return [
            'type'        => 'jp_demand',
            'title'       => 'Rincian Kebutuhan Waktu (Demand JP Kegiatan)',
            'description' => 'Akumulasi jam pelajaran yang dibutuhkan untuk pelaksanaan program inti P1 ditambah bentrokan waktu dari program pendukung (P2–P4).',
            'kpis'        => [
                [
                    'label' => 'Total Demand JP',
                    'value' => number_format($totalDemandJp, 1, ',', '.') . ' JP',
                    'color' => 'warning',
                ],
                [
                    'label' => 'Rata-rata Demand per Kelas',
                    'value' => number_format($avgDemand, 1, ',', '.') . ' JP',
                    'color' => 'info',
                ],
                [
                    'label' => 'Total Event Teranalisis',
                    'value' => count($topEvents) . ' Event',
                    'color' => 'primary',
                ],
            ],
            'class_breakdown' => $classBreakdown,
            'top_events'      => $topEvents,
        ];
    }

    /**
     * 5. Rincian Neraca & Keseimbangan Waktu Belajar (Surplus/Defisit)
     */
    protected static function getJpBalanceDetail(array $filters): array
    {
        $kelasList = self::getScopedKelasQuery($filters)->get();
        $jpCalc = app(JpCalculator::class);

        $totalSupplySum = 0.0;
        $totalDemandSum = 0.0;
        $classBreakdown = [];

        foreach ($kelasList as $kelas) {
            $supply = (float) $jpCalc->hitungJpSupplyPerKelas($kelas->id);
            $demand = (float) $jpCalc->hitungJpDemandPerKelas($kelas->id);
            $selisih = $supply - $demand;

            $totalSupplySum += $supply;
            $totalDemandSum += $demand;

            $utilisasi = $supply > 0 ? min(150.0, ($demand / $supply) * 100) : 0.0;

            if ($selisih > 0) {
                $status = 'Surplus';
                $badgeColor = 'success';
                $rekomendasi = 'Kapasitas waktu memadai. Tersedia sisa jam belajar fleksibel.';
            } elseif ($selisih < 0) {
                $status = 'Defisit';
                $badgeColor = 'danger';
                $rekomendasi = 'Kapasitas over-demand. Perlu relokasi waktu kegiatan pendukung.';
            } else {
                $status = 'Seimbang';
                $badgeColor = 'info';
                $rekomendasi = 'Alokasi waktu optimal dan seimbang.';
            }

            $classBreakdown[] = [
                'id'          => $kelas->id,
                'nama_kelas'  => $kelas->nama_kelas,
                'unit'        => $kelas->organization?->nama_organization ?? '-',
                'supply_jp'   => number_format($supply, 1, ',', '.') . ' JP',
                'demand_jp'   => number_format($demand, 1, ',', '.') . ' JP',
                'selisih_jp'  => ($selisih >= 0 ? '+' : '') . number_format($selisih, 1, ',', '.') . ' JP',
                'status'      => $status,
                'badge_color' => $badgeColor,
                'utilisasi'   => number_format($utilisasi, 1, ',', '.') . '%',
                'rekomendasi' => $rekomendasi,
            ];
        }

        $totalBalance = $totalSupplySum - $totalDemandSum;
        $avgUtilisasi = $totalSupplySum > 0 ? ($totalDemandSum / $totalSupplySum) * 100 : 0.0;

        return [
            'type'        => 'jp_balance',
            'title'       => 'Neraca & Keseimbangan Waktu Belajar (Surplus / Defisit)',
            'description' => 'Rekonsiliasi perbandingan ketersediaan modal jam pelajaran (Supply) terhadap total kebutuhan waktu kegiatan (Demand).',
            'formula'     => [
                'supply'     => number_format($totalSupplySum, 1, ',', '.') . ' JP',
                'demand'     => number_format($totalDemandSum, 1, ',', '.') . ' JP',
                'balance'    => ($totalBalance >= 0 ? '+' : '') . number_format($totalBalance, 1, ',', '.') . ' JP',
                'status'     => $totalBalance >= 0 ? 'SURPLUS' : 'DEFISIT',
                'status_cls' => $totalBalance >= 0 ? 'success' : 'danger',
            ],
            'kpis'        => [
                [
                    'label' => 'Neraca Keseimbangan JP',
                    'value' => ($totalBalance >= 0 ? '+' : '') . number_format($totalBalance, 1, ',', '.') . ' JP',
                    'color' => $totalBalance >= 0 ? 'success' : 'danger',
                ],
                [
                    'label' => 'Total Modal Supply',
                    'value' => number_format($totalSupplySum, 1, ',', '.') . ' JP',
                    'color' => 'info',
                ],
                [
                    'label' => 'Total Demand Kegiatan',
                    'value' => number_format($totalDemandSum, 1, ',', '.') . ' JP',
                    'color' => 'warning',
                ],
                [
                    'label' => 'Rata-rata Utilisasi Waktu',
                    'value' => number_format($avgUtilisasi, 1, ',', '.') . '%',
                    'color' => $avgUtilisasi > 100 ? 'danger' : 'success',
                ],
            ],
            'class_breakdown' => $classBreakdown,
        ];
    }

    /**
     * 6. Rincian Distribusi Prioritas Kegiatan (P1–P4)
     */
    protected static function getPrioritasEventsDetail(array $filters): array
    {
        $user = auth()->user();
        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;
        $orgId = $filters['organization_id'] ?? $filters['id_organization'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $query = ProgramKerja::query()
            ->join('kategori_outcomes', 'program_kerja.id_kategori_outcome', '=', 'kategori_outcomes.id')
            ->join('pj_categories', 'kategori_outcomes.id_pj_categories', '=', 'pj_categories.id')
            ->selectRaw('pj_categories.priority, pj_categories.name, count(*) as total')
            ->groupBy('pj_categories.priority', 'pj_categories.name')
            ->orderBy('pj_categories.priority');

        if ($tahunPelajaran) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                  ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
        }

        if ($orgId !== null) {
            $query->where('program_kerja.id_organization', $orgId);
        } elseif ($user && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN'])) {
            $orgIds = $user->organizationIds();
            if (!empty($orgIds)) {
                $query->whereIn('program_kerja.id_organization', $orgIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $priorityResults = $query->get();
        $totalEvents = $priorityResults->sum('total');

        $priorityBreakdown = [];
        foreach ($priorityResults as $row) {
            $percentage = $totalEvents > 0 ? ($row->total / $totalEvents) * 100 : 0;
            $color = match ((int) $row->priority) {
                1 => 'primary',
                2 => 'success',
                3 => 'warning',
                default => 'gray',
            };

            $priorityBreakdown[] = [
                'priority'   => 'P' . $row->priority,
                'name'       => $row->name,
                'count'      => $row->total . ' Project',
                'percentage' => number_format($percentage, 1, ',', '.') . '%',
                'color'      => $color,
            ];
        }

        // Recent Active Events
        $eventsQuery = TanggalPelaksanaanKegiatan::query()
            ->where('is_active', 1)
            ->with(['programKerja.organization', 'programKerja.kategoriOutcome.penjadwalanKategori'])
            ->orderByDesc('tanggal_mulai_kegiatan')
            ->limit(10);

        if ($tahunPelajaran) {
            $eventsQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('programKerja', fn($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_tahun_pelajaran', $tahunPelajaran));
        }
        if ($orgId !== null) {
            $eventsQuery->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId));
        }

        $recentEvents = [];
        foreach ($eventsQuery->get() as $ev) {
            $pObj = $ev->programKerja?->kategoriOutcome?->penjadwalanKategori;
            $recentEvents[] = [
                'id'             => $ev->id,
                'nama_kegiatan'  => $ev->nama_kegiatan ?? 'Unnamed Event',
                'program_kerja'  => $ev->programKerja?->nama_program_kerja ?? '-',
                'unit'           => $ev->programKerja?->organization?->nama_organization ?? '-',
                'prioritas'      => $pObj ? 'P' . $pObj->priority . ' - ' . $pObj->name : 'P1',
                'jadwal_display' => DisplayJadwalPelaksanaan::fetch($ev)[0] ?? '-',
            ];
        }

        return [
            'type'        => 'prioritas_events',
            'title'       => 'Rincian Distribusi Prioritas Kegiatan (P1–P4)',
            'description' => 'Klasifikasi program kerja dan event berdasarkan tingkat prioritas penjadwalan akademik.',
            'kpis'        => [
                [
                    'label' => 'Total Event Terjadwal',
                    'value' => $totalEvents . ' Kegiatan',
                    'color' => 'info',
                ],
                [
                    'label' => 'P1 (Program Inti Wajib)',
                    'value' => ($priorityResults->firstWhere('priority', 1)?->total ?? 0) . ' Project',
                    'color' => 'primary',
                ],
                [
                    'label' => 'P2 (Program Pendukung)',
                    'value' => ($priorityResults->firstWhere('priority', 2)?->total ?? 0) . ' Project',
                    'color' => 'success',
                ],
                [
                    'label' => 'P3 & P4 (Pilihan & Eksternal)',
                    'value' => ($priorityResults->whereIn('priority', [3, 4])->sum('total')) . ' Project',
                    'color' => 'warning',
                ],
            ],
            'priority_breakdown' => $priorityBreakdown,
            'recent_events'      => $recentEvents,
        ];
    }

    /**
     * 7. Rincian Deteksi Konflik & Bentrok Jadwal Lintas Unit
     */
    protected static function getJadwalBentrokDetail(array $filters): array
    {
        $user = auth()->user();
        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;
        $orgId = $filters['organization_id'] ?? $filters['id_organization'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $engine = app(ConflictMatrixEngine::class);

        if ($tahunPelajaran) {
            $engine->eventQueryModifier = function ($query) use ($tahunPelajaran) {
                $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->whereHas('programKerja', function ($q) use ($tahunPelajaran) {
                        $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                          ->where('id_tahun_pelajaran', $tahunPelajaran);
                    });
            };
        }

        $allUnits = Organization::yangPerluDitampilkan()->get();
        $rowUnits = $orgId
            ? $allUnits->where('id', $orgId)
            : ($user && $user->organizationId() && !$user->hasAnyRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN']) ? $allUnits->whereIn('id', $user->organizationIds()) : $allUnits);

        $matrix = $engine->buildMatrix($allUnits);

        $totalConflicts = 0;
        $conflictPairs = [];

        foreach ($rowUnits as $uA) {
            foreach ($allUnits as $uB) {
                if ($uA->id === $uB->id) {
                    continue;
                }

                $cnt = (int) ($matrix[$uA->id][$uB->id] ?? 0);
                if ($cnt > 0) {
                    $totalConflicts += $cnt;
                    // Hindari duplikasi pasangan jika user melihat semua unit
                    $pairKey = min($uA->id, $uB->id) . '-' . max($uA->id, $uB->id);
                    if (!isset($conflictPairs[$pairKey])) {
                        $conflictPairs[$pairKey] = [
                            'unit_a'   => $uA->nama_organization,
                            'unit_b'   => $uB->nama_organization,
                            'total'    => $cnt,
                            'severity' => $cnt >= 5 ? 'Tinggi' : ($cnt >= 2 ? 'Sedang' : 'Rendah'),
                            'badge'    => $cnt >= 5 ? 'danger' : ($cnt >= 2 ? 'warning' : 'info'),
                        ];
                    }
                }
            }
        }

        $uniquePairs = array_values($conflictPairs);
        // Bagi 2 total duplicate jika melihat seluruh unit
        $displayTotalConflicts = ($orgId === null && $user && $user->hasAnyRole(['SUPER_ADMIN', 'PLH'])) ? (int) ($totalConflicts / 2) : $totalConflicts;

        return [
            'type'        => 'jadwal_bentrok',
            'title'       => 'Analisis Deteksi Konflik & Bentrok Jadwal Lintas Unit',
            'description' => 'Pemantauan potensi tabrakan jadwal, waktu overlap, atau penggunaan sumber daya lintas jenjang dan unit kerja.',
            'kpis'        => [
                [
                    'label' => 'Total Potensi Konflik',
                    'value' => $displayTotalConflicts . ' Konflik',
                    'color' => $displayTotalConflicts > 0 ? 'danger' : 'success',
                ],
                [
                    'label' => 'Pasangan Unit Terdampak',
                    'value' => count($uniquePairs) . ' Pasangan',
                    'color' => count($uniquePairs) > 0 ? 'warning' : 'info',
                ],
                [
                    'label' => 'Status Risiko',
                    'value' => $displayTotalConflicts > 5 ? 'Tinggi (Perlu Revisi)' : ($displayTotalConflicts > 0 ? 'Perhatian' : 'Aman (Tanpa Konflik)'),
                    'color' => $displayTotalConflicts > 5 ? 'danger' : ($displayTotalConflicts > 0 ? 'warning' : 'success'),
                ],
            ],
            'conflict_pairs' => $uniquePairs,
        ];
    }

    /**
     * Fallback structure untuk kunci yang tidak terdaftar.
     */
    protected static function getFallbackDetail(string $key, array $filters): array
    {
        return [
            'type'        => 'unknown',
            'title'       => 'Informasi Metrik Penjadwalan',
            'description' => "Rincian untuk kunci '{$key}' sedang disiapkan.",
            'kpis'        => [
                [
                    'label' => 'Status',
                    'value' => 'Data Siap',
                    'color' => 'gray',
                ],
            ],
        ];
    }
}
