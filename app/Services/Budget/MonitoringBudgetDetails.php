<?php

namespace App\Services\Budget;

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Models\AnggaranProgramKerja;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\TahunPelajaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Utils\Budget\BudgetPhaseCalculator as Calculator;
use App\Utils\Database\QueryUtils;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Filtered Monitoring drill-down and its exports; legacy approval modals retain their contract. */
final class MonitoringBudgetDetails
{
    public const PHASES = ['design', 'planning', 'preparation', 'reporting'];

    public function filters(array $input): array
    {
        $organization = $input['organization_id'] ?? null;
        $validated = Validator::make([
            'tahun_pelajaran' => $input['tahun_pelajaran'] ?? TahunPelajaran::currentId(),
            'organization_id' => blank($organization) || $organization === 'all' ? null : $organization,
            'budget_filter' => $input['budget_filter'] ?? 'exclude_all',
            'only_approved_plh' => $input['only_approved_plh'] ?? true,
            'strict_planning' => $input['strict_planning'] ?? false,
            'approved_preparation' => $input['approved_preparation'] ?? true,
            'approved_reporting' => $input['approved_reporting'] ?? true,
            'only_budgeted' => $input['only_budgeted'] ?? true,
            'selisih_budget' => $input['selisih_budget'] ?? false,
        ], [
            'tahun_pelajaran' => ['required', 'integer', Rule::exists('tahun_pelajaran', 'id')],
            'organization_id' => ['nullable', 'integer', Rule::exists('organization', 'id')],
            'budget_filter' => ['required', Rule::in(['exclude_all', 'exclude_bos', 'exclude_investasi', 'show_all', 'only_bos', 'only_investasi', 'only_bos_investasi'])],
            'only_approved_plh' => ['required', 'boolean'],
            'strict_planning' => ['required', 'boolean'],
            'approved_preparation' => ['required', 'boolean'],
            'approved_reporting' => ['required', 'boolean'],
            'only_budgeted' => ['required', 'boolean'],
            'selisih_budget' => ['required', 'boolean'],
        ])->validate();
        $validated['organization_id'] = Calculator::resolveOrganizationId($validated['organization_id']);

        return $validated;
    }

    public function build(int $eventId, string $phase, array $input): array
    {
        abort_unless(auth()->check(), 403);
        abort_unless(in_array($phase, self::PHASES, true), 404);
        $filters = $this->filters($input);
        $source = Calculator::determineExclusions($filters['budget_filter']);
        $eventQuery = TanggalPelaksanaanKegiatan::withoutGlobalScope(ActiveTahunPelajaranScope::class)
            ->whereHas('programKerja', function ($projects) use ($filters) {
                $projects->withoutGlobalScope(ActiveTahunPelajaranScope::class)
                    ->where('id_tahun_pelajaran', $filters['tahun_pelajaran']);
                if ($filters['organization_id'] !== null) {
                    $projects->where('id_organization', $filters['organization_id']);
                }
                if ($filters['only_approved_plh']) {
                    $projects->where('status_approval', StatusApproval::DIAPPROVE_PLH->value);
                }
            });
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        Calculator::applyFilters($eventQuery, $source['exclude_bos'], $source['exclude_investasi'], (bool) $filters['only_budgeted'], $source['only_bos'], $source['only_investasi']);
        if ($filters['selisih_budget']) {
            $design = Calculator::getDesignBudgetSubquery($source['exclude_bos'], $source['only_bos']);
            $planning = Calculator::getPlanningBudgetSubquery($source['exclude_bos'], (bool) $filters['strict_planning'], $source['only_bos']);
            $eventQuery->whereRaw("({$design->toSql()}) != ({$planning->toSql()})", [...$design->getBindings(), ...$planning->getBindings()]);
        }
        $event = $eventQuery->with(['programKerja' => fn ($q) => $q->withoutGlobalScope(ActiveTahunPelajaranScope::class)])
            ->findOrFail($eventId);
        $this->frequencies = DB::table('tanggal_frekuensi_pelaksanaan_projects')
            ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)->get()->keyBy('id')->all();
        $this->lpjStatuses = DB::table('approval_lpj')->whereIn('id_tgl_frekuensi', array_keys($this->frequencies))
            ->get()->groupBy('id_tgl_frekuensi')->map(fn ($items) => $items
            ->map(fn ($item) => StatusApprovalProposal::from((int) $item->status_approved)->getLabel())->unique()->implode(', '))->all();

        $rows = match ($phase) {
            'design' => $this->designRows($eventId, $source),
            'planning' => $this->planningRows($eventId, $source, (bool) $filters['strict_planning']),
            'preparation' => $this->preparationRows($eventId, $source, (bool) $filters['approved_preparation'])
                ->concat($this->honorRows($eventId, $source, false)),
            'reporting' => $this->reportingRows($eventId, $source, (bool) $filters['approved_reporting'])
                ->concat($this->honorRows($eventId, $source, (bool) $filters['approved_reporting'])),
        };
        $total = \App\Utils\Budget\BudgetAmount::sum($rows->pluck('amount'));
        // Query the actual Monitoring expression, not a separately reconstructed scalar helper.
        $check = TanggalPelaksanaanKegiatan::withoutGlobalScope(ActiveTahunPelajaranScope::class)->whereKey($eventId)->select('id');
        match ($phase) {
            'design' => $check->selectSub(Calculator::getDesignBudgetSubquery($source['exclude_bos'], $source['only_bos']), 'phase_total'),
            'planning' => $check->selectSub(Calculator::getPlanningBudgetSubquery($source['exclude_bos'], (bool) $filters['strict_planning'], $source['only_bos']), 'phase_total'),
            'preparation' => $check->selectSub(Calculator::getPersiapanBudgetSubquery($source['exclude_bos'], $source['only_bos'], (bool) $filters['approved_preparation']), 'phase_total')
                ->selectSub(Calculator::getHonorBudgetSubquery($source['exclude_bos'], $source['only_bos'], false), 'honor_total'),
            'reporting' => $check->selectSub(Calculator::getRealisasiBudgetSubquery($source['exclude_bos'], $source['only_bos'], (bool) $filters['approved_reporting']), 'phase_total')
                ->selectSub(Calculator::getHonorBudgetSubquery($source['exclude_bos'], $source['only_bos'], (bool) $filters['approved_reporting']), 'honor_total'),
        };
        $expected = $check->firstOrFail();
        $expectedTotal = (float) $expected->phase_total + (in_array($phase, ['preparation', 'reporting'], true) ? (float) $expected->honor_total : 0);
        if (abs($total - $expectedTotal) > 0.00001) {
            throw new DomainException('Rincian anggaran tidak sama dengan total Monitoring Budget.');
        }

        $groups = $rows->groupBy('group')->map(fn ($items, $label) => [
            'label' => $label, 'rows' => $items->values(), 'total' => \App\Utils\Budget\BudgetAmount::sum($items->pluck('amount')),
        ])->values();

        // Cash movements have no reliable per-item source split; present their event-wide scope explicitly.
        $reconciliation = collect();
        if (in_array($phase, ['preparation', 'reporting'], true)) {
            foreach (['cash_ins' => ['Cash In', 'jumlah_yang_dikembalikan'], 'defisits' => ['Penggantian Defisit', 'jumlah_defisit']] as $table => [$kind, $column]) {
                foreach (DB::table($table)->whereIn('id_tanggal_frekuensi_pelaksanaan_project', array_keys($this->frequencies))->orderBy('id')->get() as $movement) {
                    $reconciliation->push(['kind' => $kind, 'reference' => '#'.$movement->id,
                        'period' => $this->frequencyLabel($movement->id_tanggal_frekuensi_pelaksanaan_project),
                        'amount' => $this->amount($movement->{$column})]);
                }
            }
        }

        $components = $rows->groupBy('kind')->map(fn ($items) => \App\Utils\Budget\BudgetAmount::sum($items->pluck('amount')));

        return compact('phase', 'filters', 'event', 'groups', 'total', 'reconciliation', 'components');
    }

    private function designRows(int $eventId, array $source): Collection
    {
        $rows = collect();
        // Snapshot selection belongs to each BOS/non-BOS bucket, exactly as the calculator.
        foreach ([false, true] as $bos) {
            if (($source['only_bos'] && ! $bos) || ($source['exclude_bos'] && $bos)) {
                continue;
            }
            $snapshot = UpdateAnggaranProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)->where('id_tgl_event', $eventId);
            Calculator::applyBosFilter($snapshot, 'id_sumber_dana', ! $bos, $bos);
            $items = $snapshot->exists() ? $snapshot : AnggaranProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                ->where(fn ($q) => $q->whereNull('input_phase')->orWhere('input_phase', '!=', 'Planning'));
            Calculator::applyBosFilter($items, 'id_sumber_dana', ! $bos, $bos);
            $rows = $rows->concat($items->with(['itemAnggaran', 'sumberDana'])->get()->map(fn ($item) => $this->budgetRow($item, 'RAB awal tingkat event')));
        }

        return $rows;
    }

    private function planningRows(int $eventId, array $source, bool $approved): Collection
    {
        $items = AnggaranProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
            ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
            ->whereIn('id_tanggal_pelaksanaan_kegiatan', Calculator::activePlanningEventIds());
        if ($approved) {
            $items->whereIn('id_tanggal_pelaksanaan_kegiatan', Calculator::approvedPlanningEventIds());
        }
        Calculator::applyBosFilter($items, 'id_sumber_dana', $source['exclude_bos'], $source['only_bos']);

        return $items->with(['itemAnggaran', 'sumberDana'])->get()->map(fn ($item) => $this->budgetRow($item, 'RAB terkini tingkat event'));
    }

    private function budgetRow($item, string $group): array
    {
        return [
            'group' => $group, 'kind' => $item instanceof UpdateAnggaranProgramKerja ? 'Snapshot Design' : 'RAB',
            'reference' => '#'.$item->id, 'item' => $item->itemAnggaran?->nama_item_anggaran ?? 'Item tidak tersedia',
            'source' => $item->sumberDana?->sumber_dana ?? 'Belum diisi (non-BOS)',
            'status' => null, 'note' => $item->keterangan,
            'quantities' => [$item->q1_kuantitas, $item->q2_frekuensi, $item->q3_volume, $item->harga_satuan],
            'amount' => $this->amount($item->total_budget_line),
        ];
    }

    private function eventItems(Builder $query, int $eventId, string $table): Builder
    {
        // Bind the same outer event table referenced by the aggregate's correlated predicates.
        return $query->crossJoin('tanggal_pelaksanaan_kegiatan')
            ->where('tanggal_pelaksanaan_kegiatan.id', $eventId)->select($table.'.*')->orderBy($table.'.id');
    }

    private function preparationRows(int $eventId, array $source, bool $approved): Collection
    {
        $query = Calculator::getPersiapanBudgetItemsQuery($source['exclude_bos'], $source['only_bos'], $approved);

        return $this->eventItems($query, $eventId, 'rincian_item_pencairan_anggarans')
            ->selectRaw(Calculator::persiapanItemAmountSql().' as effective_amount')
            ->with(['anggaranProgramKerja' => fn ($q) => $q->withoutGlobalScope(ActiveTahunPelajaranScope::class)->with(['itemAnggaran', 'sumberDana']),
                'pengajuanPencairanAnggaran' => fn ($q) => $q->withoutGlobalScope(ActiveTahunPelajaranScope::class)])
            ->get()->map(function ($item) {
                $request = $item->pengajuanPencairanAnggaran;
                if ($request === null) {
                    throw new DomainException('Pengajuan pencairan sumber tidak ditemukan.');
                }

                return [
                    'group' => $this->frequencyLabel($request->id_tgl_frekuensi),
                    'kind' => $request->jenis_pencairan_anggaran, 'reference' => 'Pengajuan #'.$request->id.' / rincian #'.$item->id,
                    'item' => $item->anggaranProgramKerja?->itemAnggaran?->nama_item_anggaran ?? 'Item tidak tersedia',
                    'source' => $item->anggaranProgramKerja?->sumberDana?->sumber_dana ?? 'Belum diisi (non-BOS)',
                    'status' => $request->status_approval?->getLabel(),
                    'note' => 'Pengajuan: '.number_format($this->amount($item->jumlah_pengajuan), 2, ',', '.').'. '.$item->keterangan,
                    'quantities' => null, 'amount' => $this->amount($item->effective_amount),
                ];
            });
    }

    private function reportingRows(int $eventId, array $source, bool $approved): Collection
    {
        $query = Calculator::getRealisasiBudgetItemsQuery($source['exclude_bos'], $source['only_bos'], $approved);

        return $this->eventItems($query, $eventId, 'realisasi_anggarans')
            ->with(['itemAnggaran', 'notaRealisasiAnggaran' => fn ($q) => $q->withoutGlobalScope(ActiveTahunPelajaranScope::class)])->get()->map(fn ($item) => [
                'group' => $this->frequencyLabel($item->id_tgl_frekuensi),
                'kind' => 'Realisasi LPJ', 'reference' => 'Realisasi #'.$item->id,
                'item' => $item->itemAnggaran?->nama_item_anggaran ?? 'Item tidak tersedia',
                'source' => null, 'status' => $this->lpjStatus($item->id_tgl_frekuensi),
                'note' => trim(($item->notaRealisasiAnggaran?->nama_nota ?? '').' '.$item->keterangan),
                'evidence_url' => filled($item->notaRealisasiAnggaran?->attachment)
                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->notaRealisasiAnggaran->attachment) : null,
                'quantities' => null, 'amount' => $this->amount($item->total),
            ]);
    }

    private function honorRows(int $eventId, array $source, bool $approved): Collection
    {
        $query = Calculator::getHonorBudgetItemsQuery($source['exclude_bos'], $source['only_bos'], $approved);

        // Load morph source without the active-year scope: the outer event has already been authorized.
        return $this->eventItems($query, $eventId, 'pengajuan_honors')
            ->with(['honorable' => fn ($q) => $q->withoutGlobalScope(ActiveTahunPelajaranScope::class)])
            ->get()->map(function ($request) {
                $honor = $request->honorable;
                if ($honor === null) {
                    throw new DomainException('Sumber pengajuan honor tidak ditemukan.');
                }

                return [
                    // Honor has an administrative month, not a frequency FK. Never duplicate it across schedules.
                    'group' => 'Honor tingkat event / bulan pengajuan '.($request->bulan ?? 'belum diisi'),
                    'kind' => 'Pengajuan honor', 'reference' => 'Honor #'.$request->id,
                    'item' => $honor->nama_employee ?? $honor->kegiatan ?? 'Penerima belum diisi',
                    'source' => null, 'status' => $request->status_approval?->getLabel(),
                    'note' => $honor->keterangan, 'quantities' => null, 'amount' => $this->amount($request->total_amount),
                ];
            });
    }

    private array $frequencies = [];

    private array $lpjStatuses = [];

    private function frequency(int $id): object
    {
        if (! isset($this->frequencies[$id])) {
            throw new DomainException('Frekuensi sumber tidak termasuk event yang diotorisasi.');
        }

        return $this->frequencies[$id];
    }

    private function frequencyLabel(?int $id): string
    {
        if ($id === null) {
            return 'Pengajuan tingkat event / lintas periode';
        }
        $frequency = $this->frequency($id);

        return 'Frekuensi #'.$id.' · '.($frequency->tanggal_mulai === null ? 'Tanggal belum diisi' : Carbon::parse($frequency->tanggal_mulai)->locale('id')->translatedFormat('d F Y'));
    }

    private function lpjStatus(int $frequencyId): string
    {
        return $this->lpjStatuses[$frequencyId] ?? 'Belum diajukan';
    }

    private function amount(mixed $value): float
    {
        if (! is_numeric($value)) {
            throw new DomainException('Nominal sumber anggaran wajib numerik.');
        }

        return (float) $value;
    }
}
