<?php

namespace App\Services\Budget;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetAmount;
use App\Utils\Budget\BudgetPhaseCalculator as Calculator;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Presentation hierarchy over the already filtered recap; never allocates event money to dates. */
final class RekapBudgetDetails
{
    public const LEVELS = ['project' => 'Project', 'event' => 'Event', 'frequency' => 'Tanggal Frekuensi'];

    public function build(Collection $projects, Collection $budgets, string $phase, string $level, bool $excludeBos, bool $onlyBos, bool $approvedPreparation, bool $approvedReporting, Collection $ekskur, Collection $central): array
    {
        abort_unless(auth()->check(), 403);
        if (! in_array($level, ['event', 'frequency'], true) || ! in_array($phase, ['design', 'planning', 'preparation', 'reporting', 'realisasi'], true)) {
            throw new \InvalidArgumentException('Tingkat rincian atau fase rekap tidak dikenal.');
        }
        $operational = in_array($phase, ['preparation', 'reporting', 'realisasi'], true);
        $allowedProjects = ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)->whereKey($projects->pluck('id'));
        QueryUtils::applyAccessControl($allowedProjects);
        abort_unless($allowedProjects->count() === $projects->count(), 403);
        $events = $projects->flatMap(fn ($p) => $p->tanggalPelaksanaanKegiatan)->keyBy('id');
        $allowed = TanggalPelaksanaanKegiatan::withoutGlobalScope(ActiveTahunPelajaranScope::class)->whereKey($events->keys());
        QueryUtils::applyAccessControl($allowed, 'programKerja');
        abort_unless($allowed->count() === $events->count(), 403);
        $rows = $level === 'frequency' && $operational
            ? $this->transactions($events->keys()->all(), $phase, $excludeBos, $onlyBos, $approvedPreparation, $approvedReporting)
            : collect();
        $frequencies = collect();
        $statuses = collect();
        if ($rows->isNotEmpty()) {
            $frequencies = TanggalFrekuensiPelaksanaanProject::withoutGlobalScope(ActiveTahunPelajaranScope::class)
                ->whereIn('id_tanggal_pelaksanaan_kegiatan', $events->keys())->get();
            $siblings = $frequencies->groupBy('id_tanggal_pelaksanaan_kegiatan');
            (new \Illuminate\Database\Eloquent\Collection($events->values()->all()))->load('biWeeklyDates');
            foreach ($events as $event) {
                $event->setRelation('tanggalFrekuensiPelaksanaanProject', $siblings->get($event->id, collect()));
            }
            foreach ($frequencies as $frequency) {
                $frequency->setRelation('tanggalPelaksanaanKegiatan', $events->get($frequency->id_tanggal_pelaksanaan_kegiatan));
            }
            $frequencies = $frequencies->keyBy('id');
            $statuses = DB::table('approval_lpj')->whereIn('id_tgl_frekuensi', $rows->pluck('frequency_id')->filter()->unique())->get()
                ->groupBy('id_tgl_frekuensi')->map(fn ($items) => $items->map(fn ($a) => StatusApprovalProposal::from((int) $a->status_approved)->getLabel())->unique()->implode(', '));
        }
        $rowsByEvent = $rows->groupBy('event_id');
        $result = $projects->map(function ($project) use ($events, $budgets, $rowsByEvent, $frequencies, $statuses, $level, $operational, $ekskur) {
            $eventDetails = $project->tanggalPelaksanaanKegiatan->map(function ($event) use ($budgets, $rowsByEvent, $frequencies, $statuses, $level, $operational) {
                $budget = $budgets->get($event->id);
                if ($budget === null) {
                    throw new \DomainException('Agregat event sumber tidak tersedia.');
                }
                $items = $rowsByEvent->get($event->id, collect())->map(function ($row) use ($event, $frequencies, $statuses) {
                    if ($row['frequency_id'] !== null) {
                        $frequency = $frequencies->get($row['frequency_id']);
                        if ($frequency === null || (int) $frequency->id_tanggal_pelaksanaan_kegiatan !== (int) $event->id) {
                            throw new \DomainException('Frekuensi transaksi tidak sesuai event sumber: '.$row['reference']);
                        }
                        $row['scope'] = 'Frekuensi #'.$frequency->id.' / '.DisplayJadwalPelaksanaan::getDetailState($frequency);
                        $row['sort'] = $frequency->tanggal_mulai;
                        if ($row['kind'] === 'Realisasi nota LPJ') {
                            $row['status'] = $statuses->get($frequency->id, 'Approval LPJ belum tersedia');
                        }
                    }
                    return $row;
                });
                if ($level === 'frequency' && $operational) {
                    $this->assertTotal(BudgetAmount::sum($items->pluck('amount')), $budget['selected'], 'event #'.$event->id);
                }
                $groups = $items->sortBy(fn ($row) => [$row['frequency_id'] === null ? 1 : 0, $row['sort'], $row['reference']])->groupBy('scope')->map(fn ($group, $scope) => [
                    'scope' => $scope, 'rows' => $group->values(), 'total' => BudgetAmount::sum($group->pluck('amount')),
                ])->values();
                return ['id' => $event->id, 'name' => $event->nama_kegiatan, 'total' => $budget['selected'], 'groups' => $groups];
            })->values();
            $projectHonor = (float) $ekskur->get($project->id, 0.0); // No honor submissions means an empty sum.
            $this->assertTotal(BudgetAmount::sum([...$eventDetails->pluck('total')->all(), $projectHonor]), (float) $project->custom_total_budget, 'project #'.$project->id);
            return ['id' => $project->id, 'name' => $project->nama_program_kerja, 'unit' => $project->organization?->nama_organization,
                'events' => $eventDetails, 'project_honor' => $projectHonor, 'total' => (float) $project->custom_total_budget];
        })->values();
        $centralRows = $operational ? $central->map(fn ($row) => [
            'scope' => $row['source_label'], 'kind' => 'Honor terpusat Bina Prestasi & PM',
            'reference' => 'Pengajuan honor rutin non-event', 'status' => 'Sesuai filter approval fase',
            'amount' => (float) $row[in_array($phase, ['reporting', 'realisasi'], true) ? 'pelaporan' : 'persiapan'],
        ])->values() : collect();

        return ['level' => $level, 'phase' => $phase, 'projects' => $result, 'central' => $centralRows,
            'total' => BudgetAmount::sum([...$result->pluck('total')->all(), ...$centralRows->pluck('amount')->all()])];
    }

    private function transactions(array $eventIds, string $phase, bool $excludeBos, bool $onlyBos, bool $approvedPreparation, bool $approvedReporting): Collection
    {
        if ($eventIds === []) {
            return collect();
        }
        $rows = collect();
        if ($phase === 'preparation') {
            $items = Calculator::getPersiapanBudgetItemsQuery($excludeBos, $onlyBos, $approvedPreparation, null, true)
                ->crossJoin('tanggal_pelaksanaan_kegiatan')->whereIn('tanggal_pelaksanaan_kegiatan.id', $eventIds)
                ->select('rincian_item_pencairan_anggarans.*', 'tanggal_pelaksanaan_kegiatan.id as rekap_event_id',
                    'pengajuan_pencairan_anggarans.id_tgl_frekuensi as rekap_frequency_id', 'pengajuan_pencairan_anggarans.jenis_pencairan_anggaran as rekap_kind',
                    'pengajuan_pencairan_anggarans.status_approval as rekap_status')
                ->selectRaw(Calculator::persiapanItemAmountSql().' as rekap_amount')->orderBy('rincian_item_pencairan_anggarans.id')->get();
            foreach ($items as $item) {
                // A zero-value item contributes zero, including a zero-value Cash request.
                $amount = $item->rekap_amount === null && $item->jumlah_pengajuan !== null && (float) $item->jumlah_pengajuan === 0.0 ? 0.0 : $item->rekap_amount;
                $rows->push($this->row($item->rekap_event_id, $item->rekap_frequency_id, $item->rekap_kind,
                    'Pengajuan #'.$item->id_pencairan_anggaran.' / rincian #'.$item->id,
                    StatusApprovalPencairanAnggaran::from((int) $item->rekap_status)->getLabel(), $amount));
            }
        } else {
            $items = Calculator::getRealisasiBudgetItemsQuery($excludeBos, $onlyBos, $approvedReporting)
                ->crossJoin('tanggal_pelaksanaan_kegiatan')->whereIn('tanggal_pelaksanaan_kegiatan.id', $eventIds)
                ->select('realisasi_anggarans.*', 'tanggal_pelaksanaan_kegiatan.id as rekap_event_id')->orderBy('realisasi_anggarans.id')->get();
            foreach ($items as $item) {
                $rows->push($this->row($item->rekap_event_id, $item->id_tgl_frekuensi, 'Realisasi nota LPJ', 'Realisasi #'.$item->id, null, $item->total));
            }
        }
        $honors = Calculator::getHonorBudgetItemsQuery($excludeBos, $onlyBos, $phase === 'preparation' ? false : $approvedReporting, true)
            ->crossJoin('tanggal_pelaksanaan_kegiatan')->whereIn('tanggal_pelaksanaan_kegiatan.id', $eventIds)
            ->select('pengajuan_honors.*', 'tanggal_pelaksanaan_kegiatan.id as rekap_event_id')->orderBy('pengajuan_honors.id')->get();
        foreach ($honors as $honor) {
            $row = $this->row($honor->rekap_event_id, null, 'Pengajuan honor event', 'Honor #'.$honor->id,
                StatusApprovalProposal::from((int) $honor->getRawOriginal('status_approval'))->getLabel(), $honor->total_amount);
            $row['scope'] = 'Honor tingkat event / bulan '.($honor->bulan === null ? 'belum diisi' : $honor->bulan).' / tahun '.($honor->tahun === null ? 'belum diisi' : $honor->tahun);
            $rows->push($row);
        }
        return $rows;
    }

    private function row(int $eventId, ?int $frequencyId, string $kind, string $reference, ?string $status, mixed $amount): array
    {
        if (! is_numeric($amount) || ! is_finite((float) $amount)) {
            throw new \DomainException('Nominal sumber tidak dapat dihitung: '.$reference);
        }
        return ['event_id' => $eventId, 'frequency_id' => $frequencyId, 'scope' => 'Tingkat event / belum terkait frekuensi',
            'sort' => null, 'kind' => $kind, 'reference' => $reference, 'status' => $status, 'amount' => (float) $amount];
    }

    private function assertTotal(float $actual, float $expected, string $scope): void
    {
        if (abs($actual - $expected) >= 0.0001) {
            throw new \DomainException('Rincian tidak cocok dengan subtotal '.$scope.'.');
        }
    }
}
