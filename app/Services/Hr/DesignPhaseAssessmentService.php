<?php

namespace App\Services\Hr;

use App\Enums\StatusApproval;
use App\Enums\StatusInputProject;
use App\Models\AnggaranProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\TahunPelajaran;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Spatie\Activitylog\Models\Activity;

class DesignPhaseAssessmentService
{
    public const DEADLINE_MAY_LAST_WEEK = 'may_last_week';

    public const DEADLINE_DESIGN_LOCK_DATE = 'design_lock_date';

    public const DEADLINE_MODES = [
        self::DEADLINE_MAY_LAST_WEEK,
        self::DEADLINE_DESIGN_LOCK_DATE,
    ];

    /**
     * Menghasilkan ringkasan penilaian Fase Desain per unit & Kepala Unit untuk sistem HR.
     *
     * @return array{
     *     tahun_pelajaran: array{id: int, tahun_pelajaran: string|null},
     *     deadline_mode: string,
     *     units: array<int, array<string, mixed>>
     * }
     */
    public function assess(
        int|string|null $tahunPelajaranId = null,
        ?int $organizationId = null,
        string $deadlineMode = self::DEADLINE_MAY_LAST_WEEK,
    ): array {
        if (! in_array($deadlineMode, self::DEADLINE_MODES, true)) {
            throw new InvalidArgumentException("Mode deadline tidak valid: {$deadlineMode}");
        }

        $tahunPelajaran = $this->resolveTahunPelajaran($tahunPelajaranId);

        $orgQuery = Organization::yangDitampilkan()
            ->with(['kepalaUnit.employee'])
            ->orderBy('nama_organization');

        if ($organizationId !== null) {
            $orgQuery->where('id', $organizationId);
        }

        $organizations = $orgQuery->get();
        $orgIds = $organizations->pluck('id')->all();

        if (empty($orgIds)) {
            return [
                'tahun_pelajaran' => [
                    'id' => $tahunPelajaran->id,
                    'tahun_pelajaran' => $tahunPelajaran->tahun_pelajaran,
                ],
                'deadline_mode' => $deadlineMode,
                'units' => [],
            ];
        }

        $projectsByOrg = $this->loadMainProjects($tahunPelajaran->id, $orgIds);
        $approvedBudgetByOrg = $this->loadApprovedMainBudgetByOrg($tahunPelajaran->id, $orgIds);
        $fallbackSubmissionStamps = $this->loadFallbackSubmissionStamps($projectsByOrg->flatten(1));

        $mayDeadline = $this->resolveMayLastWeekDeadline($tahunPelajaran);

        $units = $organizations->map(function (Organization $org) use (
            $projectsByOrg,
            $approvedBudgetByOrg,
            $fallbackSubmissionStamps,
            $deadlineMode,
            $mayDeadline
        ) {
            /** @var Collection<int, ProgramKerja> $projects */
            $projects = $projectsByOrg->get($org->id, collect());

            return $this->buildUnitAssessment(
                org: $org,
                projects: $projects,
                approvedBudgetTotal: (float) ($approvedBudgetByOrg[$org->id] ?? 0.0),
                fallbackSubmissionStamps: $fallbackSubmissionStamps,
                deadlineMode: $deadlineMode,
                mayDeadline: $mayDeadline,
            );
        })->values()->all();

        return [
            'tahun_pelajaran' => [
                'id' => $tahunPelajaran->id,
                'tahun_pelajaran' => $tahunPelajaran->tahun_pelajaran,
            ],
            'deadline_mode' => $deadlineMode,
            'units' => $units,
        ];
    }

    /**
     * @param  array<int, int>  $orgIds
     * @return Collection<int, Collection<int, ProgramKerja>>
     */
    protected function loadMainProjects(int $tahunPelajaranId, array $orgIds): Collection
    {
        return ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
            ->where('id_tahun_pelajaran', $tahunPelajaranId)
            ->where('status_input_project', StatusInputProject::Utama->value)
            ->whereIn('id_organization', $orgIds)
            ->with([
                'outcome.indikatorOutcome',
                'outcome.outputOutcome',
                'tanggalPelaksanaanKegiatan.sasaranPeserta',
                'aktor',
                'faseProgramKerja.aktivitasKunci',
                'anggaranProgramKerja',
            ])
            ->get()
            ->groupBy('id_organization');
    }

    /**
     * Hitung total budget unit hanya dari RKT Utama yang sudah DIAPPROVE_PLH (excl. BOS & Investasi).
     *
     * @param  array<int, int>  $orgIds
     * @return array<int, float>
     */
    protected function loadApprovedMainBudgetByOrg(int $tahunPelajaranId, array $orgIds): array
    {
        $query = AnggaranProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
            ->join('program_kerja', 'anggaran_program_kerja.id_program_kerja', '=', 'program_kerja.id')
            ->whereNotNull('anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan')
            ->whereNull('program_kerja.deleted_at')
            ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaranId)
            ->where('program_kerja.status_input_project', StatusInputProject::Utama->value)
            ->where('program_kerja.status_approval', StatusApproval::DIAPPROVE_PLH->value)
            ->whereIn('program_kerja.id_organization', $orgIds);

        if (Schema::hasTable('sumber_danas')) {
            $query->where(function ($q) {
                $q->whereNull('anggaran_program_kerja.id_sumber_dana')
                    ->orWhereNotIn('anggaran_program_kerja.id_sumber_dana', function ($sub) {
                        $sub->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
            });
        }

        if (Schema::hasTable('program_kerja_investasi')) {
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('program_kerja_investasi')
                    ->whereColumn('program_kerja_investasi.id_program_kerja', 'program_kerja.id');
            });
        }

        return $query
            ->groupBy('program_kerja.id_organization')
            ->selectRaw('program_kerja.id_organization as org_id, SUM(anggaran_program_kerja.total_budget_line) as total_budget')
            ->pluck('total_budget', 'org_id')
            ->map(fn ($value) => (float) $value)
            ->all();
    }

    /**
     * Fallback membaca waktu transisi ke DIAJUKAN_KE_PLH dari activity_log untuk data historis
     * yang belum memiliki kolom stamps_diajukan_ke_plh.
     *
     * @param  Collection<int, ProgramKerja>  $projects
     * @return array<int, Carbon>
     */
    protected function loadFallbackSubmissionStamps(Collection $projects): array
    {
        if (! Schema::hasTable('activity_log')) {
            return [];
        }

        $missingIds = $projects
            ->filter(fn (ProgramKerja $p) => empty($p->stamps_diajukan_ke_plh))
            ->pluck('id')
            ->all();

        if (empty($missingIds)) {
            return [];
        }

        $activities = Activity::query()
            ->where('subject_type', ProgramKerja::class)
            ->whereIn('subject_id', $missingIds)
            ->orderByDesc('created_at')
            ->get(['subject_id', 'properties', 'created_at']);

        $result = [];
        $targetValue = (string) StatusApproval::DIAJUKAN_KE_PLH->value;
        $targetLabel = StatusApproval::DIAJUKAN_KE_PLH->getLabel();

        foreach ($activities as $activity) {
            $subjectId = (int) $activity->subject_id;
            if (isset($result[$subjectId])) {
                continue;
            }

            $rawStatus = data_get($activity->properties, 'attributes.Status Approval')
                ?? data_get($activity->properties, 'attributes.status_approval');

            if ($rawStatus !== null && ((string) $rawStatus === $targetValue || $rawStatus === $targetLabel) && $activity->created_at) {
                $result[$subjectId] = Carbon::parse($activity->created_at);
            }
        }

        return $result;
    }

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    protected function resolveMayLastWeekDeadline(TahunPelajaran $tahunPelajaran): array
    {
        $startYear = $tahunPelajaran->getStartYear();
        if ($startYear <= 0) {
            $startYear = (int) now()->year;
        }

        $end = Carbon::create($startYear, 5, 31, 23, 59, 59);
        $start = Carbon::create($startYear, 5, 25, 0, 0, 0);

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * @param  Collection<int, ProgramKerja>  $projects
     * @param  array<int, Carbon>  $fallbackSubmissionStamps
     * @param  array{start: Carbon, end: Carbon}  $mayDeadline
     * @return array<string, mixed>
     */
    protected function buildUnitAssessment(
        Organization $org,
        Collection $projects,
        float $approvedBudgetTotal,
        array $fallbackSubmissionStamps,
        string $deadlineMode,
        array $mayDeadline,
    ): array {
        // 1. Kepala Unit
        $kuEmployee = $org->kepalaUnit?->employee;
        $kepalaUnit = $kuEmployee ? [
            'id_employee' => $kuEmployee->id,
            'id_employee_ws4' => $kuEmployee->id_employee_ws4,
            'employee_id' => $kuEmployee->employee_id,
            'nama' => $kuEmployee->nama,
            'email' => $kuEmployee->email,
        ] : null;

        // 2. Kelengkapan RKT Utama (sudah DIAPPROVE_PLH dianggap lengkap, selain itu cek isComplete())
        $totalRkt = $projects->count();
        $totalLengkap = $projects->filter(
            fn (ProgramKerja $p) => $p->status_approval === StatusApproval::DIAPPROVE_PLH || $p->isComplete()
        )->count();
        $totalBelumLengkap = $totalRkt - $totalLengkap;
        $persentaseLengkap = $totalRkt > 0 ? round(($totalLengkap / $totalRkt) * 100, 2) : 0.0;

        // 3. Budget Unit vs Plafon Awal
        $plafonAwal = (float) ($org->anggaran_awal ?? 0);
        $anggaranSekarang = (float) ($org->anggaran_organization ?? 0);

        $selisihAnggaranOrg = $anggaranSekarang - $plafonAwal;
        $rasioAnggaranOrg = $plafonAwal > 0 ? round($anggaranSekarang / $plafonAwal, 4) : null;
        $persentasePerubahanAnggaranOrg = $plafonAwal > 0 ? round(($selisihAnggaranOrg / $plafonAwal) * 100, 2) : null;
        $anggaranOrgMelebihiPlafonAwal = $plafonAwal > 0 && $anggaranSekarang > $plafonAwal;

        $selisihBudgetUnit = $approvedBudgetTotal - $plafonAwal;
        $rasioBudgetUnit = $plafonAwal > 0 ? round($approvedBudgetTotal / $plafonAwal, 4) : null;
        $persentasePerubahanBudgetUnit = $plafonAwal > 0 ? round(($selisihBudgetUnit / $plafonAwal) * 100, 2) : null;
        $budgetUnitMelebihiPlafonAwal = $plafonAwal > 0 && $approvedBudgetTotal > $plafonAwal;

        // 4. Waktu Pengajuan Kepala Unit ke Executive Director
        $deadlineStart = null;
        $deadlineAt = null;

        if ($deadlineMode === self::DEADLINE_MAY_LAST_WEEK) {
            $deadlineStart = $mayDeadline['start'];
            $deadlineAt = $mayDeadline['end'];
        } elseif ($deadlineMode === self::DEADLINE_DESIGN_LOCK_DATE && ! empty($org->tanggal_kunci_design_phase)) {
            $deadlineAt = Carbon::parse($org->tanggal_kunci_design_phase)->endOfDay();
        }

        $submissionTimes = collect();
        $totalSudahDiajukanKeEd = 0;
        $totalTepatWaktu = 0;
        $totalTerlambat = 0;

        foreach ($projects as $project) {
            $stamp = $project->stamps_diajukan_ke_plh
                ? Carbon::parse($project->stamps_diajukan_ke_plh)
                : ($fallbackSubmissionStamps[$project->id] ?? null);

            if ($stamp !== null) {
                $totalSudahDiajukanKeEd++;
                $submissionTimes->push($stamp);

                if ($deadlineAt !== null) {
                    if ($stamp->lessThanOrEqualTo($deadlineAt)) {
                        $totalTepatWaktu++;
                    } else {
                        $totalTerlambat++;
                    }
                }
            }
        }

        $totalBelumDiajukanKeEd = $totalRkt - $totalSudahDiajukanKeEd;
        $waktuPertama = $submissionTimes->isNotEmpty()
            ? $submissionTimes->min()->toIso8601String()
            : null;
        $waktuTerakhir = $submissionTimes->isNotEmpty()
            ? $submissionTimes->max()->toIso8601String()
            : null;

        $semuaTepatWaktu = $deadlineAt !== null
            ? ($totalRkt > 0 && $totalBelumDiajukanKeEd === 0 && $totalTerlambat === 0)
            : null;

        return [
            'organization' => [
                'id' => $org->id,
                'nama' => $org->nama_organization,
                'nama_full' => $org->nama_organization_full,
                'kategori' => $org->kategori?->value ?? $org->kategori,
                'tanggal_kunci_design_phase' => $org->tanggal_kunci_design_phase,
            ],
            'kepala_unit' => $kepalaUnit,
            'rkt_utama' => [
                'total_rkt' => $totalRkt,
                'total_lengkap' => $totalLengkap,
                'total_belum_lengkap' => $totalBelumLengkap,
                'persentase_lengkap' => $persentaseLengkap,
                'semua_lengkap' => $totalRkt > 0 && $totalBelumLengkap === 0,
            ],
            'budget_plafon' => [
                'plafon_awal' => $plafonAwal,
                'anggaran_organization_sekarang' => $anggaranSekarang,
                'selisih_anggaran_organization' => $selisihAnggaranOrg,
                'rasio_anggaran_organization' => $rasioAnggaranOrg,
                'persentase_perubahan_anggaran_organization' => $persentasePerubahanAnggaranOrg,
                'anggaran_organization_melebihi_plafon_awal' => $anggaranOrgMelebihiPlafonAwal,
                'total_budget_unit_approved_plh' => $approvedBudgetTotal,
                'selisih_budget_unit' => $selisihBudgetUnit,
                'rasio_budget_unit' => $rasioBudgetUnit,
                'persentase_perubahan_budget_unit' => $persentasePerubahanBudgetUnit,
                'budget_unit_melebihi_plafon_awal' => $budgetUnitMelebihiPlafonAwal,
            ],
            'pengajuan_ke_executive_director' => [
                'deadline_mode' => $deadlineMode,
                'deadline_start' => $deadlineStart?->toIso8601String(),
                'deadline_at' => $deadlineAt?->toIso8601String(),
                'total_sudah_diajukan_ke_ed' => $totalSudahDiajukanKeEd,
                'total_belum_diajukan_ke_ed' => $totalBelumDiajukanKeEd,
                'total_tepat_waktu' => $deadlineAt !== null ? $totalTepatWaktu : null,
                'total_terlambat' => $deadlineAt !== null ? $totalTerlambat : null,
                'waktu_pertama_ajukan_ke_ed' => $waktuPertama,
                'waktu_terakhir_ajukan_ke_ed' => $waktuTerakhir,
                'semua_tepat_waktu' => $semuaTepatWaktu,
            ],
        ];
    }

    /**
     * Menghasilkan format respon seragam penilaian Fase Desain untuk satu unit.
     *
     * @return array<string, mixed>|null
     */
    public function assessUniform(
        int|string $organization,
        int|string|null $tahunPelajaran = null,
        string $deadlineMode = self::DEADLINE_DESIGN_LOCK_DATE,
    ): ?array {
        $organizationId = $this->resolveOrganizationId($organization);
        if ($organizationId === null) {
            return null;
        }

        $result = $this->assess(
            tahunPelajaranId: $tahunPelajaran,
            organizationId: $organizationId,
            deadlineMode: $deadlineMode,
        );

        if (empty($result['units'])) {
            return null;
        }

        $unit = $result['units'][0];
        $rkt = $unit['rkt_utama'];
        $pengajuan = $unit['pengajuan_ke_executive_director'];
        $budget = $unit['budget_plafon'];

        $submitDate = ! empty($pengajuan['waktu_terakhir_ajukan_ke_ed'])
            ? Carbon::parse($pengajuan['waktu_terakhir_ajukan_ke_ed'])->toDateString()
            : null;
        $deadlineDate = ! empty($pengajuan['deadline_at'])
            ? Carbon::parse($pengajuan['deadline_at'])->toDateString()
            : null;

        return [
            'kelengkapan' => [
                'nilai' => $rkt['persentase_lengkap'],
                'satuan' => 'Persentase',
                'details' => [
                    ['judul' => 'Jumlah Program Selesai ' . $rkt['total_lengkap']],
                    ['judul' => 'Total Program ' . $rkt['total_rkt']],
                ],
            ],
            'waktu' => [
                'nilai' => $submitDate,
                'satuan' => 'Selisih',
                'deadline' => $deadlineDate,
                'details' => [
                    ['judul' => 'Tanggal Deadline ' . ($deadlineDate ?? '-')],
                    ['judul' => 'Tanggal Submit ' . ($submitDate ?? '-')],
                ],
            ],
            'ketepatan' => [
                'nilai' => $budget['persentase_perubahan_anggaran_organization'],
                'satuan' => 'Persentase',
                'details' => [
                    ['judul' => 'Total Budget Plafon Unit Rp. ' . FormatAngkaJadiMataUang::rupiah($budget['plafon_awal'], false)],
                    ['judul' => 'Total Yang Di Input Rp. ' . FormatAngkaJadiMataUang::rupiah($budget['anggaran_organization_sekarang'], false)],
                    ['judul' => 'Selisih Rp. ' . FormatAngkaJadiMataUang::rupiah($budget['selisih_anggaran_organization'], false)],
                ],
            ],
        ];
    }

    protected function resolveTahunPelajaran(int|string|null $tahunPelajaran): TahunPelajaran
    {
        if ($tahunPelajaran === null || trim((string) $tahunPelajaran) === '') {
            $resolved = TahunPelajaran::current();
        } else {
            $raw = trim((string) $tahunPelajaran);
            $resolved = ctype_digit($raw)
                ? TahunPelajaran::withoutGlobalScopes()->find((int) $raw)
                : TahunPelajaran::withoutGlobalScopes()
                    ->whereRaw('LOWER(tahun_pelajaran) = ?', [mb_strtolower($raw)])
                    ->first();
        }

        if (! $resolved) {
            throw new InvalidArgumentException('Tahun pelajaran tidak ditemukan.');
        }

        return $resolved;
    }

    protected function resolveOrganizationId(int|string $organization): ?int
    {
        $raw = trim((string) $organization);
        if ($raw === '') {
            return null;
        }

        if (ctype_digit($raw)) {
            return (int) $raw;
        }

        $needle = mb_strtolower($raw);

        $org = Organization::yangDitampilkan()
            ->where(function ($query) use ($needle) {
                $query->whereRaw('LOWER(nama_organization) = ?', [$needle])
                    ->orWhereRaw('LOWER(nama_organization_full) = ?', [$needle]);
            })
            ->first(['id']);

        return $org?->id;
    }
}
