<?php

namespace App\Utils;

use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ScheduleConflictChecker
{
    protected array $activities = [];

    protected ?int $organizationId = null;

    protected ?int $excludeRecordId = null;

    protected array $statusScopes = [];

    public function setActivities($activities): self
    {

        if ($activities instanceof Collection) {
            $this->activities = $activities->map(fn ($item) => [
                'start' => Carbon::parse($item->tanggal_mulai_kegiatan),
                'end' => Carbon::parse($item->tanggal_selesai_kegiatan),
            ])->toArray();
        } else {
            $this->activities = array_map(fn ($item) => [
                'start' => Carbon::parse($item['tanggal_mulai_kegiatan']),
                'end' => Carbon::parse($item['tanggal_selesai_kegiatan']),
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

    public function check(): array
    {
        if (empty($this->activities)) {
            return [];
        }

        $starts = array_column($this->activities, 'start');
        $ends = array_column($this->activities, 'end');
        $minDate = min($starts);
        $maxDate = max($ends);

        $results = [
            'foundations' => collect(),
            'programs' => collect(),
            'holidays' => collect(),
            'range_string' => $minDate->translatedFormat('d F Y H:i').' s/d '.$maxDate->translatedFormat('d F Y H:i'),
        ];

        $results['foundations'] = PenjadwalanHariPondasi::query()
            ->where('start_date', '<=', $maxDate)
            ->where('end_date', '>=', $minDate)
            ->get();

        $results['holidays'] = PenjadwalanHariLibur::query()
            ->where('start_date', '<=', $maxDate->format('Y-m-d'))
            ->where('end_date', '>=', $minDate->format('Y-m-d'))
            ->get();

        if ($this->organizationId) {
            $results['programs'] = ProgramKerja::query()
                ->select('program_kerja.*')
                ->when($this->excludeRecordId, fn ($q) => $q->where('id', '!=', $this->excludeRecordId))
                ->when(! empty($this->statusScopes), fn ($q) => $q->whereIn('status_approval', $this->statusScopes))

                ->addSelect([
                    'real_start_date' => TanggalPelaksanaanKegiatan::selectRaw('min(tanggal_mulai_kegiatan)')
                        ->whereColumn('id_program_kerja', 'program_kerja.id'),
                    'real_end_date' => TanggalPelaksanaanKegiatan::selectRaw('max(tanggal_selesai_kegiatan)')
                        ->whereColumn('id_program_kerja', 'program_kerja.id'),
                ])

                ->whereHas('tanggalPelaksanaanKegiatan', function ($q) {
                    $q->where(function ($sub) {
                        foreach ($this->activities as $activity) {
                            $sub->orWhere(function ($s) use ($activity) {
                                $s->where('tanggal_mulai_kegiatan', '<=', $activity['end'])
                                    ->where('tanggal_selesai_kegiatan', '>=', $activity['start']);
                            });
                        }
                    });
                })

                ->where(function ($query) {
                    $query->where('id_organization', $this->organizationId)
                        ->orWhereHas('programOrganization', fn ($q) => $q->where('id_organization', $this->organizationId));
                })
                ->get();
        }

        return $results;
    }

    public function getFormattedHtmlResult(): string
    {
        $data = $this->check();
        if (empty($data) || ($data['foundations']->isEmpty() && $data['programs']->isEmpty() && $data['holidays']->isEmpty())) {
            return '';
        }

        // Your specific Styles
        $boxStyle = 'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle = 'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle = 'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle = 'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; margin-bottom: 4px; display: block;';

        $html = '';

        // Helper to format dates
        $fmt = fn ($s, $e) => Carbon::parse($s)->isSameDay($e)
            ? Carbon::parse($s)->translatedFormat('d M Y')
            : Carbon::parse($s)->translatedFormat('d M').' - '.Carbon::parse($e)->translatedFormat('d M Y');

        // Render Foundation
        if ($data['foundations']->isNotEmpty()) {
            $items = $data['foundations']->map(fn ($i) => "<li style='white-space: nowrap;'><span>{$i->name}</span><span style='{$dateStyle}'>{$fmt($i->start_date, $i->end_date)}</span></li>")->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Tanggal Penting Yayasan:</span><ul style='{$listStyle}'>$items</ul></div>";
        }

        // Render Programs
        if ($data['programs']->isNotEmpty()) {
            $items = $data['programs']->map(fn ($i) => "<li style='white-space: nowrap;'><span>{$i->nama_program_kerja}</span><span style='{$dateStyle}'>{$fmt($i->real_start_date, $i->real_end_date)}</span></li>")->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Program Kerja:</span><ul style='{$listStyle}'>$items</ul></div>";
        }

        // Render Holidays
        if ($data['holidays']->isNotEmpty()) {
            $items = $data['holidays']->map(fn ($i) => "<li style='white-space: nowrap;'><span>{$i->name}</span><span style='{$dateStyle}'>{$fmt($i->start_date, $i->end_date)}</span></li>")->implode('');
            $html .= "<div style='{$boxStyle}'><span style='{$titleStyle}'>Hari Libur / Cuti Bersama:</span><ul style='{$listStyle}'>$items</ul></div>";
        }

        return $html;
    }
}
