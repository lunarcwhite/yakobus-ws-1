<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\EventProgressCalculator;
use App\Utils\Event\EventStatusCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CetakKalenderKeterlibatanController extends Controller
{
    public function cetak(Request $request)
    {
        $user = auth()->user();
        $employee = Employee::where('user_id', $user?->id)->first();

        // 1. Fetch Events via QueryUtils Access Control
        $eventQuery = TanggalPelaksanaanKegiatan::query();
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $eventIds = $eventQuery->pluck('id');

        $freqQuery = TanggalFrekuensiPelaksanaanProject::query()
            ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee',
                'panitiaEvent.peranPanitia',
                'panitiaEvent.aktorPanitiaProgramKerja.employee',
                'linimasaProgramKerja.employee',
            ])
            ->orderBy('tanggal_mulai', 'asc');

        // Apply Request Filters if passed from Dashboard
        $orgIds = \App\Utils\Monitoring\MonitoringOrgFilter::normalize($request->query('id_organization'));
        if ($orgIds !== null) {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($orgIds) {
                $q->whereIn('id_organization', $orgIds);
            });
        }

        $monthFilter = $request->query('month_filter');
        if ($monthFilter) {
            $freqQuery->where(function ($q) use ($monthFilter) {
                $q->whereMonth('tanggal_mulai', $monthFilter)
                    ->orWhereMonth('tanggal_selesai', $monthFilter);
            });
        }

        $eventFilter = $request->query('event_filter', 'all');
        $statusSelesai = $request->query('status_selesai', 'all');

        if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
            $freqQuery->whereNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
        } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
            $freqQuery->whereNotNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
        }

        if ($eventFilter === 'recent_10') {
            $freqQuery->limit(10);
        } elseif ($eventFilter === 'recent_20') {
            $freqQuery->limit(20);
        }

        $records = $freqQuery->get();

        // 2. Process records and build monthly event items
        $eventsByMonth = []; // Key: 'YYYY-MM', Value: ['month_label' => 'Juli 2026', 'year' => 2026, 'month' => 7, 'events' => [...]]

        foreach ($records as $record) {
            if (!$record->tanggal_mulai) continue;

            $startDate = Carbon::parse($record->tanggal_mulai);
            $endDate = $record->tanggal_selesai ? Carbon::parse($record->tanggal_selesai) : $startDate->copy();

            // Determine user involvement role for this event
            $roles = [];
            if ($employee) {
                // PIC Event check
                if ($record->tanggalPelaksanaanKegiatan?->id_employee == $employee->id) {
                    $roles[] = 'PIC Event';
                }

                // PIC Project check
                $programKerja = $record->tanggalPelaksanaanKegiatan?->programKerja;
                if ($programKerja) {
                    $isPicProject = $programKerja->aktor()
                        ->where('id_employee', $employee->id)
                        ->where('id_peran', \App\Slug\PicProject::getId())
                        ->exists();
                    if ($isPicProject) {
                        $roles[] = 'PIC Project';
                    }
                }

                // Panitia check
                if ($record->panitiaEvent) {
                    foreach ($record->panitiaEvent as $panitia) {
                        $isAktorPanitia = $panitia->aktorPanitiaProgramKerja
                            ->contains('id_employee', $employee->id);
                        if ($isAktorPanitia) {
                            $peranName = $panitia->peranPanitia?->peran_panitia ?? 'Panitia';
                            $roles[] = 'Panitia (' . $peranName . ')';
                        }
                    }
                }

                // Linimasa PIC check
                if ($record->linimasaProgramKerja) {
                    $linimasaItems = $record->linimasaProgramKerja
                        ->where('id_employee', $employee->id);
                    if ($linimasaItems->isNotEmpty()) {
                        $roles[] = 'PJ Sub-Task Linimasa';
                    }
                }
            }

            if (empty($roles)) {
                $roles[] = 'Peserta / Akses Unit';
            }

            $roleLabel = implode(', ', array_unique($roles));
            $faseBerjalan = EventProgressCalculator::getFaseBerjalan($record);
            $statusEvent = EventStatusCalculator::calculatePlanningStatus($record->linimasaProgramKerja());

            $eventItem = [
                'id' => $record->id,
                'project_name' => $record->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja ?? '-',
                'event_name' => $record->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '-',
                'sub_event_name' => $record->nama_sub_kegiatan ?? null,
                'role' => $roleLabel,
                'fase' => $faseBerjalan,
                'fase_color' => EventProgressCalculator::getFaseColor($faseBerjalan),
                'status' => $statusEvent,
                'status_color' => EventStatusCalculator::getStatusColor($statusEvent),
                'start_date' => $startDate,
                'end_date' => $endDate,
                'date_formatted' => $startDate->translatedFormat('d M Y') . ($endDate->ne($startDate) ? ' - ' . $endDate->translatedFormat('d M Y') : ''),
            ];

            // Loop months between startDate and endDate
            $currMonth = $startDate->copy()->startOfMonth();
            $endMonth = $endDate->copy()->startOfMonth();

            while ($currMonth->lte($endMonth)) {
                $monthKey = $currMonth->format('Y-m');
                if (!isset($eventsByMonth[$monthKey])) {
                    $eventsByMonth[$monthKey] = [
                        'year' => (int)$currMonth->format('Y'),
                        'month' => (int)$currMonth->format('m'),
                        'month_label' => $currMonth->translatedFormat('F Y'),
                        'events' => [],
                    ];
                }
                $eventsByMonth[$monthKey]['events'][] = $eventItem;
                $currMonth->addMonth();
            }
        }

        // Sort months ascending
        ksort($eventsByMonth);

        // Build mini calendar grids for each month
        $monthsData = [];
        foreach ($eventsByMonth as $key => $mData) {
            $year = $mData['year'];
            $month = $mData['month'];
            $firstDay = Carbon::create($year, $month, 1);
            $daysInMonth = $firstDay->daysInMonth;
            $startDayOfWeek = $firstDay->dayOfWeek; // 0 = Sun, 1 = Mon...
            $prevMonthDays = $firstDay->copy()->subMonth()->daysInMonth;

            $activeDays = [];
            foreach ($mData['events'] as $ev) {
                $evStart = $ev['start_date'];
                $evEnd = $ev['end_date'];

                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $cellDate = Carbon::create($year, $month, $d);
                    if ($cellDate->betweenIncluded($evStart->startOfDay(), $evEnd->endOfDay())) {
                        if (!isset($activeDays[$d])) {
                            $activeDays[$d] = [];
                        }
                        $activeDays[$d][] = $ev['event_name'] . ' (' . $ev['role'] . ')';
                    }
                }
            }

            $monthsData[] = [
                'month_label' => $mData['month_label'],
                'year' => $year,
                'month' => $month,
                'days_in_month' => $daysInMonth,
                'start_day_of_week' => $startDayOfWeek,
                'prev_month_days' => $prevMonthDays,
                'active_days' => $activeDays,
                'events' => $mData['events'],
            ];
        }

        return view('cetak.kalender-keterlibatan', [
            'user' => $user,
            'employee' => $employee,
            'monthsData' => $monthsData,
            'totalEvents' => $records->count(),
            'printedAt' => now()->translatedFormat('d F Y H:i'),
        ]);
    }
}
