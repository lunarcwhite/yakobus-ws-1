<?php

namespace App\Utils\Scorecard;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\PengajuanHonor;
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
    public static function getDetailData(string $key, array $filters = []): array
    {
        $currentFilter = $filters['budget_filter'] ?? 'exclude_all';
        $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);

        $orgId = $filters['organization_id'] ?? null;
        if (blank($orgId)) {
            $simOrgId = session('simulated_org_id');
            if ($simOrgId) {
                $orgId = (int) $simOrgId;
            } elseif (auth()->user() && !auth()->user()->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN'])) {
                $orgId = auth()->user()->organizationId();
            }
        }
        $onlyApprovedPlh = (bool) ($filters['only_approved_plh'] ?? true);
        $statusApproval = $onlyApprovedPlh ? StatusApproval::DIAPPROVE_PLH->value : null;
        $strictPlanning = (bool) ($filters['strict_planning'] ?? false);
        $approvedPreparation = (bool) ($filters['approved_preparation'] ?? true);
        $approvedReporting = (bool) ($filters['approved_reporting'] ?? true);
        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;
        $onlyBudgeted = (bool) ($filters['only_budgeted'] ?? true);

        // Fetch phases breakdown per category
        $phases = BudgetStat::getBudgetPhasesPerCategory([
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

        $totalDesain = (float) $phases->sum('desain');
        $totalRencana = (float) $phases->sum('perencanaan');
        $totalPersiapan = (float) $phases->sum('persiapan');
        $totalPelaporan = (float) $phases->sum('pelaporan');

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
        BudgetPhaseCalculator::applyFilters($eventQuery, $exclusions['exclude_bos'], $exclusions['exclude_investasi'], $onlyBudgeted, $exclusions['only_bos'] ?? false, $exclusions['only_investasi'] ?? false);

        $eventIds = (clone $eventQuery)->pluck('tanggal_pelaksanaan_kegiatan.id')->toArray();
        $cashInStats = BudgetPhaseCalculator::getTotalCashInForEvents($eventIds);
        $defisitStats = BudgetPhaseCalculator::getTotalDefisitForEvents($eventIds);

        $totalCashIn = $cashInStats['total'];
        $totalDefisit = $defisitStats['total'];
        $danaKeluarBersih = max(0.0, $totalPersiapan - $totalCashIn + $totalDefisit);
        $sisa = max(0.0, $totalRencana - $danaKeluarBersih);

        $buildPdfUrl = function (?string $phase = null) use ($orgId, $tahunPelajaran, $currentFilter, $statusApproval) {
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
            }
            return route('program-kerja.cetak-rekap', $params);
        };

        return match ($key) {
            'design' => self::getDetailDesign($phases, $totalDesain, $totalRencana, $eventQuery, $exclusions, $buildPdfUrl),
            'planning' => self::getDetailPlanning($phases, $totalRencana, $totalPersiapan, $totalDesain, $eventQuery, $exclusions, $strictPlanning, $buildPdfUrl),
            'preparation' => self::getDetailPreparation($phases, $totalPersiapan, $totalRencana, $eventIds, $exclusions, $buildPdfUrl),
            'reporting' => self::getDetailReporting($phases, $totalPelaporan, $totalPersiapan, $eventIds, $buildPdfUrl),
            'cash_in' => self::getDetailCashIn($cashInStats, $eventIds),
            'defisit' => self::getDetailDefisit($defisitStats, $eventIds),
            'sisa' => self::getDetailSisa($phases, $totalRencana, $totalPersiapan, $totalCashIn, $totalDefisit, $danaKeluarBersih, $sisa, $buildPdfUrl),
            default => [
                'key' => 'unknown',
                'title' => 'Rincian Budget Scorecard',
                'subtitle' => 'Tidak ada data detail untuk metrik ini.',
                'badge' => 'N/A',
                'badge_color' => 'gray',
                'summary' => [],
                'categories' => [],
                'items' => [],
                'cta_url' => null,
                'cta_label' => null,
            ],
        };
    }

    protected static function getDetailDesign($phases, float $totalDesain, float $totalRencana, $eventQuery, array $exclusions, \Closure $buildPdfUrl): array
    {
        $selisih = $totalDesain - $totalRencana;
        $totalEvents = (clone $eventQuery)->count();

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
                'selisih' => ($sel >= 0 ? '+' : '') . FormatAngkaJadiMataUang::rupiah($sel),
                'selisih_color' => $sel > 0 ? 'warning' : ($sel < 0 ? 'info' : 'gray'),
                'pct' => $pct,
            ];
        })->filter(fn($c) => $c['pct'] > 0 || $c['desain'] !== 'Rp 0')->values()->all();

        // 10 Events with highest design budget
        $events = (clone $eventQuery)
            ->with(['programKerja.organization', 'biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject'])
            ->get()
            ->map(function ($ev) use ($exclusions) {
                $desain = BudgetPhaseCalculator::getDesignBudget($ev, $exclusions['exclude_bos'], $exclusions['only_bos'] ?? false);
                $plan = BudgetPhaseCalculator::getPlanningBudget($ev, $exclusions['exclude_bos'], false, $exclusions['only_bos'] ?? false);
                $jadwalArr = DisplayJadwalPelaksanaan::fetch($ev);

                return [
                    'id' => $ev->id,
                    'nama' => $ev->nama_kegiatan,
                    'proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev->programKerja?->organization?->nama_organization ?? '-',
                    'pic' => ProgramKerjaPicPicker::get($ev->programKerja) ?? '-',
                    'jadwal' => !empty($jadwalArr) ? implode('; ', array_slice($jadwalArr, 0, 2)) : '-',
                    'jadwal_color' => DisplayJadwalPelaksanaan::getColor($ev),
                    'desain_val' => $desain,
                    'desain' => FormatAngkaJadiMataUang::rupiah($desain),
                    'planning' => FormatAngkaJadiMataUang::rupiah($plan),
                ];
            })
            ->filter(fn($e) => $e['desain_val'] > 0)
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
                ['label' => 'Total Terkunci (Planning)', 'value' => FormatAngkaJadiMataUang::rupiah($totalRencana), 'color' => 'primary'],
                ['label' => 'Selisih Design vs Planning', 'value' => ($selisih >= 0 ? '+' : '') . FormatAngkaJadiMataUang::rupiah($selisih), 'color' => $selisih != 0 ? 'warning' : 'success'],
                ['label' => 'Jumlah Event Berbudget', 'value' => $totalEvents . ' Event', 'color' => 'gray'],
            ],
            'categories' => $categories,
            'items' => $events,
            'cta_url' => $buildPdfUrl('design'),
            'cta_label' => 'Cetak Dokumen Rekap Pengajuan Awal (Design) PDF',
        ];
    }

    protected static function getDetailPlanning($phases, float $totalRencana, float $totalPersiapan, float $totalDesain, $eventQuery, array $exclusions, bool $strictPlanning, \Closure $buildPdfUrl): array
    {
        $sisaAlokasi = max(0.0, $totalRencana - $totalPersiapan);
        $pctSerap = $totalRencana > 0 ? round(($totalPersiapan / $totalRencana) * 100, 1) : 0.0;
        $totalEvents = (clone $eventQuery)->count();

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
        })->filter(fn($c) => $c['porsi_pct'] > 0 || $c['perencanaan'] !== 'Rp 0')->values()->all();

        // 10 Events with highest planning budget
        $events = (clone $eventQuery)
            ->with(['programKerja.organization', 'biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject'])
            ->get()
            ->map(function ($ev) use ($exclusions, $strictPlanning) {
                $plan = BudgetPhaseCalculator::getPlanningBudget($ev, $exclusions['exclude_bos'], $strictPlanning, $exclusions['only_bos'] ?? false);
                $prep = BudgetPhaseCalculator::getPersiapanBudgetTotal($ev, $exclusions['exclude_bos'], $exclusions['only_bos'] ?? false, true);
                $jadwalArr = DisplayJadwalPelaksanaan::fetch($ev);

                return [
                    'id' => $ev->id,
                    'nama' => $ev->nama_kegiatan,
                    'proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev->programKerja?->organization?->nama_organization ?? '-',
                    'pic' => ProgramKerjaPicPicker::get($ev->programKerja) ?? '-',
                    'jadwal' => !empty($jadwalArr) ? implode('; ', array_slice($jadwalArr, 0, 2)) : '-',
                    'jadwal_color' => DisplayJadwalPelaksanaan::getColor($ev),
                    'planning_val' => $plan,
                    'planning' => FormatAngkaJadiMataUang::rupiah($plan),
                    'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                ];
            })
            ->filter(fn($e) => $e['planning_val'] > 0)
            ->sortByDesc('planning_val')
            ->take(10)
            ->values()
            ->all();

        return [
            'key' => 'planning',
            'title' => 'Rincian Total Rencana Budget (Planning)',
            'subtitle' => 'Alokasi plafon anggaran yang telah dikunci dan disetujui sebagai acuan maksimal pencairan dana',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalRencana),
            'badge_color' => 'primary',
            'summary' => [
                ['label' => 'Total Planning Terkunci', 'value' => FormatAngkaJadiMataUang::rupiah($totalRencana), 'color' => 'primary'],
                ['label' => 'Dana Dicairkan (Persiapan)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPersiapan), 'color' => 'warning'],
                ['label' => 'Sisa Plafon Tersedia', 'value' => FormatAngkaJadiMataUang::rupiah($sisaAlokasi), 'color' => 'success'],
                ['label' => '% Komitmen Pencairan', 'value' => $pctSerap . '%', 'color' => $pctSerap < 50 ? 'info' : ($pctSerap < 85 ? 'warning' : 'danger')],
            ],
            'categories' => $categories,
            'items' => $events,
            'cta_url' => $buildPdfUrl('planning'),
            'cta_label' => 'Cetak Dokumen Rekap Rencana Budget (Planning) PDF',
        ];
    }

    protected static function getDetailPreparation($phases, float $totalPersiapan, float $totalRencana, array $eventIds, array $exclusions, \Closure $buildPdfUrl): array
    {
        $pctSerap = $totalRencana > 0 ? round(($totalPersiapan / $totalRencana) * 100, 1) : 0.0;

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
        })->filter(fn($c) => $c['persiapan'] !== 'Rp 0' || $c['perencanaan'] !== 'Rp 0')->values()->all();

        // 10 Recent approved disbursements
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

                return [
                    'id' => $p->id,
                    'nama' => $ev?->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                    'proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'jadwal' => !empty($jadwalArr) ? implode('; ', array_slice($jadwalArr, 0, 2)) : '-',
                    'jadwal_color' => $ev ? DisplayJadwalPelaksanaan::getColor($ev) : 'gray',
                    'nominal' => FormatAngkaJadiMataUang::rupiah($p->total_pencairan),
                    'tanggal' => $p->updated_at ? $p->updated_at->translatedFormat('d M Y') : '-',
                    'status_label' => $p->status_approval instanceof StatusApprovalPencairanAnggaran ? $p->status_approval->getLabel() : 'Approved Finance',
                ];
            })
            ->all();

        // Separate Honor vs Operational disbursement
        $totalHonor = (float) ($phases->firstWhere('name', 'Honorarium Kegiatan')['persiapan'] ?? 0);
        $totalOperasional = max(0.0, $totalPersiapan - $totalHonor);

        return [
            'key' => 'preparation',
            'title' => 'Rincian Total Dana Dicairkan (Preparation)',
            'subtitle' => 'Total pencairan dana operasional dan honorarium kegiatan yang telah disetujui Finance',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalPersiapan),
            'badge_color' => 'warning',
            'summary' => [
                ['label' => 'Total Dana Dicairkan', 'value' => FormatAngkaJadiMataUang::rupiah($totalPersiapan), 'color' => 'warning'],
                ['label' => 'Pencairan Operasional', 'value' => FormatAngkaJadiMataUang::rupiah($totalOperasional), 'color' => 'info'],
                ['label' => 'Honorarium Disetujui', 'value' => FormatAngkaJadiMataUang::rupiah($totalHonor), 'color' => 'success'],
                ['label' => '% Serapan vs Planning', 'value' => $pctSerap . '%', 'color' => 'primary'],
            ],
            'categories' => $categories,
            'items' => $pencairanList,
            'cta_url' => $buildPdfUrl('preparation'),
            'cta_label' => 'Cetak Dokumen Rekap Pencairan (Preparation) PDF',
        ];
    }

    protected static function getDetailReporting($phases, float $totalPelaporan, float $totalPersiapan, array $eventIds, \Closure $buildPdfUrl): array
    {
        $kepatuhanPct = $totalPersiapan > 0 ? round(($totalPelaporan / $totalPersiapan) * 100, 1) : 0.0;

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
        })->filter(fn($c) => $c['pelaporan'] !== 'Rp 0' || $c['persiapan'] !== 'Rp 0')->values()->all();

        // 10 Recent approved LPJ realisasi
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

                return [
                    'id' => $r->id,
                    'nama' => $ev?->nama_kegiatan ?? 'Kegiatan',
                    'proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'frekuensi' => $freq ? ($freq->tanggal_mulai ? \Carbon\Carbon::parse($freq->tanggal_mulai)->translatedFormat('d M Y') : '-') : '-',
                    'nominal' => FormatAngkaJadiMataUang::rupiah($r->total),
                    'tanggal' => $r->updated_at ? $r->updated_at->translatedFormat('d M Y') : '-',
                    'status_label' => 'Approved Finance',
                ];
            })
            ->all();

        $totalHonor = (float) ($phases->firstWhere('name', 'Honorarium Kegiatan')['pelaporan'] ?? 0);
        $realisasiLpjNonHonor = max(0.0, $totalPelaporan - $totalHonor);

        return [
            'key' => 'reporting',
            'title' => 'Rincian Total Honor & Realisasi Budget (Reporting)',
            'subtitle' => 'Total pertanggungjawaban dana yang telah diverifikasi (LPJ disetujui Finance) dan honorarium kegiatan',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalPelaporan),
            'badge_color' => 'success',
            'summary' => [
                ['label' => 'Total Realisasi (Reporting)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPelaporan), 'color' => 'success'],
                ['label' => 'Realisasi LPJ (Non-Honor)', 'value' => FormatAngkaJadiMataUang::rupiah($realisasiLpjNonHonor), 'color' => 'info'],
                ['label' => 'Honorarium Disetujui', 'value' => FormatAngkaJadiMataUang::rupiah($totalHonor), 'color' => 'warning'],
                ['label' => '% Kepatuhan LPJ (vs Cair)', 'value' => $kepatuhanPct . '%', 'color' => $kepatuhanPct < 50 ? 'warning' : 'success'],
            ],
            'categories' => $categories,
            'items' => $realisasiList,
            'cta_url' => $buildPdfUrl('realisasi'),
            'cta_label' => 'Cetak Dokumen Rekap Realisasi Budget (Reporting) PDF',
        ];
    }

    protected static function getDetailCashIn(array $cashInStats, array $eventIds): array
    {
        $totalCashIn = $cashInStats['total'];

        // 15 Recent Cash In records
        $cashIns = CashIn::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventIds) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds);
            })
            ->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization'])
            ->latest('id')
            ->take(15)
            ->get()
            ->map(function ($c) {
                $freq = $c->tanggalFrekuensiPelaksanaanProject;
                $ev = $freq?->tanggalPelaksanaanKegiatan;
                $jenisEnum = $c->jenis_pengembalian instanceof JenisPengembalian ? $c->jenis_pengembalian : JenisPengembalian::tryFrom((string)$c->jenis_pengembalian);

                return [
                    'id' => $c->id,
                    'nama' => $ev?->nama_kegiatan ?? 'Kegiatan',
                    'proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'metode' => $jenisEnum ? $jenisEnum->getLabel() : (strtoupper((string) $c->jenis_pengembalian) ?: 'CASH'),
                    'metode_color' => $jenisEnum ? $jenisEnum->getColor() : 'success',
                    'nominal' => FormatAngkaJadiMataUang::rupiah($c->jumlah_yang_dikembalikan),
                    'tanggal' => $c->created_at ? $c->created_at->translatedFormat('d M Y H:i') : '-',
                    'keterangan' => $c->keterangan ?? '-',
                ];
            })
            ->all();

        return [
            'key' => 'cash_in',
            'title' => 'Rincian Total Pengembalian (CashIn)',
            'subtitle' => 'Sisa dana kegiatan yang dikembalikan oleh panitia pelaksana ke rekening/kas yayasan setelah LPJ selesai',
            'badge' => FormatAngkaJadiMataUang::rupiah($totalCashIn),
            'badge_color' => 'success',
            'summary' => [
                ['label' => 'Total Pengembalian (CashIn)', 'value' => FormatAngkaJadiMataUang::rupiah($totalCashIn), 'color' => 'success'],
                ['label' => 'Pengembalian Tunai (Cash)', 'value' => FormatAngkaJadiMataUang::rupiah($cashInStats['cash']), 'color' => 'info'],
                ['label' => 'Pengembalian Transfer Bank', 'value' => FormatAngkaJadiMataUang::rupiah($cashInStats['transfer']), 'color' => 'primary'],
                ['label' => 'Jumlah Transaksi', 'value' => count($cashIns) . ' Transaksi', 'color' => 'gray'],
            ],
            'items' => $cashIns,
            'cta_url' => \App\Filament\Resources\CashIns\CashInResource::getUrl('index'),
            'cta_label' => 'Buka Halaman Pengelolaan Cash In',
        ];
    }

    protected static function getDetailDefisit(array $defisitStats, array $eventIds): array
    {
        $totalDefisit = $defisitStats['total'];

        // 15 Recent Defisit records
        $defisits = Defisit::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventIds) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds);
            })
            ->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization'])
            ->latest('id')
            ->take(15)
            ->get()
            ->map(function ($d) {
                $freq = $d->tanggalFrekuensiPelaksanaanProject;
                $ev = $freq?->tanggalPelaksanaanKegiatan;
                $jenisEnum = $d->jenis_pembayaran instanceof JenisPengembalian ? $d->jenis_pembayaran : JenisPengembalian::tryFrom((string)$d->jenis_pembayaran);

                return [
                    'id' => $d->id,
                    'nama' => $ev?->nama_kegiatan ?? 'Kegiatan',
                    'proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit' => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'metode' => $jenisEnum ? $jenisEnum->getLabel() : (strtoupper((string) $d->jenis_pembayaran) ?: 'CASH'),
                    'metode_color' => $jenisEnum ? $jenisEnum->getColor() : 'danger',
                    'nominal' => FormatAngkaJadiMataUang::rupiah($d->jumlah_defisit),
                    'tanggal' => $d->created_at ? $d->created_at->translatedFormat('d M Y H:i') : '-',
                    'keterangan' => $d->keterangan ?? '-',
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
                ['label' => 'Penggantian Tunai (Cash)', 'value' => FormatAngkaJadiMataUang::rupiah($defisitStats['cash']), 'color' => 'warning'],
                ['label' => 'Penggantian Transfer Bank', 'value' => FormatAngkaJadiMataUang::rupiah($defisitStats['transfer']), 'color' => 'info'],
                ['label' => 'Jumlah Transaksi', 'value' => count($defisits) . ' Transaksi', 'color' => 'gray'],
            ],
            'items' => $defisits,
            'cta_url' => \App\Filament\Resources\Defisits\DefisitResource::getUrl('index'),
            'cta_label' => 'Buka Halaman Pengelolaan Defisit',
        ];
    }

    protected static function getDetailSisa($phases, float $totalRencana, float $totalPersiapan, float $totalCashIn, float $totalDefisit, float $danaKeluarBersih, float $sisa, \Closure $buildPdfUrl): array
    {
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
            'subtitle' => 'Kalkulasi sisa anggaran tersedia berdasarkan formula rekonsiliasi kas: Alokasi Planning dikurangi Dana Keluar Bersih',
            'badge' => FormatAngkaJadiMataUang::rupiah($sisa),
            'badge_color' => $sisa > 0 ? 'warning' : 'danger',
            'summary' => [
                ['label' => 'Total Planning (A)', 'value' => FormatAngkaJadiMataUang::rupiah($totalRencana), 'color' => 'primary'],
                ['label' => 'Pencairan Gross (B)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPersiapan), 'color' => 'warning'],
                ['label' => 'CashIn Kembali (C)', 'value' => FormatAngkaJadiMataUang::rupiah($totalCashIn), 'color' => 'success'],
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
            'cta_url' => $buildPdfUrl('all'),
            'cta_label' => 'Cetak Dokumen Rekap Komprehensif (Seluruh Fase) PDF',
        ];
    }
}
