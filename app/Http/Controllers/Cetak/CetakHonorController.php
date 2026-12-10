<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Utils\Formater\RangeTanggalFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CetakHonorController extends Controller
{
    public const SUMBER_OPTIONS = [
        'all' => 'Semua Tipe / Sumber',
        'Non-Ekskur' => 'Non-Ekskur',
        'Ekskur' => 'Ekstrakurikuler (Ekskur)',
        'Bina Prestasi Akademik' => 'Bina Prestasi Akademik',
        'Bina Prestasi Non-Akademik' => 'Bina Prestasi Non-Akademik',
        'Pendalaman Materi' => 'Pendalaman Materi',
        'Bimbingan Khusus' => 'Bimbingan Khusus',
    ];

    public function cetakRekap(Request $request)
    {
        $user = Auth::user();
        
        // Define organizations accessible based on user roles
        if ($user->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $organizations = Organization::yangDitampilkan()->get();
        } else {
            $organizations = Organization::yangDitampilkan()->whereIn('id', $user->organizationIds())->get();
        }

        // Get filter inputs
        $defaultBulan = (string) Bulan::getTargetMonthForDate(now());
        $filterFormat = $request->input('format', 'per-kegiatan');
        $filterBulan = $request->input('bulan', $defaultBulan);
        $filterOrganization = $request->input('organization', 'all');
        $filterStatus = $request->input('status', 'all_active');
        $filterInOut = $request->input('in_out', 'all');
        $filterSource = $request->input('source', $request->input('sumber', 'all'));

        // Force organization filter if not admin/finance/plh
        if (!$user->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            if ($filterOrganization !== 'all' && !$organizations->contains('id', (int)$filterOrganization)) {
                $filterOrganization = $user->organizationId() ? (string)$user->organizationId() : 'all';
            }
        }

        // Base query for honor reports
        $query = PengajuanHonor::query()->with(['employee', 'rekapHonorPerOrang']);

        // Filter by approval status
        if ($filterStatus === 'approved_finance') {
            $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value);
        } elseif ($filterStatus === 'not_rejected_finance') {
            $query->where('status_approval', '!=', StatusApprovalProposal::DIREJECT_FINANCE->value);
        } elseif ($filterStatus === 'pending_finance') {
            $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value);
        } else {
            // all_active default: includes pending finance (approved by KU) and approved finance
            $query->whereIn('status_approval', [
                StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
                StatusApprovalProposal::DIAPPROVE_FINANCE->value,
            ]);
        }

        if (!$user->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $allowedUnitNames = $organizations->pluck('nama_organization')->filter()->all();
            $query->whereIn('unit', $allowedUnitNames);
        }

        // Apply filters
        if ($filterOrganization && $filterOrganization != 'all') {
            // Find organization name to filter by 'unit' column in pengajuan_honors
            $org = Organization::find($filterOrganization);
            if ($org) {
                $query->where('unit', $org->nama_organization);
            }
        }

        // Filter by source / tipe
        if ($filterSource && $filterSource !== 'all') {
            $query->where('source', $filterSource);
        }

        // Get records
        $records = $query->get();

        // Filter by IN / OUT category
        if ($filterInOut === 'IN') {
            $records = $records->filter(function ($item) {
                return $item->isInternal();
            });
        } elseif ($filterInOut === 'OUT') {
            $records = $records->filter(function ($item) {
                return $item->isEksternal();
            });
        }

        // Filter by month: Prioritaskan kolom 'bulan' pengajuan honor, fallback ke RangeTanggalFilter jika kosong
        if ($filterBulan && $filterBulan != 'all') {
            $records = $records->filter(function ($record) use ($filterBulan) {
                if (filled($record->bulan)) {
                    return (int) $record->bulan === (int) $filterBulan;
                }

                if (!empty($record->tanggal)) {
                    $dates = RangeTanggalFilter::parse($record->tanggal);
                    if ($dates) {
                        [$start, $end] = $dates;
                        return RangeTanggalFilter::isDateInMonthRange($start, $filterBulan) || RangeTanggalFilter::isDateInMonthRange($end, $filterBulan);
                    }
                }

                return false;
            });
        }

        // Calculate summary statistics from raw records before grouping
        $rawRecords = clone $records;
        $grandTotalHonor = (float) $rawRecords->sum('fee');
        $grandTotalTransport = (float) $rawRecords->sum(function ($item) {
            return (float) ($item->total_amount ?? 0) - (float) ($item->fee ?? 0);
        });
        $grandTotalAll = (float) $rawRecords->sum('total_amount');

        $inRecords = $rawRecords->filter(fn ($item) => $item->isInternal());
        $outRecords = $rawRecords->filter(fn ($item) => $item->isEksternal());

        $totalIn = (float) $inRecords->sum('total_amount');
        $totalOut = (float) $outRecords->sum('total_amount');

        $getPenerimaKey = function ($item) {
            if (!empty($item->id_employee)) {
                return 'emp_' . $item->id_employee;
            }
            if (!empty($item->rekap_honor_per_orang_id)) {
                return 'rekap_' . $item->rekap_honor_per_orang_id;
            }
            $rawName = $item->nama_employee ?? $item->employee?->nama ?? '';
            return 'name_' . mb_strtoupper(trim($rawName), 'UTF-8');
        };

        $totalPenerimaCount = $rawRecords->map($getPenerimaKey)->filter(fn ($k) => $k !== 'name_')->unique()->count();
        $countIn = $inRecords->map($getPenerimaKey)->filter(fn ($k) => $k !== 'name_')->unique()->count();
        $countOut = $outRecords->map($getPenerimaKey)->filter(fn ($k) => $k !== 'name_')->unique()->count();

        $totalApprovedFinance = (float) $rawRecords
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value)
            ->sum('total_amount');
        $countApprovedFinance = $rawRecords
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value)
            ->count();

        $totalPendingFinance = (float) $rawRecords
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value)
            ->sum('total_amount');
        $countPendingFinance = $rawRecords
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value)
            ->count();

        $averagePerPenerima = $totalPenerimaCount > 0 ? round($grandTotalAll / $totalPenerimaCount) : 0.0;

        $selectedOrganizationName = 'Semua Unit/Divisi';
        if ($filterOrganization && $filterOrganization !== 'all') {
            $orgObj = $organizations->firstWhere('id', (int) $filterOrganization) ?? Organization::find($filterOrganization);
            if ($orgObj) {
                $selectedOrganizationName = $orgObj->nama_organization;
            }
        } elseif (!$user->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $selectedOrganizationName = $user->organization?->nama_organization ?? 'Unit Terkait';
        }

        // Group data based on selected format
        if ($filterFormat === 'per-individu') {
            $records = $records->groupBy(function ($item) {
                if ($item->rekap_honor_per_orang_id) {
                    return 'rekap_' . $item->rekap_honor_per_orang_id;
                }
                $rawName = $item->nama_employee ?? $item->employee?->nama ?? '';
                $normalizedName = mb_strtoupper(trim($rawName), 'UTF-8');
                return $normalizedName . '_' . $item->bulan;
            })->map(function ($group) {
                $first = $group->first();
                $kegiatanList = $group->pluck('kegiatan')->unique()->filter()->implode(', ');
                $unitList = $group->pluck('unit')->unique()->filter()->implode(', ');
                $sourceList = $group->pluck('source')->unique()->filter()->implode(', ');
                $rekap = $first->rekapHonorPerOrang;
                $rekapName = $rekap?->nama;
                $rawName = filled($rekapName) ? $rekapName : ($first->nama_employee ?? $first->employee?->nama ?? '');
                $inOutList = $group->map(function ($item) {
                    return $item->isEksternal() ? 'OUT' : 'IN';
                })->unique()->values()->implode(', ');

                $firstEmpId = $first->id_employee ?? $rekap?->id_employee;
                $firstIsInternal = $first->isInternal();

                return (object)[
                    'id_employee' => $firstEmpId,
                    'nama_employee' => mb_strtoupper(trim($rawName), 'UTF-8'),
                    'in_out' => $inOutList ?: ($firstIsInternal ? 'IN' : 'OUT'),
                    'unit' => $unitList ?: ($first->unit ?? '-'),
                    'bulan' => $first->bulan,
                    'kegiatan_list' => $kegiatanList,
                    'source_list' => $sourceList ?: '-',
                    'total_fee' => $group->sum('fee'),
                    'total_transport' => $group->sum(function ($item) {
                        return $item->total_amount - $item->fee;
                    }),
                    'grand_total' => $group->sum('total_amount'),
                ];
            })->values();

            // Sort by nama_employee ascending
            $records = $records->sortBy(function ($item) {
                return $item->nama_employee;
            }, SORT_NATURAL | SORT_FLAG_CASE)->values();
        } else {
            // Default: per-kegiatan
            $records = $records->groupBy(function ($item) {
                return $item->kegiatan . '_' . $item->unit . '_' . $item->tanggal;
            })->map(function ($group) {
                $first = $group->first();
                $penerimaList = $group->pluck('nama_employee')->unique()->filter()->sort(SORT_NATURAL | SORT_FLAG_CASE)->implode(', ');
                $inOutList = $group->map(function ($item) {
                    return $item->isEksternal() ? 'OUT' : 'IN';
                })->unique()->values()->implode(', ');

                return (object)[
                    'kegiatan' => $first->kegiatan,
                    'in_out' => $inOutList ?: 'IN',
                    'unit' => $first->unit,
                    'tanggal' => $first->tanggal,
                    'source' => $first->source ?? '-',
                    'jumlah_penerima' => $group->pluck('id_employee')->unique()->count(),
                    'penerima_list' => $penerimaList,
                    'total_fee' => $group->sum('fee'),
                    'total_transport' => $group->sum(function ($item) {
                        return $item->total_amount - $item->fee;
                    }),
                    'grand_total' => $group->sum('total_amount'),
                ];
            })->values();

            // Sort
            $records = $records->sortBy(function ($item) {
                return $item->unit . '_' . $item->tanggal . '_' . $item->kegiatan;
            })->values();
        }

        // Check if PDF generation is requested
        if ($request->has('cetak') && $request->cetak === 'pdf') {
            $statusLabel = match ($filterStatus) {
                'not_rejected_finance' => 'Semua Pengajuan selain Ditolak Finance',
                'approved_finance' => 'Hanya Approved Keuangan',
                'pending_finance' => 'Menunggu Approval Keuangan (Pending)',
                default => 'Semua (Pending & Approved Keuangan)',
            };

            $inOutLabel = match ($filterInOut) {
                'IN' => 'Hanya IN (Internal)',
                'OUT' => 'Hanya OUT (Eksternal)',
                default => 'Semua (IN & OUT)',
            };

            $sumberLabel = self::SUMBER_OPTIONS[$filterSource] ?? 'Semua Tipe / Sumber';

            $data = [
                'records' => $records,
                'format' => $filterFormat,
                'status' => $statusLabel,
                'filterStatus' => $filterStatus,
                'in_out' => $inOutLabel,
                'filterInOut' => $filterInOut,
                'sumber' => $sumberLabel,
                'filterSource' => $filterSource,
                'bulan' => $filterBulan != 'all' ? Bulan::fromInt((int)$filterBulan) : 'Semua Bulan',
                'unit' => $filterOrganization != 'all' ? (Organization::find($filterOrganization)->nama_organization ?? 'Semua Unit') : 'Semua Unit',
            ];

            $pdf = Pdf::loadView('pdf.rekap-honor', $data)
                ->setPaper('a4', 'landscape')
                ->setOption('margin-top', 10)
                ->setOption('margin-right', 10)
                ->setOption('margin-bottom', 10)
                ->setOption('margin-left', 10);

            return $pdf->stream('Rekap_Honor_' . ($filterFormat === 'per-individu' ? 'Per_Individu_' : 'Per_Kegiatan_') . date('Y-m-d') . '.pdf');
        }

        // Otherwise show normal view with filters and preview
        return view('cetak.rekap-honor', [
            'organizations' => $organizations,
            'records' => $records,
            'filterFormat' => $filterFormat,
            'filterBulan' => $filterBulan,
            'filterOrganization' => $filterOrganization,
            'filterStatus' => $filterStatus,
            'filterInOut' => $filterInOut,
            'filterSource' => $filterSource,
            'sumberOptions' => self::SUMBER_OPTIONS,
            'grandTotalHonor' => $grandTotalHonor,
            'grandTotalTransport' => $grandTotalTransport,
            'grandTotalAll' => $grandTotalAll,
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'totalPenerimaCount' => $totalPenerimaCount,
            'countIn' => $countIn,
            'countOut' => $countOut,
            'totalApprovedFinance' => $totalApprovedFinance,
            'countApprovedFinance' => $countApprovedFinance,
            'totalPendingFinance' => $totalPendingFinance,
            'countPendingFinance' => $countPendingFinance,
            'averagePerPenerima' => $averagePerPenerima,
            'selectedOrganizationName' => $selectedOrganizationName,
        ]);
    }
}

