<?php

namespace App\Utils\Scorecard;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RealisasiAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Budget\BudgetStat;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Formater\ProgramKerjaPicPicker;

class BudgetScorecardDetailHelper
{
    /**
     * Helper aman untuk menghasilkan URL tanpa melempar exception bila route tidak terdefinisi/gagal.
     */
    public static function safeUrl(\Closure $callback): ?string
    {
        try {
            return $callback();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * URL Cetak Rekap Honor yang membawa konteks unit dan status yang sama dengan
     * metrik honor pada Scorecard Budget.
     */
    public static function honorPrintUrl(?int $organizationId = null, string $status = 'approved_finance'): ?string
    {
        return self::safeUrl(fn () => route('honor.cetak-rekap', [
            'format' => 'per-kegiatan',
            'organization' => filled($organizationId) ? $organizationId : 'all',
            'bulan' => 'all',
            'status' => $status,
            'in_out' => 'all',
            'source' => 'all',
        ]));
    }

    public static function getDetailData(string $key, array $filters = []): array
    {
        $currentFilter = $filters['budget_filter'] ?? 'exclude_all';
        $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);

        $orgId = BudgetPhaseCalculator::resolveOrganizationId($filters['organization_id'] ?? null);
        $onlyApprovedPlh = (bool) ($filters['only_approved_plh'] ?? true);
        $statusApproval = $onlyApprovedPlh ? StatusApproval::DIAPPROVE_PLH->value : null;
        $strictPlanning = (bool) ($filters['strict_planning'] ?? false);
        $approvedPreparation = (bool) ($filters['approved_preparation'] ?? true);
        $approvedReporting = (bool) ($filters['approved_reporting'] ?? true);
        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;
        if (blank($tahunPelajaran) || $tahunPelajaran === 'all') {
            $tahunPelajaran = null;
        }
        $onlyBudgeted = (bool) ($filters['only_budgeted'] ?? true);
        $selisihBudget = (bool) ($filters['selisih_budget'] ?? false);

        // Fetch phases breakdown per category
        $phaseLines = BudgetStat::getBudgetPhases([
            'only_budgeted' => $onlyBudgeted,
            'selisih_budget' => $selisihBudget,
            'organization_id' => $orgId,
            'tahun_pelajaran' => $tahunPelajaran,
            'status_approval' => $statusApproval,
            'strict_planning' => $strictPlanning,
            'approved_preparation' => $approvedPreparation,
            'approved_reporting' => $approvedReporting,
            'exclude_bos' => $exclusions['exclude_bos'],
            'exclude_investasi' => $exclusions['exclude_investasi'],
            'only_bos' => $exclusions['only_bos'] ?? false,
            'only_investasi' => $exclusions['only_investasi'] ?? false,
        ]);

        $phases = $phaseLines->groupBy('category')->map(fn ($lines, $name) => [
            'name' => $name,
            'desain' => $lines->sum('desain'),
            'perencanaan' => $lines->sum('perencanaan'),
            'persiapan' => $lines->sum('persiapan'),
            'pelaporan' => $lines->sum('pelaporan'),
        ])->values();

        $totalDesain = (float) $phases->sum('desain');
        $totalRencana = (float) $phases->sum('perencanaan');
        $totalPersiapan = (float) $phases->sum('persiapan');
        $totalPelaporan = (float) $phases->sum('pelaporan');

        // Preparation mencakup semua pengajuan selain ditolak; Reporting mengikuti approval aktif.
        $totalHonorSubmissions = in_array($key, ['preparation', 'reporting'], true) ? BudgetStat::getHonorSubmissionsTotal([
            'only_budgeted' => $onlyBudgeted,
            'selisih_budget' => $selisihBudget,
            'organization_id' => $orgId,
            'tahun_pelajaran' => $tahunPelajaran,
            'status_approval' => $statusApproval,
            'strict_planning' => $strictPlanning,
            'approved_preparation' => $approvedPreparation,
            'approved_reporting' => $key === 'preparation' ? false : $approvedReporting,
            'exclude_bos' => $exclusions['exclude_bos'],
            'exclude_investasi' => $exclusions['exclude_investasi'],
            'only_bos' => $exclusions['only_bos'] ?? false,
            'only_investasi' => $exclusions['only_investasi'] ?? false,
        ]) : null;

        // Base event query with tenant access control & filters
        $eventQuery = TanggalPelaksanaanKegiatan::query()
            ->leftJoin('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
            ->whereNull('program_kerja.deleted_at')
            ->select('tanggal_pelaksanaan_kegiatan.*');

        if ($tahunPelajaran) {
            $eventQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
        }

        if ($orgId) {
            $eventQuery->where('program_kerja.id_organization', $orgId);
        }
        if (filled($statusApproval)) {
            $eventQuery->where('program_kerja.status_approval', $statusApproval);
        }

        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        BudgetPhaseCalculator::applyFilters($eventQuery, $exclusions['exclude_bos'], $exclusions['exclude_investasi'], $onlyBudgeted, $exclusions['only_bos'] ?? false, $exclusions['only_investasi'] ?? false, $selisihBudget, $strictPlanning);

        $eventIds = (clone $eventQuery)->pluck('tanggal_pelaksanaan_kegiatan.id')->toArray();
        $cashInStats = BudgetPhaseCalculator::getTotalCashInForEvents($eventIds);
        $defisitStats = BudgetPhaseCalculator::getTotalDefisitForEvents($eventIds);

        $totalCashIn = $cashInStats['total'];
        $totalDefisit = $defisitStats['total'];
        $danaKeluarBersih = max(0.0, $totalPersiapan - $totalCashIn + $totalDefisit);
        $sisa = max(0.0, $totalRencana - $danaKeluarBersih);

        $honorStatus = $key === 'preparation' || ! $approvedReporting ? 'not_rejected_finance' : 'approved_finance';
        $honorPrintUrl = self::honorPrintUrl($orgId, $honorStatus);

        $buildPdfUrl = function (?string $phase = null) use ($orgId, $tahunPelajaran, $currentFilter, $statusApproval, $strictPlanning, $approvedPreparation, $approvedReporting, $onlyBudgeted, $selisihBudget) {
            $params = [];
            if (filled($phase)) {
                $params['budget_phase'] = $phase;
            }
            if (filled($orgId) && $orgId !== 'all') {
                $params['organization'] = $orgId;
            }
            if (filled($tahunPelajaran)) {
                $params['tahun_ajaran'] = $tahunPelajaran;
            }
            if (filled($currentFilter)) {
                $params['budget_filter'] = $currentFilter;
            }
            if (filled($statusApproval)) {
                $params['status_approval'] = $statusApproval;
            } else {
                $params['status_approval'] = 'all';
            }
            if ($strictPlanning) {
                $params['strict_planning'] = 1;
            }
            if (! $approvedPreparation) {
                $params['approved_preparation'] = 0;
            }
            if (! $approvedReporting) {
                $params['approved_reporting'] = 0;
            }
            $params['only_budgeted'] = $onlyBudgeted ? 1 : 0;
            $params['selisih_budget'] = $selisihBudget ? 1 : 0;

            return route('program-kerja.cetak-rekap', $params);
        };

        $unitsRaw = self::getUnitsBreakdown(
            $exclusions,
            $strictPlanning,
            $approvedPreparation,
            $approvedReporting,
            $orgId,
            $statusApproval,
            $tahunPelajaran,
            $onlyBudgeted,
            $selisihBudget
        );

        $detail = match ($key) {
            'design' => self::getDetailDesign($phases, $totalDesain, $totalRencana, $unitsRaw, $eventQuery, $exclusions, $buildPdfUrl),
            'planning' => self::getDetailPlanning($phases, $totalRencana, $totalPersiapan, $totalDesain, $unitsRaw, $eventQuery, $exclusions, $strictPlanning, $buildPdfUrl),
            'preparation' => self::getDetailPreparation($phases, $totalPersiapan, $totalRencana, $unitsRaw, $eventIds, $exclusions, $buildPdfUrl, $totalHonorSubmissions, $honorPrintUrl),
            'reporting' => self::getDetailReporting($phases, $totalPelaporan, $totalPersiapan, $unitsRaw, $eventIds, $buildPdfUrl, $totalHonorSubmissions, $honorPrintUrl),
            'cash_in' => self::getDetailCashIn($cashInStats, $unitsRaw, $eventIds),
            'defisit' => self::getDetailDefisit($defisitStats, $unitsRaw, $eventIds),
            'sisa' => self::getDetailSisa($phases, $totalRencana, $totalPersiapan, $totalCashIn, $totalDefisit, $danaKeluarBersih, $sisa, $unitsRaw, $buildPdfUrl),
            default => [
                'key' => 'unknown',
                'title' => 'Rincian Budget Scorecard',
                'subtitle' => 'Tidak ada data detail untuk metrik ini.',
                'badge' => 'N/A',
                'badge_color' => 'gray',
                'summary' => [],
                'categories' => [],
                'units' => [],
                'items' => [],
                'cta_url' => null,
                'cta_label' => null,
                'secondary_cta_url' => null,
                'secondary_cta_label' => null,
            ],
        };

        $phaseColumn = match ($key) {
            'design' => 'desain',
            'planning' => 'perencanaan',
            'preparation' => 'persiapan',
            'reporting' => 'pelaporan',
            default => null,
        };
        $honorDescription = $approvedReporting ? 'Pengajuan Honor (Approved Finance)' : 'Pengajuan Honor (selain ditolak Finance)';
        if ($key === 'preparation') {
            $payments = BudgetPhaseCalculator::getRecordedDisbursements($eventQuery, $exclusions['exclude_bos'], $exclusions['only_bos'] ?? false);
            $detail['payments'] = $payments;
            $detail['summary'][] = ['label' => 'Cash Sudah Diambil (Non-Honor)', 'value' => FormatAngkaJadiMataUang::rupiah($payments['cash_taken']), 'color' => 'info'];
            $detail['summary'][] = ['label' => 'Sudah Ditransfer (Catatan Finance, Non-Honor)', 'value' => FormatAngkaJadiMataUang::rupiah($payments['transfer_recorded']), 'color' => 'success'];
            $detail['subtitle'] = 'Cash mengikuti proporsi pengambilan dana; non-Cash mengikuti rincian pengajuan '.($approvedPreparation ? 'Approved Finance' : 'sesuai filter aktif').'. Honor memakai total pengajuan selain ditolak Finance, termasuk yang belum disetujui; bukan realisasi nota. Serapan Pencairan = Preparation / Planning × 100%; di atas 100% berarti Preparation melebihi Planning.';
            $detail['subtitle'] .= ' Angka total bukan total pembayaran selesai. Cash diambil dan sudah ditransfer hanya operasional Approved Finance sesuai filter unit, tahun dan sumber dana. Transfer memakai catatan tanggal pembayaran Finance, tanpa syarat unggah bukti. Pengajuan honor tidak termasuk kedua angka pembayaran.';
            $detail['summary'][2]['label'] = 'Pengajuan Honor (selain ditolak Finance)';
            $detail['secondary_cta_label'] = 'Buka Rekap Honor (selain ditolak Finance)';
        } elseif ($key === 'reporting') {
            $detail['subtitle'] = 'Realisasi LPJ '.($approvedReporting ? 'yang disetujui Finance' : 'sesuai filter aktif').' ditambah total '.$honorDescription.'; honor bukan realisasi nota. Rasio Reporting / Preparation × 100% membandingkan nominal, bukan jumlah LPJ selesai. Di atas 100% berarti nominal Reporting melebihi Preparation.';
            $detail['summary'][2]['label'] = $honorDescription;
            $detail['secondary_cta_label'] = $approvedReporting ? 'Buka Rekap Honor (Approved Finance)' : 'Buka Rekap Honor (selain ditolak Finance)';
        }
        if ($phaseColumn !== null) {
            $events = (clone $eventQuery)->with(['programKerja' => fn ($query) => $query
                ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->with('organization')])->get()->keyBy('id');
            $detail['sources'] = $phaseLines
                ->groupBy(fn ($line) => isset($line['event_id'])
                    ? 'event:'.$line['event_id']
                    : $line['source_kind'].':'.$line['month_num'])
                ->map(function ($lines) use ($phaseColumn, $events, $honorPrintUrl) {
                    $line = $lines->first();
                    $amount = (float) $lines->sum($phaseColumn);
                    if (isset($line['event_id'])) {
                        $event = $events->get($line['event_id']);
                        if ($event === null) {
                            throw new \DomainException('Event sumber angka tidak tersedia dalam cakupan rincian.');
                        }

                        return [
                            'name' => $event->nama_kegiatan,
                            'project' => $event->programKerja?->nama_program_kerja,
                            'unit' => $event->programKerja?->organization?->nama_organization,
                            'amount' => $amount,
                            'url' => self::safeUrl(fn () => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl($phaseColumn === 'persiapan' ? 'view-pencairan' : 'view', ['record' => $event->id])),
                        ];
                    }

                    return [
                        'name' => $line['source_label'],
                        'project' => null,
                        'unit' => null,
                        'amount' => $amount,
                        'url' => $honorPrintUrl,
                    ];
                })
                ->filter(fn ($source) => $source['amount'] != 0)
                ->values()->all();
            $detail['sources_total'] = (float) $phaseLines->sum($phaseColumn);
            $detail['sources_rounding'] = round(round($detail['sources_total'], 2)
                - collect($detail['sources'])->sum(fn ($source) => round($source['amount'], 2)), 2);
        }

        if (in_array($key, ['cash_in', 'defisit'], true)) {
            $detail['sources'] = array_map(fn ($item) => [
                'name' => $item['nama'].' #'.$item['id'],
                'project' => $item['proker'],
                'unit' => $item['unit'],
                'amount' => $item['nominal_val'],
                'url' => $item['url'],
            ], $detail['items']);
            $detail['sources_total'] = $key === 'cash_in' ? $totalCashIn : $totalDefisit;
            $detail['sources_rounding'] = round(round($detail['sources_total'], 2)
                - collect($detail['sources'])->sum(fn ($source) => round($source['amount'], 2)), 2);
        }

        if (in_array($key, ['design', 'planning'], true)) {
            $detail['budget_reconciliation'] = \App\Utils\Budget\BudgetReconciliation::fromLines($phaseLines);
        }

        return $detail;
    }

    public static function getUnitsBreakdown(
        array $exclusions,
        bool $strictPlanning,
        bool $approvedPreparation,
        bool $approvedReporting,
        int|string|null $orgId = null,
        ?string $statusApproval = null,
        int|string|null $tahunPelajaran = null,
        bool $onlyBudgeted = true,
        bool $selisihBudget = false
    ): \Illuminate\Support\Collection {
        if ($orgId === 'all' || blank($orgId)) {
            $orgId = null;
        } elseif (is_numeric($orgId)) {
            $orgId = (int) $orgId;
        } else {
            $orgId = null;
        }

        if (blank($tahunPelajaran) || $tahunPelajaran === 'all') {
            $tahunPelajaran = null;
        }

        $excludeBos = $exclusions['exclude_bos'];
        $excludeInvestasi = $exclusions['exclude_investasi'];
        $onlyBos = $exclusions['only_bos'] ?? false;
        $onlyInvestasi = $exclusions['only_investasi'] ?? false;

        $query = TanggalPelaksanaanKegiatan::query()
            ->join('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
            ->join('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->whereNull('program_kerja.deleted_at')
            ->select([
                'tanggal_pelaksanaan_kegiatan.id',
                'program_kerja.id_organization',
                'organization.nama_organization',
            ]);

        if ($tahunPelajaran) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
        }

        if ($orgId) {
            $query->where('program_kerja.id_organization', $orgId);
        }
        if (filled($statusApproval)) {
            $query->where('program_kerja.status_approval', $statusApproval);
        }

        QueryUtils::applyAccessControl($query, 'programKerja');
        BudgetPhaseCalculator::applyFilters($query, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi, $selisihBudget, $strictPlanning);

        $events = $query
            ->addSelect([
                'budget_desain' => BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos, $onlyBos),
                'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos),
                'budget_persiapan' => BudgetPhaseCalculator::getPersiapanBudgetSubquery($excludeBos, $onlyBos, $approvedPreparation),
                'budget_realisasi' => BudgetPhaseCalculator::getRealisasiBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
                'budget_honor_preparation' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos, false),
                'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos, $approvedReporting),
            ])
            ->get();

        $grouped = $events->groupBy('nama_organization');
        $cashFlow = BudgetPhaseCalculator::getCashFlowBreakdownByEvent($events->pluck('id')->all());

        $extraHonorsByUnit = BudgetStat::getNonEventHonorBudgetPhasesPerUnit([
            'status_approval' => $statusApproval,
            'only_budgeted' => $onlyBudgeted,
            'selisih_budget' => $selisihBudget,
            'strict_planning' => $strictPlanning,
            'organization_id' => $orgId,
            'tahun_pelajaran' => $tahunPelajaran,
            'approved_reporting' => $approvedReporting,
            'exclude_bos' => $excludeBos,
            'exclude_investasi' => $excludeInvestasi,
            'only_bos' => $onlyBos,
            'only_investasi' => $onlyInvestasi,
        ]);

        $extraPreparationHonorsByUnit = BudgetStat::getNonEventHonorBudgetPhasesPerUnit([
            'status_approval' => $statusApproval,
            'only_budgeted' => $onlyBudgeted,
            'selisih_budget' => $selisihBudget,
            'strict_planning' => $strictPlanning,
            'organization_id' => $orgId,
            'tahun_pelajaran' => $tahunPelajaran,
            'approved_reporting' => false,
            'exclude_bos' => $excludeBos,
            'exclude_investasi' => $excludeInvestasi,
            'only_bos' => $onlyBos,
            'only_investasi' => $onlyInvestasi,
        ]);
        $allOrgNames = $grouped->keys()->merge($extraPreparationHonorsByUnit->keys())->unique();

        $unitRows = collect();

        foreach ($allOrgNames as $orgName) {
            $orgEvents = $grouped->get($orgName, collect());
            $extraHonor = (float) ($extraHonorsByUnit[$orgName] ?? 0);

            $desainVal = (float) $orgEvents->sum('budget_desain');
            $perencanaanVal = (float) $orgEvents->sum('budget_perencanaan');
            $persiapanVal = (float) $orgEvents->sum('budget_persiapan') + (float) $orgEvents->sum('budget_honor_preparation') + (float) ($extraPreparationHonorsByUnit[$orgName] ?? 0);
            $pelaporanVal = (float) $orgEvents->sum('budget_honor') + (float) $orgEvents->sum('budget_realisasi') + $extraHonor;

            $orgEventIds = $orgEvents->pluck('id')->filter()->unique()->toArray();

            $cashRows = $cashFlow['cash_in']->only($orgEventIds);
            $defisitRows = $cashFlow['defisit']->only($orgEventIds);
            $cashInTotal = (float) $cashRows->sum('total');
            $cashInCash = (float) $cashRows->sum('cash');
            $cashInTransfer = (float) $cashRows->sum('transfer');
            $defisitTotal = (float) $defisitRows->sum('total');
            $defisitCash = (float) $defisitRows->sum('cash');
            $defisitTransfer = (float) $defisitRows->sum('transfer');
            $cashInCount = (int) $cashRows->sum('count');
            $defisitCount = (int) $defisitRows->sum('count');

            $danaKeluarBersih = max(0.0, $persiapanVal - $cashInTotal + $defisitTotal);
            $sisaBudget = max(0.0, $perencanaanVal - $danaKeluarBersih);
            $sisaPlafon = max(0.0, $perencanaanVal - $persiapanVal);

            if (
                $desainVal == 0 && $perencanaanVal == 0 && $persiapanVal == 0 &&
                $pelaporanVal == 0 && $cashInTotal == 0 && $defisitTotal == 0
            ) {
                continue;
            }

            $unitRows->push([
                'unit' => $orgName,
                'desain' => $desainVal,
                'perencanaan' => $perencanaanVal,
                'persiapan' => $persiapanVal,
                'pelaporan' => $pelaporanVal,
                'cash_in' => $cashInTotal,
                'cash_in_cash' => $cashInCash,
                'cash_in_transfer' => $cashInTransfer,
                'cash_in_count' => $cashInCount,
                'defisit' => $defisitTotal,
                'defisit_cash' => $defisitCash,
                'defisit_transfer' => $defisitTransfer,
                'defisit_count' => $defisitCount,
                'keluar_bersih' => $danaKeluarBersih,
                'sisa_budget' => $sisaBudget,
                'sisa_plafon' => $sisaPlafon,
            ]);
        }

        return $unitRows;
    }

    protected static function getDetailDesign($phases, float $totalDesain, float $totalRencana, $unitsRaw, $eventQuery, array $exclusions, \Closure $buildPdfUrl): array
    {
        $selisih = $totalDesain - $totalRencana;
        $totalEvents = (clone $eventQuery)->count();

        // Breakdown per unit
        $units = $unitsRaw->map(function ($row) use ($totalDesain) {
            $desain = (float) $row['desain'];
            $plan = (float) $row['perencanaan'];
            $sel = $desain - $plan;
            $pct = $totalDesain > 0 ? round(($desain / $totalDesain) * 100, 1) : 0.0;
            $unitName = $row['unit'];
            $url = self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $unitName]));

            return [
                'unit' => $unitName,
                'desain' => FormatAngkaJadiMataUang::rupiah($desain),
                'desain_val' => $desain,
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($plan),
                'perencanaan_val' => $plan,
                'selisih' => ($sel >= 0 ? '+' : '').FormatAngkaJadiMataUang::rupiah($sel),
                'selisih_val' => $sel,
                'selisih_color' => $sel > 0 ? 'warning' : ($sel < 0 ? 'info' : 'gray'),
                'pct' => $pct,
                'url' => $url,
            ];
        })->filter(fn ($u) => $u['desain_val'] > 0 || $u['perencanaan_val'] > 0)->sortByDesc('desain_val')->values()->all();

        // Breakdown per category
        $categories = $phases->map(function ($cat) use ($totalDesain) {
            $desain = (float) ($cat['desain'] ?? 0);
            $rencana = (float) ($cat['perencanaan'] ?? 0);
            $sel = $desain - $rencana;
            $pct = $totalDesain > 0 ? round(($desain / $totalDesain) * 100, 1) : 0.0;

            return [
                'name' => $cat['name'] ?? 'Lainnya',
                'desain' => FormatAngkaJadiMataUang::rupiah($desain),
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($rencana),
                'selisih' => ($sel >= 0 ? '+' : '').FormatAngkaJadiMataUang::rupiah($sel),
                'selisih_color' => $sel > 0 ? 'warning' : ($sel < 0 ? 'info' : 'gray'),
                'pct' => $pct,
            ];
        })->filter(fn ($c) => $c['pct'] > 0 || $c['desain'] !== 'Rp 0')->values()->all();

        // Items breakdown with clickable URLs
        $events = (clone $eventQuery)
            ->with(['programKerja.organization', 'programKerja.aktor.employee', 'programKerja.aktor.peran', 'biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject'])
            ->addSelect([
                'detail_design_budget' => BudgetPhaseCalculator::getDesignBudgetSubquery($exclusions['exclude_bos'], $exclusions['only_bos'] ?? false),
                'detail_planning_budget' => BudgetPhaseCalculator::getPlanningBudgetSubquery($exclusions['exclude_bos'], false, $exclusions['only_bos'] ?? false),
            ])
            ->get()
            ->map(function ($ev) {
                $desain = (float) $ev->detail_design_budget;
                $plan = (float) $ev->detail_planning_budget;
                $jadwalArr = DisplayJadwalPelaksanaan::fetch($ev);
                $evUrl = self::safeUrl(fn () => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id]));
                $prokerUrl = $ev->id_program_kerja ? self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $ev->id_program_kerja])) : null;
                $unitUrl = $ev->programKerja?->organization?->nama_organization ? self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                return [
                    'id' => $ev->id,
                    'nama' => $ev->nama_kegiatan,
                    'proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev->programKerja?->organization?->nama_organization ?? '-',
                    'pic' => ProgramKerjaPicPicker::get($ev->programKerja) ?? '-',
                    'jadwal' => ! empty($jadwalArr) ? implode('; ', array_slice($jadwalArr, 0, 2)) : '-',
                    'jadwal_color' => DisplayJadwalPelaksanaan::getColor($ev),
                    'desain_val' => $desain,
                    'desain' => FormatAngkaJadiMataUang::rupiah($desain),
                    'planning' => FormatAngkaJadiMataUang::rupiah($plan),
                    'url' => $evUrl ?? $prokerUrl,
                    'event_url' => $evUrl,
                    'proker_url' => $prokerUrl,
                    'unit_url' => $unitUrl,
                ];
            })
            ->filter(fn ($e) => $e['desain_val'] > 0)
            ->sortByDesc('desain_val')
            ->take(10)
            ->values()
            ->all();

        return [
            'key' => 'design',
            'title' => 'Rincian Total Pengajuan Awal (Design)',
            'subtitle' => 'Alokasi anggaran awal yang diajukan unit sebelum melalui proses review dan penguncian perencanaan (Planning)',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalDesain),
            'badge_color' => 'info',
            'summary' => [
                ['label' => 'Total Pengajuan (Design)', 'value' => FormatAngkaJadiMataUang::rupiah($totalDesain), 'color' => 'info'],
                ['label' => 'Total Planning', 'value' => FormatAngkaJadiMataUang::rupiah($totalRencana), 'color' => 'primary'],
                ['label' => 'Selisih Design vs Planning', 'value' => ($selisih >= 0 ? '+' : '').FormatAngkaJadiMataUang::rupiah($selisih), 'color' => $selisih != 0 ? 'warning' : 'success'],
                ['label' => 'Jumlah Event Berbudget', 'value' => $totalEvents.' Event', 'color' => 'gray'],
            ],
            'categories' => $categories,
            'units' => $units,
            'items' => $events,
            'cta_url' => $buildPdfUrl('design'),
            'cta_label' => 'Cetak Dokumen Rekap Pengajuan Awal (Design) PDF',
        ];
    }

    protected static function getDetailPlanning($phases, float $totalRencana, float $totalPersiapan, float $totalDesain, $unitsRaw, $eventQuery, array $exclusions, bool $strictPlanning, \Closure $buildPdfUrl): array
    {
        $sisaAlokasi = max(0.0, $totalRencana - $totalPersiapan);
        $pctSerap = $totalRencana > 0 ? round(($totalPersiapan / $totalRencana) * 100, 1) : 0.0;
        $totalEvents = (clone $eventQuery)->count();

        // Breakdown per unit
        $units = $unitsRaw->map(function ($row) use ($totalRencana) {
            $plan = (float) $row['perencanaan'];
            $prep = (float) $row['persiapan'];
            $sisa = (float) $row['sisa_plafon'];
            $serapPct = $plan > 0 ? round(($prep / $plan) * 100, 1) : 0.0;
            $porsiPct = $totalRencana > 0 ? round(($plan / $totalRencana) * 100, 1) : 0.0;
            $unitName = $row['unit'];
            $url = self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $unitName]));

            return [
                'unit' => $unitName,
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($plan),
                'perencanaan_val' => $plan,
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'persiapan_val' => $prep,
                'sisa' => FormatAngkaJadiMataUang::rupiah($sisa),
                'sisa_val' => $sisa,
                'serap_pct' => $serapPct,
                'pct' => $serapPct,
                'porsi_pct' => $porsiPct,
                'url' => $url,
            ];
        })->filter(fn ($u) => $u['perencanaan_val'] > 0 || $u['persiapan_val'] > 0)->sortByDesc('perencanaan_val')->values()->all();

        // Breakdown per category
        $categories = $phases->map(function ($cat) use ($totalRencana) {
            $plan = (float) ($cat['perencanaan'] ?? 0);
            $prep = (float) ($cat['persiapan'] ?? 0);
            $pct = $totalRencana > 0 ? round(($plan / $totalRencana) * 100, 1) : 0.0;
            $serapPct = $plan > 0 ? round(($prep / $plan) * 100, 1) : 0.0;

            return [
                'name' => $cat['name'] ?? 'Lainnya',
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($plan),
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'porsi_pct' => $pct,
                'serap_pct' => $serapPct,
                'sisa' => FormatAngkaJadiMataUang::rupiah(max(0.0, $plan - $prep)),
            ];
        })->filter(fn ($c) => $c['porsi_pct'] > 0 || $c['perencanaan'] !== 'Rp 0')->values()->all();

        // Items breakdown with clickable URLs
        $events = (clone $eventQuery)
            ->with(['programKerja.organization', 'programKerja.aktor.employee', 'programKerja.aktor.peran', 'biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject'])
            ->addSelect([
                'detail_planning_budget' => BudgetPhaseCalculator::getPlanningBudgetSubquery($exclusions['exclude_bos'], $strictPlanning, $exclusions['only_bos'] ?? false),
                'detail_preparation_budget' => BudgetPhaseCalculator::getPersiapanBudgetSubquery($exclusions['exclude_bos'], $exclusions['only_bos'] ?? false, true),
                'detail_preparation_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($exclusions['exclude_bos'], $exclusions['only_bos'] ?? false, false),
            ])
            ->get()
            ->map(function ($ev) {
                $plan = (float) $ev->detail_planning_budget;
                $prep = (float) $ev->detail_preparation_budget + (float) $ev->detail_preparation_honor;
                $jadwalArr = DisplayJadwalPelaksanaan::fetch($ev);
                $evUrl = self::safeUrl(fn () => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id]));
                $prokerUrl = $ev->id_program_kerja ? self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $ev->id_program_kerja])) : null;
                $unitUrl = $ev->programKerja?->organization?->nama_organization ? self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                return [
                    'id' => $ev->id,
                    'nama' => $ev->nama_kegiatan,
                    'proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev->programKerja?->organization?->nama_organization ?? '-',
                    'pic' => ProgramKerjaPicPicker::get($ev->programKerja) ?? '-',
                    'jadwal' => ! empty($jadwalArr) ? implode('; ', array_slice($jadwalArr, 0, 2)) : '-',
                    'jadwal_color' => DisplayJadwalPelaksanaan::getColor($ev),
                    'planning_val' => $plan,
                    'planning' => FormatAngkaJadiMataUang::rupiah($plan),
                    'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                    'url' => $evUrl ?? $prokerUrl,
                    'event_url' => $evUrl,
                    'proker_url' => $prokerUrl,
                    'unit_url' => $unitUrl,
                ];
            })
            ->filter(fn ($e) => $e['planning_val'] > 0)
            ->sortByDesc('planning_val')
            ->take(10)
            ->values()
            ->all();

        return [
            'key' => 'planning',
            'title' => 'Rincian Total Rencana Budget (Planning)',
            'subtitle' => ($strictPlanning ? 'Planning hanya dari event dengan proposal disetujui (Approved Planning aktif).' : 'Planning memakai anggaran terkini sesuai filter aktif.').' Serapan Pencairan = Preparation / Planning × 100%; di atas 100% berarti Preparation melebihi Planning. Sisa alokasi = maksimum nol dari Planning − Preparation, sebelum Cash In dan Defisit; bukan saldo kas.',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalRencana),
            'badge_color' => 'primary',
            'summary' => [
                ['label' => 'Total Planning', 'value' => FormatAngkaJadiMataUang::rupiah($totalRencana), 'color' => 'primary'],
                ['label' => 'Pencairan & Pengajuan Honor (Preparation)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPersiapan), 'color' => 'warning'],
                ['label' => 'Sisa Plafon Tersedia', 'value' => FormatAngkaJadiMataUang::rupiah($sisaAlokasi), 'color' => 'success'],
                ['label' => 'Serapan Pencairan', 'value' => $pctSerap.'%', 'color' => $pctSerap < 50 ? 'info' : ($pctSerap < 85 ? 'warning' : 'danger')],
            ],
            'categories' => $categories,
            'units' => $units,
            'items' => $events,
            'cta_url' => $buildPdfUrl('planning'),
            'cta_label' => 'Cetak Dokumen Rekap Rencana Budget (Planning) PDF',
        ];
    }

    protected static function getDetailPreparation($phases, float $totalPersiapan, float $totalRencana, $unitsRaw, array $eventIds, array $exclusions, \Closure $buildPdfUrl, float $totalHonorSubmissions, ?string $honorPrintUrl = null): array
    {
        $pctSerap = $totalRencana > 0 ? round(($totalPersiapan / $totalRencana) * 100, 1) : 0.0;

        // Breakdown per unit
        $units = $unitsRaw->map(function ($row) use ($totalPersiapan) {
            $plan = (float) $row['perencanaan'];
            $prep = (float) $row['persiapan'];
            $sisa = max(0.0, $plan - $prep);
            $serapPct = $plan > 0 ? round(($prep / $plan) * 100, 1) : 0.0;
            $porsiPct = $totalPersiapan > 0 ? round(($prep / $totalPersiapan) * 100, 1) : 0.0;
            $unitName = $row['unit'];
            $url = self::safeUrl(fn () => \App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource::getUrl('index', ['tableSearch' => $unitName]));

            return [
                'unit' => $unitName,
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($plan),
                'perencanaan_val' => $plan,
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'persiapan_val' => $prep,
                'sisa' => FormatAngkaJadiMataUang::rupiah($sisa),
                'sisa_val' => $sisa,
                'pct' => $serapPct,
                'serap_pct' => $serapPct,
                'porsi_pct' => $porsiPct,
                'url' => $url,
            ];
        })->filter(fn ($u) => $u['persiapan_val'] > 0 || $u['perencanaan_val'] > 0)->sortByDesc('persiapan_val')->values()->all();

        // Breakdown per category
        $categories = $phases->map(function ($cat) {
            $plan = (float) ($cat['perencanaan'] ?? 0);
            $prep = (float) ($cat['persiapan'] ?? 0);
            $pct = $plan > 0 ? round(($prep / $plan) * 100, 1) : 0.0;

            return [
                'name' => $cat['name'] ?? 'Lainnya',
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($plan),
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'pct' => $pct,
                'sisa' => FormatAngkaJadiMataUang::rupiah(max(0.0, $plan - $prep)),
            ];
        })->filter(fn ($c) => $c['persiapan'] !== 'Rp 0' || $c['perencanaan'] !== 'Rp 0')->values()->all();

        // Items breakdown with clickable URLs
        $pencairanList = PengajuanPencairanAnggaran::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where(function ($q) use ($eventIds) {
                $q->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
                    ->orWhereIn('id_tgl_frekuensi', function ($sub) use ($eventIds) {
                        $sub->select('id')
                            ->from('tanggal_frekuensi_pelaksanaan_projects')
                            ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds);
                    });
            })
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            ])
            ->latest('id')
            ->take(10)
            ->get()
            ->map(function ($p) {
                $ev = $p->tanggalPelaksanaanKegiatan
                    ?? $p->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan;
                $jadwalArr = $ev ? DisplayJadwalPelaksanaan::fetch($ev) : [];
                $itemUrl = self::safeUrl(fn () => \App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource::getUrl('view', ['record' => $p->id]));
                $evUrl = $ev ? self::safeUrl(fn () => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id])) : null;
                $unitUrl = $ev?->programKerja?->organization?->nama_organization ? self::safeUrl(fn () => \App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                return [
                    'id' => $p->id,
                    'nama' => $ev?->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                    'proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'jadwal' => ! empty($jadwalArr) ? implode('; ', array_slice($jadwalArr, 0, 2)) : '-',
                    'jadwal_color' => $ev ? DisplayJadwalPelaksanaan::getColor($ev) : 'gray',
                    'nominal' => FormatAngkaJadiMataUang::rupiah($p->total_pencairan),
                    'tanggal' => $p->updated_at ? $p->updated_at->translatedFormat('d M Y') : '-',
                    'status_label' => $p->status_approval instanceof StatusApprovalPencairanAnggaran ? $p->status_approval->getLabel() : 'Approved Finance',
                    'url' => $itemUrl ?? $evUrl,
                    'event_url' => $evUrl,
                    'unit_url' => $unitUrl,
                ];
            })
            ->all();

        // Opsi B: honor memakai basis pengajuan honor yang sama dengan modal Reporting.
        $totalHonor = $totalHonorSubmissions;
        $totalOperasional = max(0.0, $totalPersiapan - $totalHonor);

        return [
            'key' => 'preparation',
            'title' => 'Rincian Total Cash Diambil & Pengajuan Non-Cash/Honor (Preparation)',
            'subtitle' => 'Pencairan dan total pengajuan honor sesuai cakupan fase dan filter aktif.',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalPersiapan),
            'badge_color' => 'warning',
            'summary' => [
                ['label' => 'Total Cash Diambil & Pengajuan Non-Cash/Honor', 'value' => FormatAngkaJadiMataUang::rupiah($totalPersiapan), 'color' => 'warning'],
                ['label' => 'Pencairan Non-Honor', 'value' => FormatAngkaJadiMataUang::rupiah($totalOperasional), 'color' => 'info'],
                [
                    'label' => 'Pengajuan Honor',
                    'value' => FormatAngkaJadiMataUang::rupiah($totalHonor),
                    'color' => 'success',
                    'url' => $honorPrintUrl,
                    'link_label' => 'Buka Rekap Honor',
                ],
                ['label' => 'Serapan Pencairan', 'value' => $pctSerap.'%', 'color' => 'primary'],
            ],
            'categories' => $categories,
            'units' => $units,
            'items' => $pencairanList,
            'cta_url' => $buildPdfUrl('preparation'),
            'cta_label' => 'Cetak Dokumen Rekap Pencairan (Preparation) PDF',
            'secondary_cta_url' => $honorPrintUrl,
            'secondary_cta_label' => 'Buka Rekap Honor (Approved Finance)',
        ];
    }

    protected static function getDetailReporting($phases, float $totalPelaporan, float $totalPersiapan, $unitsRaw, array $eventIds, \Closure $buildPdfUrl, float $totalHonorSubmissions, ?string $honorPrintUrl = null): array
    {
        $kepatuhanPct = $totalPersiapan > 0 ? round(($totalPelaporan / $totalPersiapan) * 100, 1) : 0.0;

        // Breakdown per unit
        $units = $unitsRaw->map(function ($row) use ($totalPelaporan) {
            $prep = (float) $row['persiapan'];
            $rep = (float) $row['pelaporan'];
            $sel = max(0.0, $prep - $rep);
            $kepatuhanPct = $prep > 0 ? round(($rep / $prep) * 100, 1) : 0.0;
            $porsiPct = $totalPelaporan > 0 ? round(($rep / $totalPelaporan) * 100, 1) : 0.0;
            $unitName = $row['unit'];
            $url = self::safeUrl(fn () => \App\Filament\Pages\Event\ApprovalLpj::getUrl(['tableSearch' => $unitName]))
                ?? self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $unitName]));

            return [
                'unit' => $unitName,
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'persiapan_val' => $prep,
                'pelaporan' => FormatAngkaJadiMataUang::rupiah($rep),
                'pelaporan_val' => $rep,
                'perencanaan_val' => (float) $row['perencanaan'],
                'selisih' => FormatAngkaJadiMataUang::rupiah($sel),
                'selisih_val' => $sel,
                'pct' => $kepatuhanPct,
                'porsi_pct' => $porsiPct,
                'url' => $url,
            ];
        })->filter(fn ($u) => $u['pelaporan_val'] > 0 || $u['persiapan_val'] > 0 || $u['perencanaan_val'] > 0)->sortByDesc('pelaporan_val')->values()->all();

        // Breakdown per category
        $categories = $phases->map(function ($cat) {
            $prep = (float) ($cat['persiapan'] ?? 0);
            $rep = (float) ($cat['pelaporan'] ?? 0);
            $sel = $prep - $rep;
            $pct = $prep > 0 ? round(($rep / $prep) * 100, 1) : 0.0;

            return [
                'name' => $cat['name'] ?? 'Lainnya',
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'pelaporan' => FormatAngkaJadiMataUang::rupiah($rep),
                'selisih' => FormatAngkaJadiMataUang::rupiah($sel),
                'pct' => $pct,
            ];
        })->filter(fn ($c) => $c['pelaporan'] !== 'Rp 0' || $c['persiapan'] !== 'Rp 0')->values()->all();

        // Items breakdown with clickable URLs
        $realisasiList = RealisasiAnggaran::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tgl_frekuensi', function ($q) use ($eventIds) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds);
            })
            ->whereIn('id_tgl_frekuensi', function ($sub) {
                $sub->select('id_tgl_frekuensi')
                    ->from('approval_lpj')
                    ->whereIn('status_approved', [
                        StatusApprovalProposal::DIAPPROVE_FINANCE,
                        StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                        StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                    ]);
            })
            ->with(['tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization'])
            ->latest('id')
            ->take(10)
            ->get()
            ->map(function ($r) {
                $freq = $r->tanggalFrekuensi;
                $ev = $freq?->tanggalPelaksanaanKegiatan;
                $freqUrl = $freq ? self::safeUrl(fn () => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $freq->id])) : null;
                $evUrl = $ev ? self::safeUrl(fn () => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id])) : null;
                $unitUrl = $ev?->programKerja?->organization?->nama_organization ? self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                return [
                    'id' => $r->id,
                    'nama' => $ev?->nama_kegiatan ?? 'Kegiatan',
                    'proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'frekuensi' => $freq ? ($freq->tanggal_mulai ? \Carbon\Carbon::parse($freq->tanggal_mulai)->translatedFormat('d M Y') : '-') : '-',
                    'nominal' => FormatAngkaJadiMataUang::rupiah($r->total),
                    'tanggal' => $r->updated_at ? $r->updated_at->translatedFormat('d M Y') : '-',
                    'status_label' => 'Approved Finance',
                    'url' => $freqUrl ?? $evUrl,
                    'event_url' => $evUrl,
                    'unit_url' => $unitUrl,
                ];
            })
            ->all();

        // Opsi B: honor memakai basis pengajuan honor yang sama dengan modal Preparation.
        $totalHonor = $totalHonorSubmissions;
        $realisasiLpjNonHonor = max(0.0, $totalPelaporan - $totalHonor);

        return [
            'key' => 'reporting',
            'title' => 'Rincian Total Honor & Realisasi Budget (Reporting)',
            'subtitle' => 'Realisasi LPJ dan total pengajuan honor sesuai filter aktif. Honor bukan realisasi nota.',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalPelaporan),
            'badge_color' => 'success',
            'summary' => [
                ['label' => 'Total Honor & Realisasi LPJ (Reporting)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPelaporan), 'color' => 'success'],
                ['label' => 'Realisasi LPJ (Non-Honor)', 'value' => FormatAngkaJadiMataUang::rupiah($realisasiLpjNonHonor), 'color' => 'info'],
                [
                    'label' => 'Pengajuan Honor',
                    'value' => FormatAngkaJadiMataUang::rupiah($totalHonor),
                    'color' => 'warning',
                    'url' => $honorPrintUrl,
                    'link_label' => 'Buka Rekap Honor',
                ],
                ['label' => 'Rasio Reporting / Preparation', 'value' => $kepatuhanPct.'%', 'color' => $kepatuhanPct < 50 ? 'warning' : 'success'],
            ],
            'categories' => $categories,
            'units' => $units,
            'items' => $realisasiList,
            'cta_url' => $buildPdfUrl('realisasi'),
            'cta_label' => 'Cetak Dokumen Rekap Realisasi Budget (Reporting) PDF',
            'secondary_cta_url' => $honorPrintUrl,
            'secondary_cta_label' => 'Buka Rekap Honor (Approved Finance)',
        ];
    }

    protected static function getDetailCashIn(array $cashInStats, $unitsRaw, array $eventIds): array
    {
        $totalCashIn = $cashInStats['total'];

        // Breakdown per unit
        $units = $unitsRaw->map(function ($row) use ($totalCashIn) {
            $cashIn = (float) $row['cash_in'];
            $pct = $totalCashIn > 0 ? round(($cashIn / $totalCashIn) * 100, 1) : 0.0;
            $unitName = $row['unit'];
            $url = self::safeUrl(fn () => \App\Filament\Resources\CashIns\CashInResource::getUrl('index', ['tableSearch' => $unitName]));

            return [
                'unit' => $unitName,
                'nominal' => FormatAngkaJadiMataUang::rupiah($cashIn),
                'nominal_val' => $cashIn,
                'cash' => FormatAngkaJadiMataUang::rupiah($row['cash_in_cash']),
                'transfer' => FormatAngkaJadiMataUang::rupiah($row['cash_in_transfer']),
                'transaksi_count' => $row['cash_in_count'],
                'pct' => $pct,
                'url' => $url,
            ];
        })->filter(fn ($u) => $u['nominal_val'] > 0 || $u['transaksi_count'] > 0)->sortByDesc('nominal_val')->values()->all();

        // Items breakdown with clickable URLs
        $cashIns = CashIn::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventIds) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds);
            })
            ->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization'])
            ->latest('id')
            ->get()
            ->map(function ($c) {
                if (! is_numeric($c->jumlah_yang_dikembalikan)) {
                    throw new \DomainException('Nominal Cash In wajib tersedia dan numerik.');
                }
                $freq = $c->tanggalFrekuensiPelaksanaanProject;
                $ev = $freq?->tanggalPelaksanaanKegiatan;
                $jenisEnum = $c->jenis_pengembalian instanceof JenisPengembalian ? $c->jenis_pengembalian : JenisPengembalian::tryFrom((string) $c->jenis_pengembalian);
                $itemUrl = self::safeUrl(fn () => \App\Filament\Resources\CashIns\CashInResource::getUrl('view', ['record' => $c->id]));
                $freqUrl = $freq ? self::safeUrl(fn () => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $freq->id])) : null;
                $unitUrl = $ev?->programKerja?->organization?->nama_organization ? self::safeUrl(fn () => \App\Filament\Resources\CashIns\CashInResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                return [
                    'id' => $c->id,
                    'nama' => $ev?->nama_kegiatan ?? 'Kegiatan',
                    'proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'metode' => $jenisEnum ? $jenisEnum->getLabel() : (strtoupper((string) $c->jenis_pengembalian) ?: 'CASH'),
                    'metode_color' => $jenisEnum ? $jenisEnum->getColor() : 'success',
                    'nominal' => FormatAngkaJadiMataUang::rupiah($c->jumlah_yang_dikembalikan),
                    'nominal_val' => (float) $c->jumlah_yang_dikembalikan,
                    'tanggal' => $c->created_at ? $c->created_at->translatedFormat('d M Y H:i') : '-',
                    'keterangan' => $c->keterangan ?? '-',
                    'url' => $itemUrl ?? $freqUrl,
                    'unit_url' => $unitUrl,
                ];
            })
            ->all();

        return [
            'key' => 'cash_in',
            'title' => 'Rincian Total Cash In',
            'subtitle' => 'Sisa dana kegiatan yang dikembalikan oleh panitia pelaksana ke rekening/kas yayasan setelah LPJ selesai',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalCashIn),
            'badge_color' => 'success',
            'summary' => [
                ['label' => 'Total Cash In', 'value' => FormatAngkaJadiMataUang::rupiah($totalCashIn), 'color' => 'success'],
                ['label' => 'Pengembalian Cash', 'value' => FormatAngkaJadiMataUang::rupiah($cashInStats['cash']), 'color' => 'info'],
                ['label' => 'Pengembalian Transfer Bank', 'value' => FormatAngkaJadiMataUang::rupiah($cashInStats['transfer']), 'color' => 'primary'],
                ['label' => 'Jumlah Transaksi', 'value' => (int) $unitsRaw->sum('cash_in_count').' Transaksi', 'color' => 'gray'],
            ],
            'units' => $units,
            'items' => $cashIns,
            'cta_url' => \App\Filament\Resources\CashIns\CashInResource::getUrl('index'),
            'cta_label' => 'Buka Halaman Pengelolaan Cash In',
        ];
    }

    protected static function getDetailDefisit(array $defisitStats, $unitsRaw, array $eventIds): array
    {
        $totalDefisit = $defisitStats['total'];

        // Breakdown per unit
        $units = $unitsRaw->map(function ($row) use ($totalDefisit) {
            $defisit = (float) $row['defisit'];
            $pct = $totalDefisit > 0 ? round(($defisit / $totalDefisit) * 100, 1) : 0.0;
            $unitName = $row['unit'];
            $url = self::safeUrl(fn () => \App\Filament\Resources\Defisits\DefisitResource::getUrl('index', ['tableSearch' => $unitName]));

            return [
                'unit' => $unitName,
                'nominal' => FormatAngkaJadiMataUang::rupiah($defisit),
                'nominal_val' => $defisit,
                'cash' => FormatAngkaJadiMataUang::rupiah($row['defisit_cash']),
                'transfer' => FormatAngkaJadiMataUang::rupiah($row['defisit_transfer']),
                'transaksi_count' => $row['defisit_count'],
                'pct' => $pct,
                'url' => $url,
            ];
        })->filter(fn ($u) => $u['nominal_val'] > 0 || $u['transaksi_count'] > 0)->sortByDesc('nominal_val')->values()->all();

        // Items breakdown with clickable URLs
        $defisits = Defisit::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventIds) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds);
            })
            ->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization'])
            ->latest('id')
            ->get()
            ->map(function ($d) {
                if (! is_numeric($d->jumlah_defisit)) {
                    throw new \DomainException('Nominal Defisit wajib tersedia dan numerik.');
                }
                $freq = $d->tanggalFrekuensiPelaksanaanProject;
                $ev = $freq?->tanggalPelaksanaanKegiatan;
                $jenisEnum = $d->jenis_pembayaran instanceof JenisPengembalian ? $d->jenis_pembayaran : JenisPengembalian::tryFrom((string) $d->jenis_pembayaran);
                $itemUrl = self::safeUrl(fn () => \App\Filament\Resources\Defisits\DefisitResource::getUrl('view', ['record' => $d->id]));
                $freqUrl = $freq ? self::safeUrl(fn () => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $freq->id])) : null;
                $unitUrl = $ev?->programKerja?->organization?->nama_organization ? self::safeUrl(fn () => \App\Filament\Resources\Defisits\DefisitResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                return [
                    'id' => $d->id,
                    'nama' => $ev?->nama_kegiatan ?? 'Kegiatan',
                    'proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'metode' => $jenisEnum ? $jenisEnum->getLabel() : (strtoupper((string) $d->jenis_pembayaran) ?: 'CASH'),
                    'metode_color' => $jenisEnum ? $jenisEnum->getColor() : 'danger',
                    'nominal' => FormatAngkaJadiMataUang::rupiah($d->jumlah_defisit),
                    'nominal_val' => (float) $d->jumlah_defisit,
                    'tanggal' => $d->created_at ? $d->created_at->translatedFormat('d M Y H:i') : '-',
                    'keterangan' => $d->keterangan ?? '-',
                    'url' => $itemUrl ?? $freqUrl,
                    'unit_url' => $unitUrl,
                ];
            })
            ->all();

        return [
            'key' => 'defisit',
            'title' => 'Rincian Total Penggantian Defisit (LPJ)',
            'subtitle' => 'Kekurangan biaya riil pelaksanaan kegiatan yang digantikan/ditutup oleh Yayasan kepada panitia pelaksana',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalDefisit),
            'badge_color' => 'danger',
            'summary' => [
                ['label' => 'Total Penggantian Defisit', 'value' => FormatAngkaJadiMataUang::rupiah($totalDefisit), 'color' => 'danger'],
                ['label' => 'Penggantian Cash', 'value' => FormatAngkaJadiMataUang::rupiah($defisitStats['cash']), 'color' => 'warning'],
                ['label' => 'Penggantian Transfer Bank', 'value' => FormatAngkaJadiMataUang::rupiah($defisitStats['transfer']), 'color' => 'info'],
                ['label' => 'Jumlah Transaksi', 'value' => (int) $unitsRaw->sum('defisit_count').' Transaksi', 'color' => 'gray'],
            ],
            'units' => $units,
            'items' => $defisits,
            'cta_url' => \App\Filament\Resources\Defisits\DefisitResource::getUrl('index'),
            'cta_label' => 'Buka Halaman Pengelolaan Defisit',
        ];
    }

    protected static function getDetailSisa($phases, float $totalRencana, float $totalPersiapan, float $totalCashIn, float $totalDefisit, float $danaKeluarBersih, float $sisa, $unitsRaw, \Closure $buildPdfUrl): array
    {
        // Breakdown per unit
        $units = $unitsRaw->map(function ($row) {
            $unitName = $row['unit'];
            $url = self::safeUrl(fn () => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $unitName]));

            return [
                'unit' => $unitName,
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($row['perencanaan']),
                'perencanaan_val' => $row['perencanaan'],
                'persiapan' => FormatAngkaJadiMataUang::rupiah($row['persiapan']),
                'cash_in' => FormatAngkaJadiMataUang::rupiah($row['cash_in']),
                'defisit' => FormatAngkaJadiMataUang::rupiah($row['defisit']),
                'keluar_bersih' => FormatAngkaJadiMataUang::rupiah($row['keluar_bersih']),
                'sisa' => FormatAngkaJadiMataUang::rupiah($row['sisa_budget']),
                'sisa_val' => $row['sisa_budget'],
                'url' => $url,
            ];
        })->sortByDesc('perencanaan_val')->values()->all();

        $categories = $phases->map(function ($cat) {
            $plan = (float) ($cat['perencanaan'] ?? 0);
            $prep = (float) ($cat['persiapan'] ?? 0);
            $rep = (float) ($cat['pelaporan'] ?? 0);
            $sisaCat = max(0.0, $plan - $prep);
            $pct = $plan > 0 ? round(($prep / $plan) * 100, 1) : 0.0;

            return [
                'name' => $cat['name'] ?? 'Lainnya',
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($plan),
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'pelaporan' => FormatAngkaJadiMataUang::rupiah($rep),
                'sisa' => FormatAngkaJadiMataUang::rupiah($sisaCat),
                'pct' => $pct,
            ];
        })->values()->all();

        return [
            'key' => 'sisa',
            'title' => 'Rincian Rekonsiliasi & Sisa Budget Tersedia',
            'subtitle' => 'Sisa = maksimum nol dari Planning − maksimum nol dari (Preparation − Cash In + Defisit). Ini sisa alokasi, bukan saldo kas. Sisa per kategori belum memperhitungkan Cash In dan Defisit.',
            'badge' => FormatAngkaJadiMataUang::rupiah($sisa),
            'badge_color' => $sisa > 0 ? 'warning' : 'danger',
            'summary' => [
                ['label' => 'Total Planning (A)', 'value' => FormatAngkaJadiMataUang::rupiah($totalRencana), 'color' => 'primary'],
                ['label' => 'Pencairan Gross (B)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPersiapan), 'color' => 'warning'],
                ['label' => 'Cash In Kembali (C)', 'value' => FormatAngkaJadiMataUang::rupiah($totalCashIn), 'color' => 'success'],
                ['label' => 'Defisit Diganti (D)', 'value' => FormatAngkaJadiMataUang::rupiah($totalDefisit), 'color' => 'danger'],
                ['label' => 'Dana Keluar Bersih (B-C+D)', 'value' => FormatAngkaJadiMataUang::rupiah($danaKeluarBersih), 'color' => 'info'],
                ['label' => 'Sisa Budget (A - Bersih)', 'value' => FormatAngkaJadiMataUang::rupiah($sisa), 'color' => $sisa > 0 ? 'warning' : 'danger'],
            ],
            'formula' => [
                'keluar_bersih' => FormatAngkaJadiMataUang::rupiah($danaKeluarBersih),
                'persiapan' => FormatAngkaJadiMataUang::rupiah($totalPersiapan),
                'cash_in' => FormatAngkaJadiMataUang::rupiah($totalCashIn),
                'defisit' => FormatAngkaJadiMataUang::rupiah($totalDefisit),
                'planning' => FormatAngkaJadiMataUang::rupiah($totalRencana),
                'sisa' => FormatAngkaJadiMataUang::rupiah($sisa),
            ],
            'categories' => $categories,
            'units' => $units,
            'cta_url' => $buildPdfUrl('all'),
            'cta_label' => 'Cetak Dokumen Rekap Komprehensif (Seluruh Fase) PDF',
        ];
    }
}
