<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Services\Budget\RekapBudgetSummary;
use App\Services\Budget\RekapBudgetDetails;
use App\Utils\Budget\BudgetAmount;

use App\Enums\StatusApproval;
use App\Models\KategoriOutcome;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Slug\PicProject;
use App\Utils\Budget\BudgetItemCounter;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Exports\RekapProgramKerjaExport;
use App\Exports\RekapProgramKerjaLatarBelakangExport;
use Maatwebsite\Excel\Facades\Excel;

class CetakProgramKerjaController extends Controller
{
    /**
     * Menampilkan halaman dengan filter dan preview data
     * Atau generate PDF jika parameter cetak=pdf
     */
    public function cetakRekap(Request $request)
    {
        $user = Auth::user();
        $tahunAjarans = TahunPelajaran::all();
        abort_unless($user, 403);
        if ($user->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $organizations = Organization::yangDitampilkan()->get();
        } else {
            $organizations = Organization::yangDitampilkan()->whereIn('id', $user->organizationIds())->get();
        }
        $statusApproval = StatusApproval::getOptions();

        // Ambil nilai filter dari request dengan sinkronisasi Dashboard Scorecard
        $rawOrg = $request->input('organization', 'all');
        $resolvedOrgId = \App\Utils\Budget\BudgetPhaseCalculator::resolveOrganizationId($rawOrg);
        $filterOrganization = $resolvedOrgId ? (string) $resolvedOrgId : ($rawOrg === 'all' || blank($rawOrg) ? 'all' : (string) $rawOrg);
        if ($filterOrganization !== 'all' && ! $organizations->contains('id', (int) $filterOrganization)) {
            abort(403, 'Unit yang dipilih tidak tersedia atau tidak dapat diakses.');
        }
        $latestTahunPelajaran = TahunPelajaran::orderBy('id', 'desc')->first();
        $defaultTahunAjaran = \App\Models\TahunPelajaran::currentId() ? (string) \App\Models\TahunPelajaran::currentId() : ($latestTahunPelajaran?->id ? (string) $latestTahunPelajaran->id : 'all');
        $filterTahunAjaran = $request->input('tahun_ajaran', $defaultTahunAjaran);

        $onlyApprovedPlh = $request->has('only_approved_plh')
            ? $request->boolean('only_approved_plh')
            : ($request->input('status_approval') !== 'all');

        if ($request->has('status_approval')) {
            $filterStatus = $request->input('status_approval');
        } else {
            $filterStatus = $onlyApprovedPlh ? StatusApproval::DIAPPROVE_PLH->value : 'all';
        }

        $strictPlanning = $request->boolean('strict_planning', false);
        $approvedPreparation = $request->boolean('approved_preparation', true);
        $approvedReporting = $request->boolean('approved_reporting', true);
        $onlyBudgeted = $request->has('only_budgeted')
            ? $request->boolean('only_budgeted')
            : true;
        $selisihBudget = $request->boolean('selisih_budget', false);

        $filterBudgetFilter = $request->input('budget_filter', 'exclude_all');
        $filterInvestasi = $request->input('investasi', 'all');
        $filterBudgetPhase = $request->input('budget_phase', 'planning');
        $detailLevel = $request->input('detail_level', 'project');
        abort_unless(is_string($detailLevel) && array_key_exists($detailLevel, RekapBudgetDetails::LEVELS), 422, 'Tingkat rincian tidak didukung.');
        abort_unless(
            is_string($filterBudgetPhase) && in_array($filterBudgetPhase, ['design', 'planning', 'preparation', 'reporting', 'realisasi', 'all'], true),
            422,
            'Fase Budget tidak didukung. Pilih Design, Planning, Preparation, atau Reporting.'
        );
        if ($filterBudgetPhase === 'all') {
            $filterBudgetPhase = 'planning'; // Legacy "all" has always calculated current Planning.
        }

        $exclusions = \App\Utils\Budget\BudgetPhaseCalculator::determineExclusions($filterBudgetFilter);
        if ($filterInvestasi === 'non-investasi') {
            $exclusions['exclude_investasi'] = true;
        }
        $excludeBos = $exclusions['exclude_bos'];
        $excludeInvestasi = $exclusions['exclude_investasi'];
        $onlyBos = $exclusions['only_bos'] ?? false;
        $onlyInvestasi = $exclusions['only_investasi'] ?? false;

        $query = ProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->with([
                'organization',
                'aktor.employee',
                'aktor.darci',
                'anggaranProgramKerja',
                'tanggalPelaksanaanKegiatan' => function ($q) use ($excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi, $selisihBudget, $strictPlanning) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
                    \App\Utils\Database\QueryUtils::applyAccessControl($q, 'programKerja');
                    \App\Utils\Budget\BudgetPhaseCalculator::applyFilters($q, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi, $selisihBudget, $strictPlanning);
                },
            ]);

        $query = \App\Utils\Database\QueryUtils::applyAccessControl($query);

        // Apply filter organization jika ada
        if ($filterOrganization && $filterOrganization != 'all') {
            $query->where('id_organization', $filterOrganization);
        }

        // Apply filter tahun ajaran jika ada
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $query->where('id_tahun_pelajaran', $filterTahunAjaran);
        }

        // Apply filter status jika ada
        if (filled($filterStatus) && $filterStatus != 'all') {
            $query->where('status_approval', $filterStatus);
        }

        // Apply filter investasi
        \App\Utils\Budget\BudgetPhaseCalculator::applyInvestasiFilter($query, $excludeInvestasi, $onlyInvestasi, null);

        // Subquery untuk mendapatkan nama organization
        $programKerjas = $query
            ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->select('program_kerja.*')
            ->orderBy('organization.nama_organization', 'asc')
            ->orderBy('program_kerja.nama_program_kerja', 'asc')
            ->get();

        if ($selisihBudget) {
            $programKerjas = $programKerjas->filter(fn ($project) => $project->tanggalPelaksanaanKegiatan->isNotEmpty())->values();
        }

        $eventBudgets = app(RekapBudgetSummary::class)->load(
            $programKerjas->flatMap(fn ($pk) => $pk->tanggalPelaksanaanKegiatan->pluck('id'))->unique()->all(),
            $filterBudgetPhase, $excludeBos, $onlyBos, $strictPlanning, $approvedPreparation, $approvedReporting
        );
        // Ambil honor ekskur per project dengan resolusi bentrok transport yang sinkron dengan scorecard
        $ekskurHonorFilters = [
            'selisih_budget' => $selisihBudget,
            'strict_planning' => $strictPlanning,
            'only_budgeted' => $onlyBudgeted,
            'exclude_bos' => $excludeBos,
            'exclude_investasi' => $excludeInvestasi,
            'tahun_pelajaran' => $filterTahunAjaran !== 'all' ? $filterTahunAjaran : null,
            'organization_id' => $filterOrganization !== 'all' ? (int) $filterOrganization : null,
            'status_approval' => (filled($filterStatus) && $filterStatus !== 'all') ? $filterStatus : null,
            'approved_reporting' => $approvedReporting,
            'only_bos' => $onlyBos,
            'only_investasi' => $onlyInvestasi,
        ];
        $ekskurHonorsByProker = \App\Utils\Budget\BudgetStat::getHonorEkskurBudgetPerProgramKerja($ekskurHonorFilters);
        $ekskurPreparationByProker = \App\Utils\Budget\BudgetStat::getHonorEkskurBudgetPerProgramKerja(array_replace($ekskurHonorFilters, ['approved_reporting' => false]));
        if ($filterBudgetPhase === 'preparation') {
            $ekskurHonorsByProker = $ekskurPreparationByProker;
        }

        foreach ($programKerjas as $programKerja) {
            $projectAmounts = $programKerja->tanggalPelaksanaanKegiatan->map(function ($event) use ($eventBudgets) {
                $amounts = $eventBudgets->get($event->id);
                if ($amounts === null) {
                    throw new \DomainException('Agregat event tidak tersedia dalam cakupan rekap.');
                }
                return $amounts;
            });
            $valSpp = BudgetAmount::sum($projectAmounts->pluck('spp'));
            $valBos = BudgetAmount::sum($projectAmounts->pluck('bos'));
            $totalBudget = BudgetAmount::sum($projectAmounts->pluck('selected'));
            // Honor Ekskur (didanai dari SPP Yayasan untuk project ekskur dengan resolusi bentrok transport yang sinkron)
            if (in_array($filterBudgetPhase, ['preparation', 'realisasi', 'reporting'])) {
                $ekskurHonor = (float) ($ekskurHonorsByProker->get($programKerja->id) ?? 0.0);
                if ($ekskurHonor > 0) {
                    if (!$onlyBos && !$onlyInvestasi) {
                        $valSpp += $ekskurHonor;
                        $totalBudget += $ekskurHonor;
                    }
                }
            }

            $programKerja->custom_total_budget = $totalBudget;
            $programKerja->custom_val_spp = $onlyBos ? 0.0 : $valSpp;
            $programKerja->custom_val_bos = $excludeBos ? 0.0 : $valBos;
            $programKerja->has_custom_budget = true;
        }

        if ($onlyBudgeted) {
            $programKerjas = $programKerjas->filter(function ($pk) {
                // Keep budgeted events with zero in the selected phase: planning,
                // cash returns and the remaining budget still depend on them.
                return $pk->tanggalPelaksanaanKegiatan->isNotEmpty()
                    || (float) $pk->custom_total_budget > 0;
            })->values();
        }

        // Tentukan tahun ajaran yang ditampilkan
        $selectedTahunAjaran = 'Semua Tahun Ajaran';
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $tahunPelajaranObj = TahunPelajaran::find($filterTahunAjaran);
            if ($tahunPelajaranObj) {
                $selectedTahunAjaran = $tahunPelajaranObj->tahun_pelajaran ?? '2026/2027';
            }
        }

        // Hitung rekonsiliasi kas & honor terpusat unit (Bina Prestasi & Pendalaman Materi)
        // Filter event IDs sesuai sumber dana aktif agar konsisten dengan Scorecard Dashboard Anggaran
        $allEventIds = $programKerjas->flatMap(fn ($project) => $project->tanggalPelaksanaanKegiatan->pluck('id'))->unique()->values()->all();

        $cashInStats = \App\Utils\Budget\BudgetPhaseCalculator::getTotalCashInForEvents($allEventIds);
        $defisitStats = \App\Utils\Budget\BudgetPhaseCalculator::getTotalDefisitForEvents($allEventIds);
        $totalCashIn = (float) $cashInStats['total'];
        $totalDefisit = (float) $defisitStats['total'];

        $unitHonors = 0.0;
        $extraHonorFilters = [
            'tahun_pelajaran' => $filterTahunAjaran !== 'all' ? $filterTahunAjaran : null,
            'organization_id' => $filterOrganization !== 'all' ? (int) $filterOrganization : null,
            'only_bos' => $onlyBos,
            'only_investasi' => $onlyInvestasi,
            'approved_reporting' => $approvedReporting,
        ];
        // Honor rutin non-event tidak termasuk cakupan perbandingan Design/Planning event.
        $extraHonorPhases = $selisihBudget ? collect() : \App\Utils\Budget\BudgetStat::getBinaPrestasiAndPendalamanMateriBudgetPhases($extraHonorFilters);
        $unitHonors = (float) $extraHonorPhases->sum(in_array($filterBudgetPhase, ['reporting', 'realisasi'], true) ? 'pelaporan' : 'persiapan');

        $subTotalSemuaProject = BudgetAmount::sum($programKerjas->pluck('custom_total_budget'));
        $totalSppSemuaProject = BudgetAmount::sum($programKerjas->pluck('custom_val_spp'));
        $totalBosSemuaProject = BudgetAmount::sum($programKerjas->pluck('custom_val_bos'));

        // Hitung total alokasi planning dan persiapan gross untuk sinkronisasi rekonsiliasi kas & sisa budget (Scorecard)
        if ($filterBudgetPhase === 'planning' || $filterBudgetPhase === 'all') {
            $totalPlanningSemuaProject = $subTotalSemuaProject;
        } else {
            $totalPlanningSemuaProject = 0.0;
            foreach ($programKerjas as $pk) {
                foreach ($pk->tanggalPelaksanaanKegiatan as $ev) {
                    $totalPlanningSemuaProject += $eventBudgets->get($ev->id)['planning'];
                }
            }
        }

        if ($filterBudgetPhase === 'preparation') {
            $totalPersiapanProker = $subTotalSemuaProject;
        } else {
            $totalPersiapanProker = 0.0;
            foreach ($programKerjas as $pk) {
                foreach ($pk->tanggalPelaksanaanKegiatan as $ev) {
                    $totalPersiapanProker += $eventBudgets->get($ev->id)['preparation'];
                }
                if (!$onlyBos && !$onlyInvestasi) {
                    $totalPersiapanProker += (float) ($ekskurPreparationByProker->get($pk->id) ?? 0.0);
                }
            }
        }

        $totalPersiapanGross = $totalPersiapanProker + (float) $extraHonorPhases->sum('persiapan');
        $danaKeluarBersih = max(0.0, $totalPersiapanGross - $totalCashIn + $totalDefisit);
        $sisaBudgetTersedia = max(0.0, $totalPlanningSemuaProject - $danaKeluarBersih);

        $allocationLines = \App\Utils\Budget\BudgetStat::getAllocationPhases([
            'program_kerja_ids' => $programKerjas->pluck('id')->all(),
            'tahun_pelajaran' => $filterTahunAjaran,
            'strict_planning' => $strictPlanning,
            ...$exclusions,
        ]);
        $reconciliation = \App\Utils\Budget\BudgetReconciliation::fromLines(
            $selisihBudget ? $allocationLines->whereIn('event_id', $allEventIds) : $allocationLines
        );

        $phaseBreakdown = null;
        if (in_array($filterBudgetPhase, ['preparation', 'reporting', 'realisasi'], true)) {
            $keys = $filterBudgetPhase === 'preparation' ? ['cash', 'non_cash', 'event_honor'] : ['lpj', 'event_honor'];
            $phaseBreakdown = [];
            foreach ($keys as $key) {
                $phaseBreakdown[$key] = BudgetAmount::sum(collect($allEventIds)->map(fn ($id) => $eventBudgets->get($id)['components'][$key]));
            }
            $phaseBreakdown['ekskur'] = (!$onlyBos && !$onlyInvestasi)
                ? BudgetAmount::sum($programKerjas->map(fn ($pk) => (float) $ekskurHonorsByProker->get($pk->id, 0.0))) : 0.0;
            $phaseBreakdown['central_honor'] = $unitHonors;
            $phaseBreakdown['total'] = BudgetAmount::sum([$subTotalSemuaProject, $unitHonors]);
        }
        $recapDetails = null;
        if ($detailLevel !== 'project') {
            $operationalPhase = in_array($filterBudgetPhase, ['preparation', 'reporting', 'realisasi'], true);
            $recapDetails = app(RekapBudgetDetails::class)->build(
                $programKerjas, $eventBudgets, $filterBudgetPhase, $detailLevel, $excludeBos, $onlyBos,
                $approvedPreparation, $approvedReporting,
                $operationalPhase && !$onlyBos && !$onlyInvestasi ? $ekskurHonorsByProker : collect(),
                $operationalPhase ? $extraHonorPhases : collect()
            );
            $expectedDetailTotal = $operationalPhase ? $phaseBreakdown['total'] : $subTotalSemuaProject;
            if (abs($recapDetails['total'] - $expectedDetailTotal) >= 0.0001) {
                throw new \DomainException('Grand total rincian tidak cocok dengan ringkasan project.');
            }
        }
        // Data yang dikirim ke view PDF, Excel, dan Preview Web
        $viewData = [
            'detailLevel' => $detailLevel,
            'recapDetails' => $recapDetails,
            'phaseBreakdown' => $phaseBreakdown,
            'selectedBudgetSourceLabel' => ($onlyBos ? 'BOS' : ($excludeBos ? 'Non-BOS' : 'Semua sumber')).' / '.($onlyInvestasi ? 'Investasi' : ($excludeInvestasi ? 'Non-investasi' : 'Semua kategori')),
            'recordedDisbursements' => $filterBudgetPhase === 'preparation' ? \App\Utils\Budget\BudgetPhaseCalculator::getRecordedDisbursements(
                \App\Models\TanggalPelaksanaanKegiatan::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->whereIn('id', $programKerjas->flatMap(fn ($pk) => $pk->tanggalPelaksanaanKegiatan->pluck('id'))->unique()->all()),
                $excludeBos,
                $onlyBos
            ) : null,
            'budgetReconciliation' => $reconciliation,
            'programKerjas' => $programKerjas,
            'organization' => $organizations,
            'organizations' => $organizations,
            'tahunPelajaran' => $tahunAjarans,
            'tahunAjarans' => $tahunAjarans,
            'tahunAjaran' => $selectedTahunAjaran,
            'filterBudgetPhase' => $filterBudgetPhase,
            'filterTahunAjaran' => $filterTahunAjaran,
            'filterBudgetFilter' => $filterBudgetFilter,
            'strictPlanning' => $strictPlanning,
            'approvedPreparation' => $approvedPreparation,
            'approvedReporting' => $approvedReporting,
            'selisihBudget' => $selisihBudget,
            'filterOrganization' => $filterOrganization,
            'selectedOrganizationLabel' => $filterOrganization === 'all'
                ? 'Seluruh Unit'
                : $organizations->firstWhere('id', (int) $filterOrganization)?->nama_organization,
            'filterStatus' => $filterStatus,
            'filterInvestasi' => $filterInvestasi,
            'filterOnlyBudgeted' => $onlyBudgeted ? '1' : '0',
            'statusApproval' => $statusApproval,
            'totalCashIn' => $totalCashIn,
            'totalDefisit' => $totalDefisit,
            'unitHonors' => $unitHonors,
            'subTotalSemuaProject' => $subTotalSemuaProject,
            'totalSppSemuaProject' => $totalSppSemuaProject,
            'totalBosSemuaProject' => $totalBosSemuaProject,
            'totalPersiapanGross' => $totalPersiapanGross,
            'totalPlanningSemuaProject' => $totalPlanningSemuaProject,
            'danaKeluarBersih' => $danaKeluarBersih,
            'sisaBudgetTersedia' => $sisaBudgetTersedia,
        ];

        // Jika parameter cetak=pdf, generate PDF
        if ($request->has('cetak') && $request->cetak == 'pdf') {
            $pdf = Pdf::loadView('pdf.rekap-program-kerja', $viewData)
                ->setPaper('a4', 'landscape')
                ->setOption('margin-top', 10)
                ->setOption('margin-right', 10)
                ->setOption('margin-bottom', 10)
                ->setOption('margin-left', 10);

            return $pdf->stream('Rekap_Program_Kerja_' . date('Y-m-d') . '.pdf');
        }

        // Jika parameter cetak=excel, generate Excel
        if ($request->has('cetak') && $request->cetak == 'excel') {
            $export = $detailLevel === 'project' ? new RekapProgramKerjaExport($viewData) : new \App\Exports\RekapProgramKerjaWorkbook($viewData);
            return Excel::download($export, 'Rekap_Program_Kerja_' . date('Y-m-d') . '.xlsx');
        }

        // Tampilkan halaman view dengan filter dan preview
        return view('cetak.rekap-program-kerja', $viewData);
    }

    /**
     * Menampilkan halaman rekap latar belakang & kebutuhan isu dengan filter dan preview data
     * Atau generate PDF jika parameter cetak=pdf / Excel jika cetak=excel
     */
    public function cetakRekapLatarBelakang(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 403);
        $tahunAjarans = TahunPelajaran::all();
        if ($user->hasRole(['PLH', 'SUPER_ADMIN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $organizations = Organization::yangDitampilkan()->get();
        } else {
            $organizations = Organization::yangDitampilkan()->whereIn('id', $user->organizationIds())->get();
        }
        $statusApproval = StatusApproval::getOptions();
        $kategoriOutcomes = KategoriOutcome::orderBy('id', 'asc')->get();

        // Ambil nilai filter dari request (tanpa filterInvestasi & filterBudgetPhase)
        $filterOrganization = $request->input('organization', 'all');
        abort_unless(
            $filterOrganization === 'all' || (is_scalar($filterOrganization)
                && preg_match('/^[1-9][0-9]*$/D', (string) $filterOrganization)
                && $organizations->contains('id', (int) $filterOrganization)),
            403,
            'Unit yang dipilih tidak tersedia atau tidak dapat diakses.'
        );
        $latestTahunPelajaran = TahunPelajaran::orderBy('id', 'desc')->first();
        $filterTahunAjaran = $request->input('tahun_ajaran', $latestTahunPelajaran?->id ?? 'all');
        $filterStatus = $request->input('status_approval', StatusApproval::DIAPPROVE_PLH->value);
        $showStatusApproval = $request->boolean('show_status_approval', false);

        $filterKategoriOutcome = $request->input('kategori_outcome', 'all');
        abort_unless(
            $filterKategoriOutcome === 'all' || (is_scalar($filterKategoriOutcome)
                && preg_match('/^[1-9][0-9]*$/D', (string) $filterKategoriOutcome)
                && $kategoriOutcomes->contains('id', (int) $filterKategoriOutcome)),
            404,
            'Kategori outcome yang dipilih tidak valid.'
        );
        $showOutcome = $request->boolean('show_outcome', false);

        $query = ProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->with([
            'organization',
            'kategoriOutcome',
            'outcome' => fn($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class),
            'aktor.employee',
            'aktor.darci',
        ]);

        $query = \App\Utils\Database\QueryUtils::applyAccessControl($query);

        // Apply filter organization jika ada
        if ($filterOrganization && $filterOrganization != 'all') {
            $query->where('id_organization', $filterOrganization);
        }

        // Apply filter tahun ajaran jika ada
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $query->where('id_tahun_pelajaran', $filterTahunAjaran);
        }

        // Apply filter status jika ada
        if (filled($filterStatus) && $filterStatus != 'all') {
            $query->where('status_approval', $filterStatus);
        }

        // Apply filter kategori outcome jika ada
        if (filled($filterKategoriOutcome) && $filterKategoriOutcome != 'all') {
            $query->where('id_kategori_outcome', (int) $filterKategoriOutcome);
        }

        // Subquery untuk mendapatkan nama organization
        $programKerjas = $query
            ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->select('program_kerja.*')
            ->orderBy('organization.nama_organization', 'asc')
            ->orderBy('program_kerja.nama_program_kerja', 'asc')
            ->get();

        // Tentukan tahun ajaran yang ditampilkan
        $selectedTahunAjaran = 'Semua Tahun Ajaran';
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $tahunPelajaranObj = TahunPelajaran::find($filterTahunAjaran);
            if ($tahunPelajaranObj) {
                $selectedTahunAjaran = $tahunPelajaranObj->tahun_pelajaran ?? '2026/2027';
            }
        }

        // Jika parameter cetak=pdf, generate PDF
        if ($request->has('cetak') && $request->cetak == 'pdf') {
            $data = [
                'programKerjas' => $programKerjas,
                'organization' => $organizations,
                'tahunPelajaran' => $tahunAjarans,
                'tahunAjaran' => $selectedTahunAjaran,
                'filterTahunAjaran' => $filterTahunAjaran,
                'showStatusApproval' => $showStatusApproval,
                'showOutcome' => $showOutcome,
            ];

            $pdf = Pdf::loadView('pdf.rekap-program-kerja-latar-belakang', $data)
                ->setPaper('a4', 'landscape')
                ->setOption('margin-top', 10)
                ->setOption('margin-right', 10)
                ->setOption('margin-bottom', 10)
                ->setOption('margin-left', 10);

            return $pdf->stream('Rekap_Latar_Belakang_Project_' . date('Y-m-d') . '.pdf');
        }

        // Jika parameter cetak=excel, generate Excel
        if ($request->has('cetak') && $request->cetak == 'excel') {
            $selectedOrgName = 'Semua Unit/Divisi';
            if ($filterOrganization && $filterOrganization != 'all') {
                $orgObj = $organizations->firstWhere('id', $filterOrganization);
                if ($orgObj) {
                    $selectedOrgName = $orgObj->nama_organization;
                }
            }

            $selectedStatusLabel = 'Semua Status';
            if (filled($filterStatus) && $filterStatus != 'all' && isset($statusApproval[$filterStatus])) {
                $selectedStatusLabel = $statusApproval[$filterStatus];
            }

            $selectedKategoriOutcomeLabel = 'Semua Kategori Outcome';
            if (filled($filterKategoriOutcome) && $filterKategoriOutcome != 'all') {
                $katObj = $kategoriOutcomes->firstWhere('id', (int) $filterKategoriOutcome);
                if ($katObj) {
                    $selectedKategoriOutcomeLabel = $katObj->kategori_outcome;
                }
            }

            $data = [
                'programKerjas' => $programKerjas,
                'organization' => $organizations,
                'tahunPelajaran' => $tahunAjarans,
                'tahunAjaran' => $selectedTahunAjaran,
                'filterTahunAjaran' => $filterTahunAjaran,
                'selectedOrganizationName' => $selectedOrgName,
                'selectedStatusLabel' => $selectedStatusLabel,
                'selectedKategoriOutcomeLabel' => $selectedKategoriOutcomeLabel,
                'showStatusApproval' => $showStatusApproval,
                'showOutcome' => $showOutcome,
            ];

            return Excel::download(new RekapProgramKerjaLatarBelakangExport($data), 'Rekap_Latar_Belakang_Project_' . date('Y-m-d') . '.xlsx');
        }

        // Tampilkan halaman view dengan filter dan preview
        return view('cetak.rekap-program-kerja-latar-belakang', [
            'tahunAjarans' => $tahunAjarans,
            'organizations' => $organizations,
            'kategoriOutcomes' => $kategoriOutcomes,
            'programKerjas' => $programKerjas,
            'filterOrganization' => $filterOrganization,
            'filterTahunAjaran' => $filterTahunAjaran,
            'filterStatus' => $filterStatus,
            'filterKategoriOutcome' => $filterKategoriOutcome,
            'statusApproval' => $statusApproval,
            'showStatusApproval' => $showStatusApproval,
            'showOutcome' => $showOutcome,
        ]);
    }

    public function cetakPengembanganProject()
    {
        $records = ProgramKerja::whereHas('prokerPengembanganPembinaanHR')
            ->latest()
            ->get();

        $pdf = Pdf::loadView('pdf.pengembangan-project', [
            'records' => $records,
            'title' => 'Laporan Project Pengembangan',
        ]);

        $pdf->setPaper('a4', 'landscape');

        return $pdf->stream('Laporan-Pengembangan.pdf');
    }

    public function exportSemuaProgramKerja(Request $request)
    {
        $user = Auth::user();

        // 1. Ambil data dropdown sesuai hak akses user
        if ($user->hasRole(['PLH', 'SUPER_ADMIN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $organizations = Organization::yangPerluDitampilkan()->pluck('nama_organization', 'id');
        } else {
            $organizations = Organization::yangPerluDitampilkan()
                ->whereIn('id', $user->organizationIds())
                ->pluck('nama_organization', 'id');
        }

        // 2. Cek apakah ini action untuk cetak PDF
        if ($request->has('cetak') && $request->cetak == 'pdf') {

            // Cegah timeout & out of memory HANYA saat generate PDF
            ini_set('max_execution_time', 500);
            ini_set('memory_limit', '2G');

            // Pindahkan query data KE DALAM SINI agar tidak membebani load view halaman biasa
            $query = ProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->with([
                'tahunPelajaran',
                'organization',
                'programOrganization',
                'kategoriOutcome',
                'tujuanStrategis',
                'kategoriProgramKerja',
                'outcome.indikatorOutcome',
                'outcome.outputOutcome',
                'tanggalPelaksanaanKegiatan.sasaranPeserta.jenjang',
                'faseProgramKerja.aktivitasKunci',
                'aktor.employee',
                'aktor.darci',
                'aktor.peran',
            ]);

            $query = \App\Utils\Database\QueryUtils::applyAccessControl($query);

            if ($request->filled('id_organization')) {
                $requestedOrg = (int) $request->id_organization;
                if ($user->hasRole(['PLH', 'SUPER_ADMIN', 'YAYASAN', 'PENGURUS_YAYASAN']) || in_array($requestedOrg, array_map('intval', $user->organizationIds()), true)) {
                    $query->where('id_organization', $requestedOrg);
                }
            }

            $programKerjas = $query->get();

            // Ubah bagian pengecekan data kosong di Controller menjadi:
            if ($programKerjas->isEmpty()) {
                return response(
                    "<script>
            alert('Tidak ada data Program Kerja untuk Organisasi ini.');
            window.close(); // Otomatis menutup tab baru
        </script>"
                );
            }

            $programKerjas->transform(function ($item) {
                $result = app(BudgetItemCounter::class)->count($item->id);

                $item->pic_project = ProgramKerjaPicPicker::get($item) ?? 'Belum di set';
                $item['budgetGroupedTanggalPelaksanaanKegiatan'] = $result['tanggalPelaksanaanGrouped'];
                $item['total_budget'] = $result['total_budget'];

                return $item;
            });

            $groupedProgramKerja = $programKerjas->groupBy(function ($item) {
                return $item->organization->nama_organization ?? 'Tanpa Unit / Divisi';
            });

            $pdf = Pdf::loadView('pdf.program-kerja-export-all', [
                'groupedProgramKerja' => $groupedProgramKerja,
            ]);

            $pdf->setPaper('a4', 'landscape');

            $namaFile = "Project_Export_" . now()->format('Y_m_d_H_i_s') . ".pdf";
            return $pdf->stream($namaFile);
        }

        // 3. Jika request BUKAN cetak pdf, tampilkan View untuk filter saja
        return view('cetak.cetak-all-data-project', [
            'organizations' => $organizations,
        ]);
    }
}
