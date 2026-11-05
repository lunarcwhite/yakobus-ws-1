<?php

namespace App\Utils\Scorecard;

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\BudgetStat;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Carbon\Carbon;

class ScorecardDetailHelper
{
    /**
     * Helper aman untuk menghasilkan URL tanpa melempar exception bila route tidak terdefinisi/gagal.
     */
    public static function safeUrl(\Closure $callback): ?string
    {
        try {
            return $callback();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getDetailData(string $key): array
    {
        return match ($key) {
            'total_project' => self::getDetailTotalProject(),
            'approval_ed' => self::getDetailApprovalED(),
            'approval_ku' => self::getDetailApprovalKU(),
            'budget_pelaksanaan' => self::getDetailBudgetPelaksanaan(),
            'perencanaan_selesai' => self::getDetailPerencanaanSelesai(),
            'budget_pelaporan' => self::getDetailBudgetPelaporan(),
            'capaian_outcome' => self::getDetailCapaianOutcome(),
            'approval_keuangan' => self::getDetailApprovalKeuangan(),
            default => [
                'title' => 'Rincian Data',
                'description' => 'Tidak ada data detail untuk metrik ini.',
                'summary' => [],
                'items' => [],
                'cta_url' => null,
                'cta_label' => null,
            ],
        };
    }

    protected static function getDetailTotalProject(): array
    {
        $query = ProgramKerja::with(['organization']);
        QueryUtils::applyAccessControl($query);

        $allProjects = $query->latest('id')->get();
        $total = $allProjects->count();
        $approved = $allProjects->where('status_approval', StatusApproval::DIAPPROVE_PLH)->count();
        $menungguPlh = $allProjects->where('status_approval', StatusApproval::DIAJUKAN_KE_PLH)->count();
        $menungguKu = $allProjects->where('status_approval', StatusApproval::DIAJUKAN)->count();
        $draft = $allProjects->where('status_approval', StatusApproval::PENDING)->count();
        $direject = $allProjects->filter(fn($p) => in_array($p->status_approval, [StatusApproval::DIREJECT_PLH, StatusApproval::DIREJECT_KEPALA_UNIT]))->count();

        // Group by organization
        $distribution = $allProjects->groupBy('id_organization')->map(function ($items) {
            $orgName = $items->first()->organization?->nama_organization ?? 'Unknown';
            $tot = $items->count();
            $app = $items->where('status_approval', StatusApproval::DIAPPROVE_PLH)->count();
            return [
                'nama' => $orgName,
                'total' => $tot,
                'approved' => $app,
                'pct' => $tot > 0 ? round(($app / $tot) * 100, 1) : 0,
            ];
        })->sortByDesc('total')->values()->all();

        // 10 Recent projects
        $items = $allProjects->take(10)->map(function ($p) {
            $picName = ProgramKerjaPicPicker::get($p) ?? '-';
            $pUrl = self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $p->id]));
            $uUrl = $p->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $p->organization->nama_organization])) : null;

            return [
                'id' => $p->id,
                'nama' => $p->nama_program_kerja,
                'unit' => $p->organization?->nama_organization ?? '-',
                'pic' => $picName,
                'status_label' => $p->status_approval instanceof StatusApproval ? $p->status_approval->getLabel() : (StatusApproval::tryFrom((int)$p->status_approval)?->getLabel() ?? '-'),
                'status_color' => $p->status_approval instanceof StatusApproval ? $p->status_approval->getColor() : (StatusApproval::tryFrom((int)$p->status_approval)?->getColor() ?? 'gray'),
                'created_at' => $p->created_at ? $p->created_at->translatedFormat('d M Y') : '-',
                'url' => $pUrl,
                'unit_url' => $uUrl,
            ];
        })->all();

        return [
            'key' => 'total_project',
            'title' => 'Rincian Total Project',
            'subtitle' => 'Status persetujuan dan sebaran project yang terdaftar',
            'badge' => "{$approved} / {$total} Approved",
            'badge_color' => 'primary',
            'summary' => [
                ['label' => 'Total Project', 'value' => $total, 'color' => 'primary'],
                ['label' => 'Approved (PLH)', 'value' => $approved, 'color' => 'success'],
                ['label' => 'Menunggu PLH', 'value' => $menungguPlh, 'color' => 'warning'],
                ['label' => 'Menunggu KU', 'value' => $menungguKu, 'color' => 'info'],
                ['label' => 'Draft', 'value' => $draft, 'color' => 'gray'],
                ['label' => 'Direvisi/Reject', 'value' => $direject, 'color' => 'danger'],
            ],
            'distribution' => $distribution,
            'items' => $items,
            'cta_url' => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index'),
            'cta_label' => 'Kelola Seluruh Program Kerja',
        ];
    }

    protected static function getDetailApprovalED(): array
    {
        $query = ProgramKerja::where('status_approval', StatusApproval::DIAJUKAN_KE_PLH)
            ->with([
                'organization',
                'anggaranProgramKerja',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
                'tanggalPelaksanaanKegiatan.biWeeklyDates',
            ]);
        QueryUtils::applyAccessControl($query);

        $projects = $query->latest('updated_at')->get();
        $totalCount = $projects->count();

        $items = $projects->map(function ($p) {
            $totalAnggaran = (float) $p->anggaranProgramKerja->sum(function ($a) {
                return (float) ($a->q1_kuantitas * $a->q2_frekuensi * $a->q3_volume * $a->harga_satuan);
            });

            $events = $p->tanggalPelaksanaanKegiatan;
            $jadwalEvents = [];
            if ($events && $events->isNotEmpty()) {
                foreach ($events->take(2) as $ev) {
                    $dates = DisplayJadwalPelaksanaan::fetch($ev);
                    $jadwalEvents[] = $ev->nama_kegiatan . ': ' . implode(', ', $dates);
                }
            }

            $itemUrl = self::safeUrl(fn() => \App\Filament\Resources\ApprovalProgramKerjaPLHS\ApprovalProgramKerjaPLHResource::getUrl('index', ['tableSearch' => $p->nama_program_kerja]));
            $prokerUrl = self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $p->id]));
            $unitUrl = $p->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ApprovalProgramKerjaPLHS\ApprovalProgramKerjaPLHResource::getUrl('index', ['tableSearch' => $p->organization->nama_organization])) : null;

            return [
                'id' => $p->id,
                'nama' => $p->nama_program_kerja,
                'unit' => $p->organization?->nama_organization ?? '-',
                'pic' => ProgramKerjaPicPicker::get($p) ?? '-',
                'total_anggaran' => FormatAngkaJadiMataUang::rupiah($totalAnggaran),
                'jadwal_kegiatan' => !empty($jadwalEvents) ? implode('; ', $jadwalEvents) : '-',
                'tanggal' => $p->updated_at ? $p->updated_at->translatedFormat('d M Y H:i') : '-',
                'url' => $itemUrl ?? $prokerUrl,
                'proker_url' => $prokerUrl,
                'unit_url' => $unitUrl,
                'review_url' => \App\Filament\Resources\ApprovalProgramKerjaPLHS\ApprovalProgramKerjaPLHResource::getUrl('index'),
            ];
        })->all();

        return [
            'key' => 'approval_ed',
            'title' => 'Antrean Approval Executive Director',
            'subtitle' => 'Daftar program kerja yang telah disetujui Kepala Unit dan menunggu persetujuan PLH',
            'badge' => "{$totalCount} Menunggu Review",
            'badge_color' => $totalCount > 0 ? 'danger' : 'success',
            'summary' => [
                ['label' => 'Total Antrean', 'value' => $totalCount, 'color' => $totalCount > 0 ? 'danger' : 'success'],
            ],
            'items' => $items,
            'cta_url' => \App\Filament\Resources\ApprovalProgramKerjaPLHS\ApprovalProgramKerjaPLHResource::getUrl('index'),
            'cta_label' => 'Buka Halaman Approval PLH',
        ];
    }

    protected static function getDetailApprovalKU(): array
    {
        $query = ProgramKerja::where('status_approval', StatusApproval::DIAJUKAN)
            ->with([
                'organization',
                'anggaranProgramKerja',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
                'tanggalPelaksanaanKegiatan.biWeeklyDates',
            ]);
        QueryUtils::applyAccessControl($query);

        $projects = $query->latest('updated_at')->get();
        $totalCount = $projects->count();

        $items = $projects->map(function ($p) {
            $totalAnggaran = (float) $p->anggaranProgramKerja->sum(function ($a) {
                return (float) ($a->q1_kuantitas * $a->q2_frekuensi * $a->q3_volume * $a->harga_satuan);
            });

            $events = $p->tanggalPelaksanaanKegiatan;
            $jadwalEvents = [];
            if ($events && $events->isNotEmpty()) {
                foreach ($events->take(2) as $ev) {
                    $dates = DisplayJadwalPelaksanaan::fetch($ev);
                    $jadwalEvents[] = $ev->nama_kegiatan . ': ' . implode(', ', $dates);
                }
            }

            $itemUrl = self::safeUrl(fn() => \App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::getUrl('index', ['tableSearch' => $p->nama_program_kerja]));
            $prokerUrl = self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $p->id]));
            $unitUrl = $p->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::getUrl('index', ['tableSearch' => $p->organization->nama_organization])) : null;

            return [
                'id' => $p->id,
                'nama' => $p->nama_program_kerja,
                'unit' => $p->organization?->nama_organization ?? '-',
                'pic' => ProgramKerjaPicPicker::get($p) ?? '-',
                'total_anggaran' => FormatAngkaJadiMataUang::rupiah($totalAnggaran),
                'jadwal_kegiatan' => !empty($jadwalEvents) ? implode('; ', $jadwalEvents) : '-',
                'tanggal' => $p->updated_at ? $p->updated_at->translatedFormat('d M Y H:i') : '-',
                'url' => $itemUrl ?? $prokerUrl,
                'proker_url' => $prokerUrl,
                'unit_url' => $unitUrl,
                'review_url' => \App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::getUrl('index'),
            ];
        })->all();

        return [
            'key' => 'approval_ku',
            'title' => 'Antrean Approval Kepala Unit',
            'subtitle' => 'Daftar program kerja yang diajukan oleh PIC dan menunggu persetujuan Kepala Unit',
            'badge' => "{$totalCount} Menunggu Persetujuan",
            'badge_color' => $totalCount > 0 ? 'danger' : 'success',
            'summary' => [
                ['label' => 'Total Antrean', 'value' => $totalCount, 'color' => $totalCount > 0 ? 'danger' : 'success'],
            ],
            'items' => $items,
            'cta_url' => \App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::getUrl('index'),
            'cta_label' => 'Buka Halaman Approval Kepala Unit',
        ];
    }

    protected static function getDetailBudgetPelaksanaan(): array
    {
        $categories = BudgetStat::getBudgetPhasesPerCategory([
            'exclude_bos' => true,
            'exclude_investasi' => true,
            'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
            'tahun_pelajaran' => TahunPelajaran::currentId(),
        ]);

        $totalPerencanaan = (float) $categories->sum('perencanaan');
        $totalPersiapan = (float) $categories->sum('persiapan');
        $totalPelaporan = (float) $categories->sum('pelaporan');
        $sisaBudget = max(0, $totalPerencanaan - $totalPersiapan);
        $pct = $totalPerencanaan > 0 ? round(($totalPersiapan / $totalPerencanaan) * 100, 1) : 0.0;

        $categoryList = $categories->map(function ($cat) {
            $plan = (float) ($cat['perencanaan'] ?? 0);
            $prep = (float) ($cat['persiapan'] ?? 0);
            $rep = (float) ($cat['pelaporan'] ?? 0);
            $catPct = $plan > 0 ? round(($prep / $plan) * 100, 1) : 0.0;
            return [
                'name' => $cat['name'] ?? 'Lainnya',
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($plan),
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'pelaporan' => FormatAngkaJadiMataUang::rupiah($rep),
                'pct' => $catPct,
                'sisa' => FormatAngkaJadiMataUang::rupiah(max(0, $plan - $prep)),
            ];
        })->all();

        return [
            'key' => 'budget_pelaksanaan',
            'title' => 'Rincian Serapan Pencairan (Preparation / Planning)',
            'subtitle' => 'Serapan Pencairan = Preparation / Planning × 100%. Di atas 100% berarti nominal Preparation melebihi Planning. Reporting ditampilkan sebagai pembanding.',
            'badge' => "{$pct}% Serapan Pencairan",
            'badge_color' => $pct < 10 ? 'danger' : ($pct < 30 ? 'warning' : 'success'),
            'summary' => [
                ['label' => 'Total Perencanaan', 'value' => FormatAngkaJadiMataUang::rupiah($totalPerencanaan), 'color' => 'primary'],
                ['label' => 'Dana Dicairkan (Persiapan)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPersiapan), 'color' => 'info'],
                ['label' => 'Realisasi LPJ (Pelaporan)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPelaporan), 'color' => 'success'],
                ['label' => 'Sisa Alokasi Budget', 'value' => FormatAngkaJadiMataUang::rupiah($sisaBudget), 'color' => 'gray'],
            ],
            'categories' => $categoryList,
            'cta_url' => \App\Filament\Pages\Anggaran\DashboardAnggaran::getUrl(),
            'cta_label' => 'Buka Dashboard Budget',
        ];
    }

    protected static function getDetailPerencanaanSelesai(): array
    {
        $currentMonth = now()->month;
        $currentMonthName = now()->translatedFormat('F Y');

        $baseQuery = TanggalFrekuensiPelaksanaanProject::query()
            ->where(function ($q) use ($currentMonth) {
                $q->whereMonth('tanggal_mulai', $currentMonth)
                  ->orWhereMonth('tanggal_selesai', $currentMonth);
            })
            ->where(function ($q) {
                $q->whereHas('tanggalPelaksanaanKegiatan', function ($sq) {
                    $sq->whereIn('frekuensi', [
                        StatusFrekuensi::Bulanan,
                        StatusFrekuensi::Bulan2,
                        StatusFrekuensi::Kuartal,
                    ]);
                })
                ->orWhere(function ($sq) {
                    $sq->where(function ($ssq) {
                        $ssq->whereHas('tanggalPelaksanaanKegiatan', function ($sssq) {
                            $sssq->whereNotIn('frekuensi', [
                                StatusFrekuensi::Bulanan,
                                StatusFrekuensi::Bulan2,
                                StatusFrekuensi::Kuartal,
                            ])->orWhereNull('frekuensi');
                        });
                    })
                    ->whereRaw('id = (
                        SELECT t2.id 
                        FROM tanggal_frekuensi_pelaksanaan_projects t2 
                        WHERE t2.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
                        ORDER BY t2.tanggal_mulai ASC, t2.id ASC
                        LIMIT 1
                    )');
                });
            })
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
                'tanggalPelaksanaanKegiatan.biWeeklyDates',
            ]);

        QueryUtils::applyAccessControl($baseQuery, 'tanggalPelaksanaanKegiatan.programKerja');

        $events = $baseQuery->latest('tanggal_mulai')->get();
        $totalEvents = $events->count();
        $approvedCount = $events->where('status_perencanaan', StatusPerencanaan::APPROVED)->count();
        $submittedCount = $events->where('status_perencanaan', StatusPerencanaan::SUBMITTED)->count();
        $draftCount = $totalEvents - ($approvedCount + $submittedCount);
        $pct = $totalEvents > 0 ? round(($approvedCount / $totalEvents) * 100, 1) : 0.0;

        $items = $events->take(15)->map(function ($ev) {
            $kegiatan = $ev->tanggalPelaksanaanKegiatan;
            $proker = $kegiatan?->programKerja;
            $status = $ev->status_perencanaan;

            $statusLabel = match ($status) {
                StatusPerencanaan::APPROVED => 'Approved',
                StatusPerencanaan::SUBMITTED => 'Submitted',
                StatusPerencanaan::REJECTED => 'Rejected',
                default => 'Draft / Belum',
            };

            $statusColor = match ($status) {
                StatusPerencanaan::APPROVED => 'success',
                StatusPerencanaan::SUBMITTED => 'info',
                StatusPerencanaan::REJECTED => 'danger',
                default => 'gray',
            };

            $jadwalFormatted = DisplayJadwalPelaksanaan::getDetailState($ev);
            $jadwalColor = DisplayJadwalPelaksanaan::getDetailColor($ev);
            $jadwalTooltip = DisplayJadwalPelaksanaan::getDetailTooltip($ev);

            $frekuensiLabel = '-';
            if ($kegiatan && $kegiatan->frekuensi !== null) {
                $frekuensiLabel = $kegiatan->frekuensi instanceof StatusFrekuensi
                    ? $kegiatan->frekuensi->getLabel()
                    : (StatusFrekuensi::tryFrom((int)$kegiatan->frekuensi)?->getLabel() ?? '-');
            }

            $picName = $kegiatan?->employee?->nama;
            if (!$picName && $proker) {
                $picName = ProgramKerjaPicPicker::get($proker);
            }

            $itemUrl = $kegiatan ? self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $kegiatan->id])) : null;
            $prokerUrl = $proker ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $proker->id])) : null;
            $unitUrl = $proker?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $proker->organization->nama_organization])) : null;

            return [
                'id' => $ev->id,
                'nama' => $kegiatan?->nama_kegiatan ?? 'Unnamed Activity',
                'sub_kegiatan' => $ev->nama_sub_kegiatan ?? null,
                'proker' => $proker?->nama_program_kerja ?? '-',
                'unit' => $proker?->organization?->nama_organization ?? '-',
                'pic' => $picName ?? '-',
                'frekuensi' => $frekuensiLabel,
                'tanggal' => $jadwalFormatted,
                'tanggal_color' => $jadwalColor,
                'tanggal_tooltip' => $jadwalTooltip,
                'status_label' => $statusLabel,
                'status_color' => $statusColor,
                'url' => $itemUrl ?? $prokerUrl,
                'proker_url' => $prokerUrl,
                'unit_url' => $unitUrl,
            ];
        })->all();

        return [
            'key' => 'perencanaan_selesai',
            'title' => "Rincian Perencanaan Selesai ({$currentMonthName})",
            'subtitle' => 'Status kesiapan perencanaan teknis event/kegiatan yang dijadwalkan pada bulan ini',
            'badge' => "{$pct}% Selesai ({$approvedCount}/{$totalEvents} Event)",
            'badge_color' => $pct < 50 ? 'danger' : ($pct < 80 ? 'warning' : 'success'),
            'summary' => [
                ['label' => 'Total Event Bulan Ini', 'value' => $totalEvents, 'color' => 'primary'],
                ['label' => 'Perencanaan Approved', 'value' => $approvedCount, 'color' => 'success'],
                ['label' => 'Submitted (Menunggu)', 'value' => $submittedCount, 'color' => 'info'],
                ['label' => 'Draft / Belum Selesai', 'value' => $draftCount, 'color' => 'warning'],
            ],
            'items' => $items,
            'cta_url' => \App\Filament\Pages\MonitoringKeterlibatan\DashboardMonitoring::getUrl(),
            'cta_label' => 'Buka Dashboard Monitoring',
        ];
    }

    protected static function getDetailBudgetPelaporan(): array
    {
        $categories = BudgetStat::getBudgetPhasesPerCategory([
            'exclude_bos' => true,
            'exclude_investasi' => true,
            'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
            'tahun_pelajaran' => TahunPelajaran::currentId(),
        ]);

        $totalPerencanaan = (float) $categories->sum('perencanaan');
        $totalPersiapan = (float) $categories->sum('persiapan');
        $totalPelaporan = (float) $categories->sum('pelaporan');

        $pctRencana = $totalPerencanaan > 0 ? round(($totalPelaporan / $totalPerencanaan) * 100, 1) : 0.0;
        $pctCair = $totalPersiapan > 0 ? round(($totalPelaporan / $totalPersiapan) * 100, 1) : 0.0;

        $monthlyPhases = BudgetStat::getBudgetPhasesPerMonth([
            'exclude_bos' => true,
            'exclude_investasi' => true,
            'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
            'tahun_pelajaran' => TahunPelajaran::currentId(),
        ]);

        $currentPeriod = now();

        $monthlyList = $monthlyPhases->map(function ($item) use ($currentPeriod) {
            $plan = (float) ($item['perencanaan'] ?? 0);
            $prep = (float) ($item['persiapan'] ?? 0);
            $rep = (float) ($item['pelaporan'] ?? 0);
            $mPctPlan = $plan > 0 ? round(($rep / $plan) * 100, 1) : 0.0;
            $mPctPrep = $prep > 0 ? round(($rep / $prep) * 100, 1) : 0.0;
            return [
                'name' => $item['name'] ?? 'Bulan',
                'month_num' => $item['month_num'] ?? 0,
                'is_current' => $item['month_num'] === $currentPeriod->month && $item['year_num'] === $currentPeriod->year,
                'perencanaan' => FormatAngkaJadiMataUang::rupiah($plan),
                'persiapan' => FormatAngkaJadiMataUang::rupiah($prep),
                'pelaporan' => FormatAngkaJadiMataUang::rupiah($rep),
                'pct_rencana' => $mPctPlan,
                'pct_cair' => $mPctPrep,
                'sisa_belum_lpj' => FormatAngkaJadiMataUang::rupiah(max(0, $prep - $rep)),
            ];
        })->all();

        return [
            'key' => 'budget_pelaporan',
            'title' => 'Rincian Realisasi Pelaporan LPJ Keuangan',
            'subtitle' => 'Perbandingan nominal Reporting terhadap Planning dan Preparation, bukan persentase jumlah LPJ selesai. Di atas 100% berarti nominal Reporting melebihi pembandingnya.',
            'badge' => "{$pctRencana}% Realisasi LPJ ({$pctCair}% dari Dana Cair)",
            'badge_color' => $pctRencana < 10 ? 'danger' : ($pctRencana < 30 ? 'warning' : 'success'),
            'summary' => [
                ['label' => 'Total Perencanaan', 'value' => FormatAngkaJadiMataUang::rupiah($totalPerencanaan), 'color' => 'primary'],
                ['label' => 'Dana Dicairkan (Persiapan)', 'value' => FormatAngkaJadiMataUang::rupiah($totalPersiapan), 'color' => 'info'],
                ['label' => 'Realisasi LPJ Selesai', 'value' => FormatAngkaJadiMataUang::rupiah($totalPelaporan), 'color' => 'success'],
                ['label' => 'Rasio Reporting / Preparation', 'value' => "{$pctCair}%", 'color' => $pctCair < 50 ? 'warning' : 'success'],
            ],
            'monthly' => $monthlyList,
            'cta_url' => \App\Filament\Pages\Event\ApprovalLpj::getUrl(),
            'cta_label' => 'Buka Halaman Approval LPJ',
        ];
    }

    protected static function getDetailCapaianOutcome(): array
    {
        $query = ProgramKerja::with(['indikatorOutcome', 'organization']);
        QueryUtils::applyAccessControl($query);
        $projects = $query->get();

        $withOutcome = $projects->filter(fn($p) => $p->indikatorOutcome->isNotEmpty());
        $totalWithOutcome = $withOutcome->count();

        $optimalCount = 0;
        $sedangCount = 0;
        $rendahCount = 0;

        $projectList = $withOutcome->map(function ($p) use (&$optimalCount, &$sedangCount, &$rendahCount) {
            $pct = $p->capaian_outcome_pct ?? 0.0;
            if ($pct >= 70) {
                $optimalCount++;
            } elseif ($pct >= 40) {
                $sedangCount++;
            } else {
                $rendahCount++;
            }

            $prokerUrl = self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $p->id]));
            $unitUrl = $p->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $p->organization->nama_organization])) : null;

            return [
                'id' => $p->id,
                'nama' => $p->nama_program_kerja,
                'unit' => $p->organization?->nama_organization ?? '-',
                'indikator_count' => $p->indikatorOutcome->count(),
                'pct' => round((float) $pct, 1),
                'color' => $pct >= 70 ? 'success' : ($pct >= 40 ? 'warning' : 'danger'),
                'url' => $prokerUrl,
                'unit_url' => $unitUrl,
            ];
        })->sortByDesc('pct')->take(15)->values()->all();

        $avgOutcome = $withOutcome->isNotEmpty() ? round($withOutcome->avg('capaian_outcome_pct'), 1) : 0.0;

        return [
            'key' => 'capaian_outcome',
            'title' => 'Rincian Capaian Outcome',
            'subtitle' => 'Tingkat ketercapaian target indikator outcome pada program kerja',
            'badge' => "{$avgOutcome}% Rata-rata Capaian",
            'badge_color' => $avgOutcome < 40 ? 'danger' : ($avgOutcome < 70 ? 'warning' : 'success'),
            'summary' => [
                ['label' => 'Rata-rata Capaian', 'value' => "{$avgOutcome}%", 'color' => 'primary'],
                ['label' => 'Project Ada Indikator', 'value' => $totalWithOutcome, 'color' => 'info'],
                ['label' => 'Optimal (>= 70%)', 'value' => $optimalCount, 'color' => 'success'],
                ['label' => 'Sedang (40-69%)', 'value' => $sedangCount, 'color' => 'warning'],
                ['label' => 'Perlu Perhatian (< 40%)', 'value' => $rendahCount, 'color' => 'danger'],
            ],
            'items' => $projectList,
            'cta_url' => \App\Filament\Pages\MonitoringKeterlibatan\DashboardMonitoring::getUrl(),
            'cta_label' => 'Buka Dashboard Monitoring',
        ];
    }

    protected static function getDetailApprovalKeuangan(): array
    {
        // 1. Pencairan Anggaran
        $queryPencairan = PengajuanPencairanAnggaran::where(
            'status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE
        )->with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
            'tanggalPelaksanaanKegiatan.biWeeklyDates',
        ]);

        $pencairanList = $queryPencairan->latest('updated_at')->get();
        $countPencairan = $pencairanList->count();
        $totalNominalPencairan = (float) $pencairanList->sum('total_pencairan');

        $itemsPencairan = $pencairanList->take(10)->map(function ($item) {
            $kegiatan = $item->tanggalPelaksanaanKegiatan;
            $proker = $kegiatan?->programKerja;

            $jadwalEvent = '-';
            $jadwalColor = 'gray';
            $jadwalTooltip = null;
            $frekuensiLabel = '-';

            if ($kegiatan) {
                $jadwalArr = DisplayJadwalPelaksanaan::fetch($kegiatan);
                $jadwalEvent = implode(', ', $jadwalArr);
                $jadwalColor = DisplayJadwalPelaksanaan::getColor($kegiatan);
                $jadwalTooltip = DisplayJadwalPelaksanaan::getTooltip($kegiatan);
                $frekuensiLabel = $kegiatan->frekuensi instanceof StatusFrekuensi
                    ? $kegiatan->frekuensi->getLabel()
                    : (StatusFrekuensi::tryFrom((int)$kegiatan->frekuensi)?->getLabel() ?? '-');
            }

            $itemUrl = self::safeUrl(fn() => \App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource::getUrl('view', ['record' => $item->id]));
            $prokerUrl = $proker ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $proker->id])) : null;
            $unitUrl = $proker?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource::getUrl('index', ['tableSearch' => $proker->organization->nama_organization])) : null;

            return [
                'id' => $item->id,
                'nama' => $kegiatan?->nama_kegiatan ?? 'Unnamed Activity',
                'proker' => $proker?->nama_program_kerja ?? '-',
                'unit' => $proker?->organization?->nama_organization ?? '-',
                'frekuensi' => $frekuensiLabel,
                'jadwal' => $jadwalEvent,
                'jadwal_color' => $jadwalColor,
                'jadwal_tooltip' => $jadwalTooltip,
                'nominal' => FormatAngkaJadiMataUang::rupiah($item->total_pencairan),
                'tanggal' => $item->updated_at ? $item->updated_at->translatedFormat('d M Y') : '-',
                'url' => $itemUrl,
                'proker_url' => $prokerUrl,
                'unit_url' => $unitUrl,
            ];
        })->all();

        // 2. Honor Kegiatan
        $pendingHonorStatuses = [
            StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
            ...StatusApprovalProposal::pendingFinance(),
        ];

        $queryHonor = PengajuanHonor::whereIn(
            'status_approval', $pendingHonorStatuses
        )->with(['employee', 'organization']);

        $honorList = $queryHonor->latest('updated_at')->get();
        $countHonor = $honorList->count();
        $totalNominalHonor = (float) $honorList->sum('total_amount');

        $itemsHonor = $honorList->take(10)->map(function ($item) {
            $unitUrl = $item->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\PengajuanHonors\PengajuanHonorResource::getUrl('index', ['tableSearch' => $item->organization->nama_organization])) : null;
            $honorUrl = self::safeUrl(fn() => \App\Filament\Resources\PengajuanHonors\PengajuanHonorResource::getUrl('index', ['tableSearch' => $item->nama_employee ?? '']));

            return [
                'id' => $item->id,
                'nama' => $item->nama_employee ?? $item->employee?->nama ?? 'Guru / Pelatih',
                'proker' => $item->kegiatan ?? '-',
                'unit' => $item->organization?->nama_organization ?? $item->unit ?? '-',
                'nominal' => FormatAngkaJadiMataUang::rupiah($item->total_amount),
                'bulan' => $item->bulan ? Carbon::create()->month((int)$item->bulan)->translatedFormat('F') : '-',
                'url' => $honorUrl,
                'unit_url' => $unitUrl,
            ];
        })->all();

        $totalCount = $countPencairan + $countHonor;
        $totalNominalSemua = $totalNominalPencairan + $totalNominalHonor;

        $honorPrintUrl = self::safeUrl(fn() => route('honor.cetak-rekap', [
            'format' => 'per-kegiatan',
            'organization' => 'all',
            'bulan' => 'all',
            'status' => 'pending_finance',
            'in_out' => 'all',
            'source' => 'all',
        ]));

        return [
            'key' => 'approval_keuangan',
            'title' => 'Antrean Approval Finance',
            'subtitle' => 'Daftar pengajuan pencairan anggaran dan honorarium kegiatan yang menunggu persetujuan keuangan',
            'badge' => "{$totalCount} Menunggu Persetujuan",
            'badge_color' => $totalCount > 0 ? 'danger' : 'success',
            'summary' => [
                ['label' => 'Total Antrean', 'value' => $totalCount, 'color' => $totalCount > 0 ? 'danger' : 'success'],
                ['label' => 'Total Pengajuan', 'value' => FormatAngkaJadiMataUang::rupiah($totalNominalSemua), 'color' => 'primary'],
                ['label' => 'Pengajuan Pencairan', 'value' => "{$countPencairan} (" . FormatAngkaJadiMataUang::rupiah($totalNominalPencairan) . ")", 'color' => 'info'],
                [
                    'label' => 'Pengajuan Honor',
                    'value' => "{$countHonor} (" . FormatAngkaJadiMataUang::rupiah($totalNominalHonor) . ")",
                    'color' => 'warning',
                    'url' => $honorPrintUrl,
                    'link_label' => 'Buka Rekap Honor',
                ],
            ],
            'pencairan' => $itemsPencairan,
            'honor' => $itemsHonor,
            'cta_url' => \App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource::getUrl('index'),
            'cta_label' => 'Buka Halaman Pencairan Dana',
            'secondary_cta_url' => $honorPrintUrl,
            'secondary_cta_label' => 'Buka Rekap Honor (Menunggu Finance)',
        ];
    }
}
