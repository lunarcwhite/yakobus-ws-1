<?php

namespace App\Utils;

use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Enums\StatusApproval;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ScheduleConflictChecker
{
    protected array $activities = [];
    protected ?int $organizationId = null;
    protected ?int $excludeRecordId = null;

    /**
     * NEW: kalau true, konflik proker tidak dibatasi org (global)
     */
    protected bool $programsGlobal = false;

    protected array $statusScopes = [
        StatusApproval::DIAJUKAN,
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAPPROVE_PLH,
        StatusApproval::DIAJUKAN_KE_PLH,
    ];

    public function setActivities($activities): self
    {
        if ($activities instanceof Collection) {
            $this->activities = $activities->map(fn($item) => [
                'start' => Carbon::parse($item->tanggal_mulai_kegiatan),
                'end'   => Carbon::parse($item->tanggal_selesai_kegiatan),
            ])->toArray();
        } else {
            $this->activities = array_map(fn($item) => [
                'start' => Carbon::parse($item['tanggal_mulai_kegiatan']),
                'end'   => Carbon::parse($item['tanggal_selesai_kegiatan']),
            ], $activities);
        }

        return $this;
    }

    public function setOrganizationId(?int $id): self
    {
        $this->organizationId = $id;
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

    public function check(): array
    {
        if (empty($this->activities)) return [];

        $starts  = array_column($this->activities, 'start');
        $ends    = array_column($this->activities, 'end');
        $minDate = min($starts);
        $maxDate = max($ends);

        $results = [
            'foundations'   => collect(),
            'programs'      => collect(),
            'holidays'      => collect(),
            'range_string' => $this->formatRange($minDate, $maxDate),
        ];

        // Foundations (global)
        $results['foundations'] = PenjadwalanHariPondasi::query()
            ->where('start_date', '<=', $maxDate)
            ->where('end_date', '>=', $minDate)
            ->get();

        // Holidays (global)
        $results['holidays'] = PenjadwalanHariLibur::query()
            ->where('start_date', '<=', $maxDate->format('Y-m-d'))
            ->where('end_date', '>=', $minDate->format('Y-m-d'))
            ->get();

        /**
         * Programs conflicts
         * - default: hanya jalan kalau orgId ada (behavior lama)
         * - NEW: bisa global jika programsGlobal = true
         */
        if ($this->programsGlobal || $this->organizationId) {
            // normalize status scopes: enum -> value
            $statusValues = array_map(function ($s) {
                return $s instanceof StatusApproval ? $s->value : (int) $s;
            }, $this->statusScopes);

            $results['programs'] = ProgramKerja::query()
                ->select('program_kerja.*')
                ->when($this->excludeRecordId, fn($q) => $q->where('id', '!=', $this->excludeRecordId))
                ->when(! empty($statusValues), fn($q) => $q->whereIn('status_approval', $statusValues))
                ->addSelect([
                    'real_start_date' => TanggalPelaksanaanKegiatan::selectRaw('min(tanggal_mulai_kegiatan)')
                        ->whereColumn('id_program_kerja', 'program_kerja.id'),
                    'real_end_date' => TanggalPelaksanaanKegiatan::selectRaw('max(tanggal_selesai_kegiatan)')
                        ->whereColumn('id_program_kerja', 'program_kerja.id'),
                ])
                ->whereHas('tanggalPelaksanaanKegiatan', function ($q) {
                    $q->where(function ($sub) {
                        foreach ($this->activities as $activity) {
                            $sub->orWhere(
                                fn($s) => $s
                                    ->where('tanggal_mulai_kegiatan', '<=', $activity['end'])
                                    ->where('tanggal_selesai_kegiatan', '>=', $activity['start'])
                            );
                        }
                    });
                })
                ->when(
                    ! $this->programsGlobal && $this->organizationId,
                    fn($q) => $q->where(
                        fn($qq) => $qq
                            ->where('id_organization', $this->organizationId)
                            ->orWhereHas('programOrganization', fn($x) => $x->where('id_organization', $this->organizationId))
                    )
                )
                ->with('organization:id,nama_organization')
                ->get();

            $results['programs']->transform(function ($p) {
                $currentOrg = $this->organizationId; // yg sedang dicek
                $otherOrgId = $p->id_organization;

                $p->origin_type  = $otherOrgId == $currentOrg ? 'internal' : 'external';
                $p->origin_label = $otherOrgId == $currentOrg
                    ? 'Internal'
                    : "Unit/division: " . ($p->organization->nama_organization ?? '-');

                return $p;
            });
        }

        return $results;
    }

    public function renderHtml(array $data): string
    {
        $data = $this->check();
        if (empty($data) || ($data['foundations']->isEmpty() && $data['programs']->isEmpty() && $data['holidays']->isEmpty())) {
            return '';
        }

        $boxStyle = 'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle = 'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle = 'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle = 'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; margin-bottom: 4px; display: block;';

        // Teks Header sesuai permintaan Anda
        $html = "<p style='margin-bottom: 10px;'>Pada rentang tanggal <strong>{$data['range_string']}</strong> terdapat bentrok jadwal:</p>";

        // $fmt = fn($s, $e) => Carbon::parse($s)->isSameDay($e)
        //     ? Carbon::parse($s)->translatedFormat('d M Y')
        //     : Carbon::parse($s)->translatedFormat('d M') . ' - ' . Carbon::parse($e)->translatedFormat('d M Y');

        $fmt = fn($s, $e) => $this->formatRange($s, $e);

        if ($data['foundations']->isNotEmpty()) {
            $items = $data['foundations']->map(fn($i) => "<li style='white-space: nowrap;'><span>{$i->name}</span><span style='{$dateStyle}'>{$fmt($i->start_date,$i->end_date)}</span></li>")->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Tanggal Penting Foundation Board:</span><ul style='{$listStyle}'>$items</ul></div>";
        }
        if ($data['programs']->isNotEmpty()) {
            $items = $data['programs']->map(fn($i) => "<li style='white-space: nowrap;'><span>{$i->nama_program_kerja}</span><span style='{$dateStyle}'>{$fmt($i->real_start_date,$i->real_end_date)}</span></li>")->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Project:</span><ul style='{$listStyle}'>$items</ul></div>";
        }
        if ($data['holidays']->isNotEmpty()) {
            $items = $data['holidays']->map(fn($i) => "<li style='white-space: nowrap;'><span>{$i->name}</span><span style='{$dateStyle}'>{$fmt($i->start_date,$i->end_date)}</span></li>")->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Hari Libur / Cuti Bersama:</span><ul style='{$listStyle}'>$items</ul></div>";
        }

        $containerStyle = "background-color: #fffaf0; border: 1px solid #fbd38d; padding: 8px; border-radius: 8px; margin-bottom: 8px;";
        $descStyle = "color: #744210; font-size: 13px; margin-bottom: 10px; display: block;";



        $final = "<div style='{$containerStyle}'>
                                        <span style='{$titleStyle}'>⚠️ Perhatian: Konflik Jadwal Terdeteksi</span>
                                        <span style='{$descStyle}'>Terdapat bentrok jadwal pada tanggal yang Anda pilih.:</span>
                                        <hr style='border: 0; border-top: 1px solid #fbd38d; margin: 5px 0;'>
                                        {$html}
                                    </div>
                                ";

        return $final;
    }

    public function getFormattedHtmlResult(): string
    {
        $data = $this->check();

        if (empty($data) || (
            $data['foundations']->isEmpty()
            && $data['programs']->isEmpty()
            && $data['holidays']->isEmpty()
        )) {
            return '';
        }

        return $this->renderHtml($data);
    }

    public static function formatRange($start, $end): string
    {
        $s = Carbon::parse($start);
        $e = Carbon::parse($end);

        if ($s->isSameDay($e)) {
            return $s->translatedFormat('d F Y H:i');
        }

        return $s->translatedFormat('d F Y H:i') . ' s/d ' . $e->translatedFormat('d F Y H:i');
    }
}
