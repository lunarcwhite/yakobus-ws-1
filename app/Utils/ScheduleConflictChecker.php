<?php

namespace App\Utils;

use App\Enums\StatusApproval;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\PenjadwalanKategori;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ScheduleConflictChecker
{
    protected array $activities = [];

    protected ?int $organizationId = null;

    protected ?int $excludeRecordId = null;

    protected ?string $kategoriBakuId = null;

    /**
     * NEW: kalau true, konflik proker tidak dibatasi org (global)
     *
     * $result = $checker->checkOnly(['foundations']); // hanya pondasi
     */
    protected bool $programsGlobal = false;

    protected bool $eventsGlobal = false;

    protected bool $checkForEvents = false;

    protected array $statusScopes = [
        StatusApproval::DIAJUKAN,
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAPPROVE_PLH,
        StatusApproval::DIAJUKAN_KE_PLH,
    ];

    public function setActivities($activities): self
    {
        $this->activities = $this->normalizeActivities($activities);

        return $this;
    }

    public function setOrganizationId(?int $id): self
    {
        $this->organizationId = $id;

        return $this;
    }

    public function setKategoriBakuId(?string $id): self
    {
        $this->kategoriBakuId = $id;
        $this->checkForEvents = true;

        return $this;
    }

    public function ignoreRecordId(?int $id): self
    {
        $this->excludeRecordId = $id;

        return $this;
    }

    public function setStatusScopes(array $statuses): self
    {
        $this->statusScopes = $statuses;

        return $this;
    }

    /**
     * NEW: konflik proker global (tanpa scope organisasi)
     */
    public function checkProgramsGlobally(bool $value = true): self
    {
        $this->programsGlobal = $value;

        return $this;
    }

    public function checkEventsGlobally(bool $value = true): self
    {
        $this->eventsGlobal = $value;

        return $this;
    }

    public function check(): array
    {
        if (empty($this->activities)) {
            return [];
        }

        [$minDate, $maxDate] = $this->getMinMaxDateFromActivities();

        $results = [
            'foundations' => collect(),
            'programs' => collect(),
            'other_activities' => collect(),
            'holidays' => collect(),
            'range_string' => FormatRangeTanggal::format($minDate, $maxDate),
        ];

        // 1) Foundations (global)
        $results['foundations'] = $this->checkFoundations($minDate, $maxDate);

        // 2) Holidays (global)
        $results['holidays'] = $this->checkHolidays($minDate, $maxDate);

        /**
         * 3) Programs conflicts
         * - default: hanya jalan kalau orgId ada (behavior lama)
         * - NEW: bisa global jika programsGlobal = true
         */
        if ($this->shouldCheckPrograms()) {
            $results['programs'] = $this->checkPrograms();
        }

        // 4) NEW: Existing Activities (PenjadwalanAktivitas)
        // Only run if organizationId and kategoriBakuId are set
        if ($this->checkForEvents) {

            $kategoriBakuPriority = PenjadwalanKategori::find(
                $this->kategoriBakuId,
            )->priority;

            $results['other_activities'] = $this->checkEvents(
                $minDate,
                $maxDate,
                $kategoriBakuPriority,
            );

        }

        return $results;
    }

    // =========================================================
    // Conflict checks (dipisah per fungsi)
    // =========================================================

    protected function checkFoundations(Carbon $minDate, Carbon $maxDate)
    {
        return PenjadwalanHariPondasi::query()
            ->where('start_date', '<=', $maxDate)
            ->where('end_date', '>=', $minDate)
            ->get();
    }

    protected function checkHolidays(Carbon $minDate, Carbon $maxDate)
    {
        return PenjadwalanHariLibur::query()
            ->where('start_date', '<=', $maxDate->format('Y-m-d'))
            ->where('end_date', '>=', $minDate->format('Y-m-d'))
            ->get();
    }

    protected function checkPrograms()
    {
        $statusValues = $this->normalizeStatusScopes($this->statusScopes);

        $programs = ProgramKerja::query()
            ->select('program_kerja.*')
            ->when(
                $this->excludeRecordId,
                fn ($q) => $q->where('id', '!=', $this->excludeRecordId),
            )
            ->when(
                ! empty($statusValues),
                fn ($q) => $q->whereIn('status_approval', $statusValues),
            )
            ->addSelect($this->programDateSelects())
            ->whereHas(
                'tanggalPelaksanaanKegiatan',
                fn ($q) => $this->applyActivitiesOverlapWhere($q),
            )
            ->when(
                ! $this->programsGlobal && $this->organizationId,
                fn ($q) => $this->applyOrganizationScope($q),
            )
            ->with('organization:id,nama_organization')
            ->get();

        return $this->decorateProgramOrigins($programs);
    }

    protected function checkEvents(
        Carbon $minDate,
        Carbon $maxDate,
        int $priority,
    ) {

        if ($priority > 1) {
            $kategoriIds = PenjadwalanKategori::query()
                ->where('priority', '<', $priority)
                ->pluck('id')
                ->toArray();
        } else {
            $kategoriIds = PenjadwalanKategori::query()
                ->where('priority', '<=', $priority)
                ->pluck('id')
                ->toArray();
        }

        $eventsBentrok = PenjadwalanAktivitas::query()
            ->whereIn('kategori', $kategoriIds)
            ->when(
                $this->excludeRecordId,
                fn ($q) => $q->where('id', '!=', $this->excludeRecordId),
            )
            ->where(function ($query) use ($minDate, $maxDate) {
                // Using raw timestamp comparison to match date + time overlap
                $query
                    ->whereRaw('TIMESTAMP(tanggal_mulai, jam_mulai) <= ?', [
                        $maxDate,
                    ])
                    ->whereRaw('TIMESTAMP(tanggal_selesai, jam_selesai) >= ?', [
                        $minDate,
                    ]);

            })
            ->when(! $this->eventsGlobal, function ($query) {
                $query->where(function ($query) {
                    $query
                        ->where('created_by', $this->organizationId)
                        ->orWhereHas('approvals', function ($q) {
                            $q->where('unit_id', $this->organizationId)->where(
                                'status',
                                'approved',
                            );
                        });
                });
            })
            ->get([
                'nama',
                'tanggal_mulai',
                'jam_mulai',
                'tanggal_selesai',
                'jam_selesai',
            ]);

        return $eventsBentrok;
    }

    // =========================================================
    // Helpers (logic kecil dipisah, behaviour sama)
    // =========================================================

    protected function normalizeActivities($activities): array
    {
        if ($activities instanceof Collection) {
            return $activities
                ->map(
                    fn ($item) => [
                        'start' => Carbon::parse($item->tanggal_mulai_kegiatan),
                        'end' => Carbon::parse($item->tanggal_selesai_kegiatan),
                    ],
                )
                ->toArray();
        }

        return array_map(
            fn ($item) => [
                'start' => Carbon::parse($item['tanggal_mulai_kegiatan']),
                'end' => Carbon::parse($item['tanggal_selesai_kegiatan']),
            ],
            $activities,
        );
    }

    protected function getMinMaxDateFromActivities(): array
    {
        $starts = array_column($this->activities, 'start');
        $ends = array_column($this->activities, 'end');

        $minDate = min($starts);
        $maxDate = max($ends);

        return [$minDate, $maxDate];
    }

    protected function shouldCheckPrograms(): bool
    {
        return $this->programsGlobal || (bool) $this->organizationId;
    }

    protected function normalizeStatusScopes(array $scopes): array
    {
        // normalize status scopes: enum -> value
        return array_map(function ($s) {
            return $s instanceof StatusApproval ? $s->value : (int) $s;
        }, $scopes);
    }

    protected function programDateSelects(): array
    {
        return [
            'real_start_date' => TanggalPelaksanaanKegiatan::selectRaw(
                'min(tanggal_mulai_kegiatan)',
            )->whereColumn('id_program_kerja', 'program_kerja.id'),
            'real_end_date' => TanggalPelaksanaanKegiatan::selectRaw(
                'max(tanggal_selesai_kegiatan)',
            )->whereColumn('id_program_kerja', 'program_kerja.id'),
        ];
    }

    protected function applyActivitiesOverlapWhere($q): void
    {
        $q->where(function ($sub) {
            foreach ($this->activities as $activity) {
                $sub->orWhere(
                    fn ($s) => $s
                        ->where(
                            'tanggal_mulai_kegiatan',
                            '<=',
                            $activity['end'],
                        )
                        ->where(
                            'tanggal_selesai_kegiatan',
                            '>=',
                            $activity['start'],
                        ),
                );
            }
        });
    }

    protected function applyOrganizationScope($q)
    {
        return $q->where(
            fn ($qq) => $qq
                ->where('id_organization', $this->organizationId)
                ->orWhereHas(
                    'programOrganization',
                    fn ($x) => $x->where(
                        'id_organization',
                        $this->organizationId,
                    ),
                ),
        );
    }

    protected function decorateProgramOrigins($programs)
    {
        return $programs->transform(function ($p) {
            $currentOrg = $this->organizationId; // yg sedang dicek
            $otherOrgId = $p->id_organization;

            $p->origin_type =
                $otherOrgId == $currentOrg ? 'internal' : 'external';
            $p->origin_label =
                $otherOrgId == $currentOrg
                    ? 'Internal'
                    : 'Unit/division: '.
                        ($p->organization->nama_organization ?? '-');

            return $p;
        });
    }

    // =========================================================
    // HTML output (behaviour tetap)
    // =========================================================

    public function renderHtml(array $data): string
    {
        $data = $this->check();
        if (
            empty($data) ||
            ($data['foundations']->isEmpty() &&
                $data['programs']->isEmpty() &&
                $data['other_activities']->isEmpty() &&
                $data['holidays']->isEmpty())
        ) {
            return '';
        }

        $boxStyle =
            'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle =
            'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle =
            'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle =
            'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; margin-bottom: 4px; display: block;';

        $html = "<p style='margin-bottom: 10px;'>Pada rentang tanggal <strong>{$data['range_string']}</strong> terdapat bentrok jadwal:</p>";

        $fmt = fn ($s, $e) => FormatRangeTanggal::format($s, $e);

        if ($data['foundations']->isNotEmpty()) {
            $items = $data['foundations']
                ->map(
                    fn (
                        $i,
                    ) => "<li style='white-space: nowrap;'><span>{$i->name}</span><span style='{$dateStyle}'>{$fmt(
                        $i->start_date,
                        $i->end_date,
                    )}</span></li>",
                )
                ->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Tanggal Penting Foundation Board:</span><ul style='{$listStyle}'>$items</ul></div>";
        }
        if ($data['programs']->isNotEmpty()) {
            $items = $data['programs']
                ->map(
                    fn (
                        $i,
                    ) => "<li style='white-space: nowrap;'><span>{$i->nama_program_kerja}</span><span style='{$dateStyle}'>{$fmt(
                        $i->real_start_date,
                        $i->real_end_date,
                    )}</span></li>",
                )
                ->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Project:</span><ul style='{$listStyle}'>$items</ul></div>";
        }

        if ($data['other_activities']->isNotEmpty()) {
            $items = $data['other_activities']
                ->map(function ($i) use ($fmt, $dateStyle) {
                    // Convert separate date/time columns to Carbon for formatting
                    $s = Carbon::parse($i->tanggal_mulai.' '.$i->jam_mulai);
                    $e = Carbon::parse(
                        $i->tanggal_selesai.' '.$i->jam_selesai,
                    );

                    return "<li style='white-space: nowrap;'><span>{$i->nama}</span><span style='{$dateStyle}'>{$fmt(
                        $s,
                        $e,
                    )}</span></li>";
                })
                ->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Event:</span><ul style='{$listStyle}'>$items</ul></div>";
        }

        if ($data['holidays']->isNotEmpty()) {
            $items = $data['holidays']
                ->map(
                    fn (
                        $i,
                    ) => "<li style='white-space: nowrap;'><span>{$i->name}</span><span style='{$dateStyle}'>{$fmt(
                        $i->start_date,
                        $i->end_date,
                    )}</span></li>",
                )
                ->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Hari Libur / Cuti Bersama:</span><ul style='{$listStyle}'>$items</ul></div>";
        }

        $containerStyle =
            'background-color: #fffaf0; border: 1px solid #fbd38d; padding: 8px; border-radius: 8px; margin-bottom: 8px;';
        $descStyle =
            'color: #744210; font-size: 13px; margin-bottom: 10px; display: block;';

        $final = "<div style='{$containerStyle}'>
                    <span style='{$titleStyle}'>⚠️ Perhatian: Konflik Jadwal Terdeteksi</span>
                    <span style='{$descStyle}'>Terdapat bentrok jadwal pada tanggal yang Anda pilih.:</span>
                    <hr style='border: 0; border-top: 1px solid #fbd38d; margin: 5px 0;'>
                    {$html}
                </div>";

        return $final;
    }

    public function getFormattedHtmlResult(): string
    {
        $data = $this->check();

        if (
            empty($data) ||
            ($data['foundations']->isEmpty() &&
                $data['programs']->isEmpty() &&
                $data['other_activities']->isEmpty() &&
                $data['holidays']->isEmpty())
        ) {

            return '';
        }

        return $this->renderHtml($data);
    }

    public function checkOnly(array $types): array
    {
        if (empty($this->activities)) {
            return [];
        }

        [$minDate, $maxDate] = $this->getMinMaxDateFromActivities();

        $results = [
            'foundations' => collect(),
            'programs' => collect(),
            'holidays' => collect(),
            'other_activities' => collect(),
            'range_string' => FormatRangeTanggal::format($minDate, $maxDate),
        ];

        if (in_array('foundations', $types, true)) {
            $results['foundations'] = $this->checkFoundations(
                $minDate,
                $maxDate,
            );
        }

        if (in_array('holidays', $types, true)) {
            $results['holidays'] = $this->checkHolidays($minDate, $maxDate);
        }

        if (
            in_array('programs', $types, true) &&
            $this->shouldCheckPrograms()
        ) {
            $results['programs'] = $this->checkPrograms();
        }

        return $results;
    }
}
