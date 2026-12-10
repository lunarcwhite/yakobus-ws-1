<?php

namespace App\Services\Budget;

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\ProgramKerja;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\TahunPelajaran;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Database\QueryUtils;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** One source of truth for the Preparation page, drill-down, PDF and workbook. */
final class PreparationBudgetReport
{
    public const ROLES = ['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN', 'KEPALA_UNIT', 'UNIT', 'MANAJEMEN', 'PIC', 'PIC_EVENT', 'PIC_LINIMASA', 'PURCHASING'];

    public static function authorize(): void
    {
        abort_unless(config('budget.preparation_dashboard_enabled', false) && auth()->user()?->hasAnyRole(self::ROLES), 403);
    }

    public function filters(array $input): array
    {
        self::authorize();
        $data = Validator::make($input, [
            'tahun_pelajaran' => ['required', 'integer', Rule::exists('tahun_pelajaran', 'id')],
            'organization_id' => ['nullable', 'integer', Rule::exists('organization', 'id')],
            'only_approved_plh' => ['required', 'boolean'],
            'strict_planning' => ['required', 'boolean'],
            'search' => ['nullable', 'string', 'max:200'],
            // These filters have deliberately not been carried to the new page.
            'budget_filter' => ['prohibited'],
            'exclude_bos' => ['prohibited'],
            'only_bos' => ['prohibited'],
            'exclude_investasi' => ['prohibited'],
            'only_investasi' => ['prohibited'],
        ])->validate();
        $org = filled($data['organization_id'] ?? null) ? (int) $data['organization_id'] : null;
        $allowed = QueryUtils::getAllowedOrganizationIds();
        abort_if($org !== null && $allowed !== null && ! in_array($org, $allowed, true), 403);

        return [
            'tahun_pelajaran' => (int) $data['tahun_pelajaran'],
            'organization_id' => $org,
            'only_approved_plh' => (bool) $data['only_approved_plh'],
            'strict_planning' => (bool) $data['strict_planning'],
            'search' => trim($data['search'] ?? ''),
        ];
    }

    public function build(array $input): array
    {
        $filters = $this->filters($input);
        $year = TahunPelajaran::withoutGlobalScopes()->findOrFail($filters['tahun_pelajaran']);
        $projectsQuery = ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
            ->where('id_tahun_pelajaran', $year->id);
        $user = auth()->user();
        $eventRestricted = $user->hasActiveRole('PIC_EVENT') && ! $user->hasActiveRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN', 'KEPALA_UNIT', 'UNIT']);
        $projectsQuery->where(function ($access) use ($eventRestricted, $user) {
            QueryUtils::applyAccessControl($access);
            if ($eventRestricted) {
                // The existing ACL's related event scope uses the active academic year.
                // Explicitly authorize assigned events in the requested historical year too.
                $access->orWhereIn('program_kerja.id', DB::table('tanggal_pelaksanaan_kegiatan as e')
                    ->join('employee as employee_pic', 'employee_pic.id', '=', 'e.id_employee')
                    ->where('employee_pic.user_id', $user->id)->where('e.is_active', '!=', StatusActiveEvent::NON_ACTIVE->value)->select('e.id_program_kerja'));
            }
        });
        if ($filters['organization_id'] !== null) {
            $projectsQuery->where('id_organization', $filters['organization_id']);
        }
        if ($filters['only_approved_plh']) {
            $projectsQuery->where('status_approval', StatusApproval::DIAPPROVE_PLH->value);
        }
        $projects = $projectsQuery->with('organization')->withExists('programKerjaInvestasi')->orderBy('id')->get()->keyBy('id');
        $eventsQuery = \App\Models\TanggalPelaksanaanKegiatan::withoutGlobalScope(ActiveTahunPelajaranScope::class)
            ->whereIn('id_program_kerja', $projects->keys())
            ->where('is_active', '!=', StatusActiveEvent::NON_ACTIVE->value);
        // Project IDs have already been authorized, independently of the active-year relation scope.
        if ($eventRestricted) {
            $eventsQuery->where(function ($access) use ($user) {
                $access->whereHas('employee', fn ($q) => $q->where('user_id', $user->id));
                if ($user->hasActiveRole('PIC')) {
                    $access->orWhereIn('id_program_kerja', DB::table('aktor')->join('employee', 'employee.id', '=', 'aktor.id_employee')
                        ->where('employee.user_id', $user->id)->where('aktor.id_peran', \App\Slug\PicProject::getId())->select('aktor.id_program_kerja'));
                }
                if ($user->hasActiveRole('PURCHASING')) {
                    $access->orWhereIn('id_program_kerja', ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
                        ->where(fn ($q) => $q->whereIn('id_organization', DB::table('organization')->select('id')->whereIn('nama_organization', ['GA1', 'GA2']))->orWhereHas('programKerjaInvestasi'))->select('id'));
                }
            });
        }
        $events = $eventsQuery->get()->keyBy('id');
        $occurrences = DB::table('tanggal_frekuensi_pelaksanaan_projects')->whereIn('id_tanggal_pelaksanaan_kegiatan', $events->keys())->get()->keyBy('id');
        $groups = [];
        foreach ($projects as $project) {
            if ($project->organization === null) {
                throw new DomainException("Project #{$project->id} tidak memiliki unit sumber.");
            }
            $key = 'project:'.$project->id;
            $groups[$key] = $this->group($key, $project->nama_program_kerja, $project->organization->nama_organization, (bool) $project->program_kerja_investasi_exists);
        }
        $planning = [];
        $approved = $filters['strict_planning'] ? BudgetPhaseCalculator::approvedPlanningEventIds()->pluck('id_tanggal_pelaksanaan_kegiatan')->flip() : collect();
        $budgetLines = DB::table('anggaran_program_kerja')->whereIn('id_tanggal_pelaksanaan_kegiatan', $events->keys())->orderBy('id')->get()->keyBy('id');
        foreach ($budgetLines as $line) {
            $event = $events[$line->id_tanggal_pelaksanaan_kegiatan];
            if ((int) $line->id_program_kerja !== (int) $event->id_program_kerja) {
                throw new DomainException("Anggaran #{$line->id} berbeda project dengan event sumber.");
            }
            $amount = $this->money($line->total_budget_line, "Planning #{$line->id}");
            $included = ! $filters['strict_planning'] || $approved->has($event->id);
            $key = 'project:'.$event->id_program_kerja;
            $groups[$key]['planning'] += $included ? $amount : 0;
            $planning[] = ['group_key' => $key, 'source' => 'anggaran_program_kerja #'.$line->id, 'event' => $event->nama_kegiatan.' (#'.$event->id.')', 'description' => $line->keterangan, 'amount' => $amount, 'included' => $included];
        }

        $submissions = DB::table('pengajuan_pencairan_anggarans')->where(function ($q) use ($events, $occurrences) {
            $q->whereIn('id_tanggal_pelaksanaan_kegiatan', $events->keys())->orWhereIn('id_tgl_frekuensi', $occurrences->keys());
        })->orderBy('id')->get();
        $items = DB::table('rincian_item_pencairan_anggarans')->whereIn('id_pencairan_anggaran', $submissions->pluck('id'))->orderBy('id')->get()->groupBy('id_pencairan_anggaran');
        $cashRows = DB::table('pengajuan_anggaran_diambil')->whereIn('id_pengajuan_pencairan_anggaran', $submissions->pluck('id'))->orderBy('id')->get()->groupBy('id_pengajuan_pencairan_anggaran');
        $transfers = DB::table('transfer_pencairan_anggaran as t')->join('pengajuan_anggaran_transfer as p', 'p.id_transfer_pencairan_anggaran', '=', 't.id')
            ->whereIn('t.id_pencairan_anggaran', $submissions->pluck('id'))->select('t.id_pencairan_anggaran', 'p.id', 'p.tanggal_pembayaran')->get()->groupBy('id_pencairan_anggaran');
        $sources = [];
        foreach ($submissions as $submission) {
            $eventId = $submission->id_tanggal_pelaksanaan_kegiatan;
            if ($submission->id_tgl_frekuensi !== null) {
                $occurrence = $occurrences->get($submission->id_tgl_frekuensi);
                if ($occurrence === null || ($eventId !== null && (int) $eventId !== (int) $occurrence->id_tanggal_pelaksanaan_kegiatan)) {
                    throw new DomainException("Pengajuan #{$submission->id}: event/frekuensi sumber tidak konsisten.");
                }
                $eventId = $occurrence->id_tanggal_pelaksanaan_kegiatan;
            }
            $event = $events->get($eventId);
            if ($event === null) {
                throw new DomainException("Event pengajuan #{$submission->id} tidak tersedia dalam cakupan akses.");
            }
            $key = 'project:'.$event->id_program_kerja;
            $amount = $this->money($submission->total_pencairan, "Pengajuan #{$submission->id}");
            $status = $this->status(StatusApprovalPencairanAnggaran::class, $submission->status_approval);
            $parts = $items->get($submission->id, collect());
            foreach ($parts as $part) {
                $origin = $budgetLines->get($part->id_anggaran);
                if ($origin === null || (int) $origin->id_tanggal_pelaksanaan_kegiatan !== (int) $eventId) {
                    throw new DomainException("Rincian pencairan #{$part->id}: anggaran asal tidak sesuai event sumber.");
                }
            }
            $itemTotal = $parts->sum(fn ($part) => $this->money($part->jumlah_pengajuan, "Rincian pencairan #{$part->id}"));
            if (abs($itemTotal - $amount) > 0.00002 || ($amount > 0 && $parts->isEmpty())) {
                throw new DomainException("Pengajuan #{$submission->id}: total tidak sesuai rincian.");
            }
            $paymentRefs = [];
            $received = 0.0;
            if ($submission->jenis_pencairan_anggaran === 'Cash') {
                foreach ($cashRows->get($submission->id, collect()) as $payment) {
                    $paid = $this->money($payment->jumlah_anggaran_yang_diambil, "Pengambilan #{$payment->id}");
                    $received += $paid;
                    $paymentRefs[] = "pengajuan_anggaran_diambil #{$payment->id}; tanggal: ".($payment->tanggal_diambil ?? 'belum diisi')."; nominal: {$paid}";
                }
                $groups[$key]['cash'] += $received;
            } elseif (in_array($submission->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'], true)) {
                $paidTransfers = $transfers->get($submission->id, collect())->filter(fn ($p) => filled($p->tanggal_pembayaran));
                // A dated payment proves this submission was paid; multiple records must not multiply its amount.
                $received = $paidTransfers->isNotEmpty() ? $amount : 0.0;
                foreach ($paidTransfers as $payment) {
                    $paymentRefs[] = "pengajuan_anggaran_transfer #{$payment->id}; tanggal: {$payment->tanggal_pembayaran}";
                }
                $groups[$key]['transfer'] += $received;
            } else {
                throw new DomainException("Jenis pencairan pengajuan #{$submission->id} tidak dikenal.");
            }
            $groups[$key]['operational'] += $amount;
            $this->approval($groups[$key], $amount, $status === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE, $status === StatusApprovalPencairanAnggaran::DIREJECT_FINANCE, $received);
            $sources[] = ['group_key' => $key, 'source' => 'pengajuan_pencairan_anggarans #'.$submission->id,
                'event' => $event->nama_kegiatan.' (#'.$event->id.')'.($submission->id_tgl_frekuensi !== null ? ' / frekuensi #'.$submission->id_tgl_frekuensi : ''),
                'description' => $submission->keterangan_kebutuhan_anggaran, 'kind' => $submission->jenis_pencairan_anggaran,
                'status' => $status->getLabel(), 'amount' => $amount, 'received' => $received,
                'payment_refs' => implode(' | ', $paymentRefs),
                'item_refs' => $parts->map(fn ($p) => "rincian_item_pencairan_anggarans #{$p->id}; anggaran #{$p->id_anggaran}; nominal: {$p->jumlah_pengajuan}")->implode(' | ')];
        }

        $honors = $this->honors($filters, $year, $projects->keys()->all(), $events->keys()->all());
        $recapIds = $honors->pluck('rekap_honor_per_orang_id')->filter()->unique()->all();
        $allocations = $this->honorPayments($recapIds);
        $recapDates = DB::table('rekap_honor_per_orangs')->whereIn('id', $recapIds)->pluck('tanggal_dibayarkan', 'id');
        $nonEventIds = $honors->where('honorable_type', HonorNonEkskur::class)->pluck('honorable_id');
        $honorEvents = DB::table('rincian_honor')->whereIn('id', $nonEventIds)->pluck('id_tanggal_pelaksanaan_kegiatan', 'id');
        $ekskurProjects = DB::table('honor')->whereIn('id', $honors->where('honorable_type', HonorEkskur::class)->pluck('honorable_id'))->pluck('id_program_kerja', 'id');
        $units = DB::table('organization')->pluck('nama_organization', 'id');
        foreach ($honors as $honor) {
            $eventText = 'Honor di luar event';
            if ($honor->honorable_type === HonorNonEkskur::class) {
                $event = $events->get($honorEvents->get($honor->honorable_id));
                if ($event === null) {
                    throw new DomainException("Event honor #{$honor->id} tidak tersedia.");
                }
                $key = 'project:'.$event->id_program_kerja;
                $eventText = $event->nama_kegiatan.' (#'.$event->id.')';
            } elseif ($honor->honorable_type === HonorEkskur::class) {
                $projectId = $ekskurProjects->get($honor->honorable_id);
                if (! $projects->has($projectId)) {
                    throw new DomainException("Project honor ekskur #{$honor->id} tidak tersedia.");
                }
                $key = 'project:'.$projectId;
            } else {
                if (! $units->has($honor->id_organization)) {
                    throw new DomainException("Unit honor #{$honor->id} tidak tersedia.");
                }
                $key = 'honor:'.$honor->id_organization.':'.$honor->source;
                $groups[$key] ??= $this->group($key, $honor->source.' (di luar project)', $units[$honor->id_organization], false);
            }
            $amount = $this->money($honor->total_amount, "Honor #{$honor->id}");
            $status = $this->status(StatusApprovalProposal::class, $honor->status_approval);
            $paid = $allocations[$honor->id] ?? 0.0; // No dated recap means no recorded payment.
            $groups[$key]['honor'] += $amount;
            $groups[$key]['honor_paid'] += $paid;
            $this->approval($groups[$key], $amount, $status === StatusApprovalProposal::DIAPPROVE_FINANCE, $status->isRejected(), $paid);
            $sources[] = ['group_key' => $key, 'source' => 'pengajuan_honors #'.$honor->id, 'event' => $eventText,
                'description' => $honor->nama_employee.' / '.$honor->kegiatan, 'kind' => 'Honor / '.$honor->source,
                'status' => $status->getLabel(), 'amount' => $amount, 'received' => $paid,
                'payment_refs' => filled($recapDates->get($honor->rekap_honor_per_orang_id)) ? 'rekap_honor_per_orangs #'.$honor->rekap_honor_per_orang_id.'; tanggal: '.$recapDates->get($honor->rekap_honor_per_orang_id).'; alokasi proporsional dari Dibayarkan' : 'Belum ada pembayaran bertanggal',
                'item_refs' => $honor->honorable_type.' #'.$honor->honorable_id];
        }
        foreach ($groups as &$group) {
            $group['preparation'] = $group['operational'] + $group['honor'];
            $group['received'] = $group['cash'] + $group['transfer'] + $group['honor_paid'];
            $group['difference'] = $group['preparation'] - $group['received'];
        }
        unset($group);
        $groups = collect($groups)->filter(fn ($g) => $filters['search'] === '' || str_contains(mb_strtolower($g['name'].' '.$g['unit']), mb_strtolower($filters['search'])));
        $sources = collect($sources)->whereIn('group_key', $groups->keys())->values()->all();
        $planning = collect($planning)->whereIn('group_key', $groups->keys())->values()->all();
        $totals = [];
        foreach (['planning', 'operational', 'honor', 'preparation', 'cash', 'transfer', 'honor_paid', 'received', 'difference', 'approved', 'waiting', 'rejected', 'approved_unreceived'] as $metric) {
            $totals[$metric] = (float) $groups->sum($metric);
        }

        return ['filters' => $filters, 'year' => $year->tahun_pelajaran, 'groups' => $groups->all(), 'sources' => $sources, 'planning_lines' => $planning, 'totals' => $totals];
    }

    private function honors(array $filters, TahunPelajaran $year, array $projectIds, array $eventIds): \Illuminate\Support\Collection
    {
        $allowed = QueryUtils::getAllowedOrganizationIds();
        $extraAllowed = ! auth()->user()->hasActiveRole(['PIC', 'PIC_EVENT', 'PIC_LINIMASA', 'PURCHASING'])
            || auth()->user()->hasActiveRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN', 'KEPALA_UNIT', 'UNIT', 'MANAJEMEN']);
        if ($extraAllowed) {
            $incomplete = DB::table('pengajuan_honors')
                ->whereIn('source', ['Bina Prestasi Akademik', 'Bina Prestasi Non-Akademik', 'Pendalaman Materi', 'Bimbingan Khusus'])
                ->where(function ($q) {
                    $q->whereNull('tahun')->orWhereNull('bulan')->orWhereNotIn('bulan', array_map('strval', range(1, 12)));
                });
            if ($filters['organization_id'] !== null) {
                $incomplete->where('id_organization', $filters['organization_id']);
            }
            if ($allowed !== null) {
                $incomplete->whereIn('id_organization', $allowed);
            }
            $incompleteIds = $incomplete->pluck('id');
            if ($incompleteIds->isNotEmpty()) {
                throw new DomainException('Periode administratif pengajuan honor belum lengkap: #'.$incompleteIds->implode(', #').'. Lengkapi bulan/tahun agar tidak ada honor yang terlewat dari laporan.');
            }
        }
        $q = DB::table('pengajuan_honors')->where(function ($q) use ($projectIds, $eventIds, $extraAllowed, $filters, $allowed, $year) {
            $q->where(function ($q) use ($eventIds) {
                $q->where('honorable_type', HonorNonEkskur::class)->whereIn('honorable_id', DB::table('rincian_honor')->select('id')->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds));
            })->orWhere(function ($q) use ($projectIds) {
                $q->where('honorable_type', HonorEkskur::class)->whereIn('honorable_id', DB::table('honor')->select('id')->whereIn('id_program_kerja', $projectIds));
            });
            if ($extraAllowed) {
                if (! preg_match('/^(\d{4})[\/-](\d{4})$/', trim($year->tahun_pelajaran), $years)) {
                    throw new DomainException('Tahun pelajaran honor harus memiliki tahun awal dan akhir yang jelas.');
                }
                $q->orWhere(function ($q) use ($filters, $allowed, $years) {
                    $q->whereIn('source', ['Bina Prestasi Akademik', 'Bina Prestasi Non-Akademik', 'Pendalaman Materi', 'Bimbingan Khusus'])
                        ->whereNotIn('honorable_type', [HonorNonEkskur::class, HonorEkskur::class])
                        ->where(function ($q) use ($years) {
                            $q->where(fn ($q) => $q->whereIn('bulan', ['7', '8', '9', '10', '11', '12'])->where('tahun', (int) $years[1]))
                                ->orWhere(fn ($q) => $q->whereIn('bulan', ['1', '2', '3', '4', '5', '6'])->where('tahun', (int) $years[2]));
                        });
                    if ($filters['organization_id'] !== null) {
                        $q->where('id_organization', $filters['organization_id']);
                    }
                    if ($allowed !== null) {
                        $q->whereIn('id_organization', $allowed);
                    }
                });
            }
        });

        return $q->orderBy('id')->get();
    }

    /** Allocate before applying unit/year/project filters, so a partial view cannot claim an entire recap. */
    private function honorPayments(array $recapIds): array
    {
        $allocations = [];
        $submissions = DB::table('pengajuan_honors')->whereIn('rekap_honor_per_orang_id', $recapIds)->orderBy('id')->get()->groupBy('rekap_honor_per_orang_id');
        $recaps = DB::table('rekap_honor_per_orangs')->whereIn('id', $recapIds)->get()->keyBy('id');
        if ($recaps->count() !== count($recapIds)) {
            throw new DomainException('Rekap pembayaran honor yang dirujuk tidak ditemukan.');
        }
        foreach ($recaps as $recap) {
            if (blank($recap->tanggal_dibayarkan)) {
                continue;
            }
            $paid = $this->money($recap->dibayarkan, "Dibayarkan rekap #{$recap->id}");
            $parts = $submissions->get($recap->id, collect());
            $total = $parts->sum(fn ($p) => $this->money($p->total_amount, "Honor #{$p->id}"));
            if ($total <= 0 && $paid > 0) {
                throw new DomainException("Rekap #{$recap->id}: pembayaran tidak memiliki dasar alokasi honor positif.");
            }
            $allocated = 0.0;
            $positiveParts = $parts->filter(fn ($part) => $this->money($part->total_amount, "Honor #{$part->id}") > 0);
            $lastPositiveId = $positiveParts->isNotEmpty() ? $positiveParts->last()->id : null;
            foreach ($parts as $part) {
                $share = $total > 0 ? round($paid * $this->money($part->total_amount, "Honor #{$part->id}") / $total, 5) : 0.0;
                if ($part->id === $lastPositiveId) {
                    $share = round($paid - $allocated, 5);
                }
                $allocations[$part->id] = $share;
                $allocated += $share;
            }
        }

        return $allocations;
    }

    private function group(string $key, string $name, string $unit, bool $investment): array
    {
        return ['key' => $key, 'name' => $name, 'unit' => $unit, 'investment' => $investment,
            'planning' => 0.0, 'operational' => 0.0, 'honor' => 0.0, 'cash' => 0.0, 'transfer' => 0.0, 'honor_paid' => 0.0,
            'approved' => 0.0, 'waiting' => 0.0, 'rejected' => 0.0, 'approved_unreceived' => 0.0];
    }

    private function approval(array &$group, float $amount, bool $approved, bool $rejected, float $received): void
    {
        $group[$approved ? 'approved' : ($rejected ? 'rejected' : 'waiting')] += $amount;
        if ($approved && $amount > $received) {
            $group['approved_unreceived'] += $amount - $received;
        }
    }

    private function money(mixed $value, string $source): float
    {
        if ($value === null || ! is_numeric($value) || ! is_finite((float) $value) || (float) $value < 0) {
            throw new DomainException("{$source}: nominal wajib numerik dan tidak negatif.");
        }

        return (float) $value;
    }

    private function status(string $enum, mixed $value): \BackedEnum
    {
        foreach ($enum::cases() as $case) {
            if ($value === $case->value || $value === (string) $case->value) {
                return $case;
            }
        }
        throw new DomainException('Status approval sumber tidak valid.');
    }
}
