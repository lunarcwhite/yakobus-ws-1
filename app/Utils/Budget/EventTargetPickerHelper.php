<?php

namespace App\Utils\Budget;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class EventTargetPickerHelper
{
    /**
     * Memodifikasi query dropdown frekuensi project agar terurut rapi
     * berdasarkan tanggal pelaksanaan terbaru dan mendukung pencarian lintas relasi.
     */
    public static function modifyEventQuery(Builder $query, ?string $search = null, ?string $context = null): Builder
    {
        $approvedStatuses = StatusApprovalProposal::approvedCases();
        $multiTanggalCases = StatusFrekuensi::multiTanggalCases();

        $query->with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalPelaksanaanKegiatan.biWeeklyDates',
            'tanggalPelaksanaanKegiatan.approvalProposal',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
            'approvalLpj',
            'realisasiAnggaran',
            'pengajuanPencairanAnggaran.pengajuanAnggaranDiambil',
            'defisits',
            'cashIns',
        ])
        ->whereHas('tanggalPelaksanaanKegiatan.approvalProposal', function (Builder $pq) use ($approvedStatuses) {
            $pq->whereIn('status_approved', $approvedStatuses);
        });

        // Context-aware filter:
        // 1. Defisit: Hanya event yang sudah mulai mencicil LPJ (memiliki realisasi anggaran tercatat)
        if ($context === 'defisit') {
            $query->where(function (Builder $q) {
                $q->whereHas('realisasiAnggaran')
                  ->orWhereHas('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.realisasiAnggaran');
            });
        }
        // 2. Cash In: Event yang sudah mencicil LPJ ATAU sudah memiliki dana pencairan yang disetujui Finance
        elseif ($context === 'cash_in') {
            $approvedPencairanCases = StatusApprovalPencairanAnggaran::approvedCases();
            $query->where(function (Builder $q) use ($approvedPencairanCases) {
                $q->whereHas('realisasiAnggaran')
                  ->orWhereHas('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.realisasiAnggaran')
                  ->orWhereHas('pengajuanPencairanAnggaran', function (Builder $pq) use ($approvedPencairanCases) {
                      $pq->whereIn('status_approval', $approvedPencairanCases);
                  })
                  ->orWhereHas('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.pengajuanPencairanAnggaran', function (Builder $pq) use ($approvedPencairanCases) {
                      $pq->whereIn('status_approval', $approvedPencairanCases);
                  });
            });
        }

        $query->where(function (Builder $q) use ($multiTanggalCases) {
            // 1. Multi-Tanggal (Bulanan, Bulan2, Kuartal):
            // Tampilkan seluruh record periode frekuensi karena masing-masing memiliki siklus pelaporan/pencairan tersendiri.
            $q->whereHas('tanggalPelaksanaanKegiatan', function (Builder $sq) use ($multiTanggalCases) {
                $sq->whereIn('frekuensi', $multiTanggalCases);
            })
            // 2. Single-Tanggal (Sekali, Harian, Mingguan, BiWeekly, DuaMingguan):
            // Kelompokkan hanya ke record pertama (LIMIT 1) karena seluruh rangkaian adalah satu kesatuan event kontinu.
            ->orWhere(function (Builder $sq) use ($multiTanggalCases) {
                $sq->where(function (Builder $ssq) use ($multiTanggalCases) {
                    $ssq->whereHas('tanggalPelaksanaanKegiatan', function (Builder $sssq) use ($multiTanggalCases) {
                        $sssq->whereNotIn('frekuensi', $multiTanggalCases)
                            ->orWhereNull('frekuensi');
                    });
                })
                ->whereRaw('tanggal_frekuensi_pelaksanaan_projects.id = (
                    SELECT t2.id 
                    FROM tanggal_frekuensi_pelaksanaan_projects t2 
                    WHERE t2.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
                    ORDER BY t2.tanggal_mulai ASC, t2.id ASC
                    LIMIT 1
                )');
            });
        })
        ->orderBy('tanggal_mulai', 'desc');

        if (filled($search)) {
            $search = trim($search);
            $searchLower = strtolower($search);

            $monthMap = [
                'januari' => '01', 'jan' => '01',
                'februari' => '02', 'feb' => '02',
                'maret' => '03', 'mar' => '03',
                'april' => '04', 'apr' => '04',
                'mei' => '05', 'may' => '05',
                'juni' => '06', 'jun' => '06',
                'juli' => '07', 'jul' => '07',
                'agustus' => '08', 'agu' => '08', 'agt' => '08',
                'september' => '09', 'sep' => '09',
                'oktober' => '10', 'okt' => '10', 'oct' => '10',
                'november' => '11', 'nov' => '11',
                'desember' => '12', 'des' => '12', 'dec' => '12',
            ];

            $query->where(function (Builder $q) use ($search, $searchLower, $monthMap) {
                $q->where('nama_sub_kegiatan', 'like', "%{$search}%")
                    ->orWhere('tanggal_mulai', 'like', "%{$search}%")
                    ->orWhere('tanggal_selesai', 'like', "%{$search}%")
                    ->orWhereHas('tanggalPelaksanaanKegiatan', function (Builder $kq) use ($search) {
                        $kq->where('nama_kegiatan', 'like', "%{$search}%")
                            ->orWhereHas('programKerja', function (Builder $pq) use ($search) {
                                $pq->where('nama_program_kerja', 'like', "%{$search}%")
                                    ->orWhereHas('organization', function (Builder $oq) use ($search) {
                                        $oq->where('nama_organization', 'like', "%{$search}%");
                                    });
                            });
                    });

                foreach ($monthMap as $mName => $mNum) {
                    if (str_contains($searchLower, $mName)) {
                        $q->orWhereMonth('tanggal_mulai', (int) $mNum)
                          ->orWhereMonth('tanggal_selesai', (int) $mNum);
                        break;
                    }
                }
            });
        }

        return $query;
    }

    /**
     * Format label opsi yang komprehensif untuk menu Cash In
     */
    public static function formatOptionLabelForCashIn(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $parent = $record->tanggalPelaksanaanKegiatan;
        $unit = $parent?->programKerja?->organization?->nama_organization ?? 'Unit -';
        $kegiatan = $parent?->nama_kegiatan ?? 'Kegiatan -';
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);

        $jadwal = DisplayJadwalPelaksanaan::getDetailState($record);
        $sisaBudget = LpjBudgetHelper::calculateSisaBudgetLPJ($record);
        $sisaCair = LpjBudgetHelper::calculateSisaPencairanBelumDiambil($record);

        $formattedSisaBudget = "Rp " . number_format($sisaBudget, 0, ',', '.');
        $formattedSisaCair = "Rp " . number_format($sisaCair, 0, ',', '.');

        $financialText = "Sisa LPJ: {$formattedSisaBudget}";
        if ($sisaCair > 0) {
            $financialText .= " | Sisa Cair: {$formattedSisaCair}";
        }

        $freqTag = $frekuensi ? " ({$frekuensi->getLabel()})" : '';
        $sub = $record->nama_sub_kegiatan ?: '';

        if ($frekuensi && $frekuensi->isMultiTanggal()) {
            $periodeText = ($sub && $sub !== $kegiatan) ? " [{$sub}]" : '';
            return "【{$unit}】 {$kegiatan}{$periodeText}{$freqTag}  ▸  📅 {$jadwal}  ▸  {$financialText}";
        }

        $subText = ($sub && $sub !== $kegiatan) ? " [{$sub}]" : '';
        return "【{$unit}】 {$kegiatan}{$subText}{$freqTag}  ▸  📅 {$jadwal}  ▸  {$financialText}";
    }

    /**
     * Format label opsi yang komprehensif untuk menu Defisit
     */
    public static function formatOptionLabelForDefisit(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $parent = $record->tanggalPelaksanaanKegiatan;
        $unit = $parent?->programKerja?->organization?->nama_organization ?? 'Unit -';
        $kegiatan = $parent?->nama_kegiatan ?? 'Kegiatan -';
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);

        $jadwal = DisplayJadwalPelaksanaan::getDetailState($record);
        $defisit = LpjBudgetHelper::calculateDefisitLPJ($record);
        $realisasi = LpjBudgetHelper::calculateTotalRealisasi($record);
        $formattedDefisit = "Rp " . number_format($defisit, 0, ',', '.');
        $formattedRealisasi = "Rp " . number_format($realisasi, 0, ',', '.');

        $freqTag = $frekuensi ? " ({$frekuensi->getLabel()})" : '';
        $sub = $record->nama_sub_kegiatan ?: '';

        $infoDefisit = "Defisit LPJ: {$formattedDefisit}";
        if ($realisasi > 0) {
            $infoDefisit .= " (Realisasi: {$formattedRealisasi})";
        }

        if ($frekuensi && $frekuensi->isMultiTanggal()) {
            $periodeText = ($sub && $sub !== $kegiatan) ? " [{$sub}]" : '';
            return "【{$unit}】 {$kegiatan}{$periodeText}{$freqTag}  ▸  📅 {$jadwal}  ▸  {$infoDefisit}";
        }

        $subText = ($sub && $sub !== $kegiatan) ? " [{$sub}]" : '';
        return "【{$unit}】 {$kegiatan}{$subText}{$freqTag}  ▸  📅 {$jadwal}  ▸  {$infoDefisit}";
    }

    /**
     * Format label opsi untuk Select Pengajuan Pencairan
     */
    public static function formatOptionLabelForPencairan(PengajuanPencairanAnggaran $record): string
    {
        $jenis = $record->jenis_pencairan_anggaran ?: 'Pencairan';
        $nominal = "Rp " . number_format((float) $record->total_pencairan, 0, ',', '.');
        $tglDibutuhkan = $record->tanggal_dibutuhkan
            ? Carbon::parse($record->tanggal_dibutuhkan)->translatedFormat('d M Y')
            : '-';
        $ket = $record->keterangan_kebutuhan_anggaran ? " - {$record->keterangan_kebutuhan_anggaran}" : '';

        return "[{$jenis}] #{$record->id} ({$nominal})  ▸  Tgl Dibutuhkan: {$tglDibutuhkan}{$ket}";
    }

    /**
     * Render Context Summary Card saat suatu event dipilih pada form Cash In atau Defisit
     */
    public static function renderEventSummaryCard($frekuensiId, string $type = 'cash_in'): ?HtmlString
    {
        if (empty($frekuensiId)) {
            return null;
        }

        $record = TanggalFrekuensiPelaksanaanProject::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalPelaksanaanKegiatan.biWeeklyDates',
            'tanggalPelaksanaanKegiatan.approvalProposal',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
            'approvalLpj',
            'realisasiAnggaran',
            'pengajuanPencairanAnggaran.pengajuanAnggaranDiambil',
            'defisits',
            'cashIns',
        ])->find($frekuensiId);

        if (! $record) {
            return null;
        }

        $parent = $record->tanggalPelaksanaanKegiatan;
        $unit = $parent?->programKerja?->organization?->nama_organization ?? 'Unit Tidak Diketahui';
        $proker = $parent?->programKerja?->nama_program_kerja ?? '-';
        $kegiatan = $parent?->nama_kegiatan ?? 'Kegiatan Tanpa Nama';
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);
        $freqLabel = $frekuensi?->getLabel() ?? 'Single';

        $sub = $record->nama_sub_kegiatan ?: '';
        $jadwal = DisplayJadwalPelaksanaan::getDetailState($record);
        $timeBadgeText = DisplayJadwalPelaksanaan::getDetailTooltip($record);
        $timeColor = DisplayJadwalPelaksanaan::getDetailColor($record);

        $proposal = $record->tanggalPelaksanaanKegiatan?->approvalProposal
            ?? $record->tanggalPelaksanaanKegiatan?->programKerja?->approvalProposal;
        $proposalStatus = StatusApprovalProposal::fromValue($proposal?->status_approved);
        $proposalStatusText = $proposalStatus?->getLabel() ?? 'Disetujui';
        $proposalColor = $proposalStatus?->getColor() ?? 'success';

        // Map status warna badge
        $colorStyles = [
            'danger' => 'background-color: rgba(239, 68, 68, 0.15); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.3);',
            'warning' => 'background-color: rgba(245, 158, 11, 0.15); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.3);',
            'success' => 'background-color: rgba(16, 185, 129, 0.15); color: #059669; border: 1px solid rgba(16, 185, 129, 0.3);',
            'primary' => 'background-color: rgba(99, 102, 241, 0.15); color: #4f46e5; border: 1px solid rgba(99, 102, 241, 0.3);',
            'info' => 'background-color: rgba(59, 130, 246, 0.15); color: #2563eb; border: 1px solid rgba(59, 130, 246, 0.3);',
            'gray' => 'background-color: rgba(107, 114, 128, 0.15); color: #4b5563; border: 1px solid rgba(107, 114, 128, 0.3);',
        ];
        $badgeStyle = $colorStyles[$timeColor] ?? $colorStyles['gray'];
        $proposalBadgeStyle = $colorStyles[$proposalColor] ?? $colorStyles['success'];

        $freqColor = $frekuensi?->getColor() ?? 'gray';
        $freqBadgeStyle = $colorStyles[$freqColor] ?? $colorStyles['gray'];

        // Data finansial
        $budgetCair = LpjBudgetHelper::calculateTotalAnggaran($record);
        $realisasi = LpjBudgetHelper::calculateTotalRealisasi($record);
        $hasLpj = $record->approvalLpj !== null;
        $realisasiCount = $record->realisasiAnggaran?->count() ?? 0;
        $isCicilLpj = $realisasiCount > 0;

        $lpjStatus = StatusApprovalProposal::fromValue($record->approvalLpj?->status_approved);
        $lpjStatusText = $hasLpj
            ? ($lpjStatus?->getLabel() ?? 'LPJ Tersedia')
            : ($isCicilLpj ? "Cicil LPJ ({$realisasiCount} item)" : 'Belum Ada LPJ');
        $lpjColor = $hasLpj ? ($lpjStatus?->getColor() ?? 'info') : ($isCicilLpj ? 'warning' : 'gray');
        $lpjBadgeStyle = $colorStyles[$lpjColor] ?? $colorStyles['gray'];

        $fmt = fn($val) => "Rp " . number_format((float)$val, 0, ',', '.');

        $kpiHtml = '';
        if ($type === 'cash_in') {
            $sisaLpj = LpjBudgetHelper::calculateSisaBudgetLPJ($record);
            $sisaCair = LpjBudgetHelper::calculateSisaPencairanBelumDiambil($record);
            $cashInRecorded = $record->cashIns->sum('jumlah_yang_dikembalikan');

            $kpiHtml = "
                <div class='yk-kpi-item'>
                    <span class='yk-kpi-label'>Budget Cair</span>
                    <span class='yk-kpi-value'>{$fmt($budgetCair)}</span>
                </div>
                <div class='yk-kpi-item'>
                    <span class='yk-kpi-label'>Realisasi LPJ</span>
                    <span class='yk-kpi-value'>{$fmt($realisasi)}</span>
                </div>
                <div class='yk-kpi-item yk-highlight-positive'>
                    <span class='yk-kpi-label'>Sisa Budget LPJ</span>
                    <span class='yk-kpi-value'>{$fmt($sisaLpj)}</span>
                </div>
                <div class='yk-kpi-item'>
                    <span class='yk-kpi-label'>Sisa Belum Diambil</span>
                    <span class='yk-kpi-value'>{$fmt($sisaCair)}</span>
                </div>
                <div class='yk-kpi-item'>
                    <span class='yk-kpi-label'>Cash In Tercatat</span>
                    <span class='yk-kpi-value'>{$fmt($cashInRecorded)}</span>
                </div>
            ";
        } else {
            $defisitLpj = LpjBudgetHelper::calculateDefisitLPJ($record);
            $defisitPaid = $record->defisits->sum('jumlah_defisit');
            $grossDefisit = max(0.0, $realisasi - $budgetCair);

            $kpiHtml = "
                <div class='yk-kpi-item'>
                    <span class='yk-kpi-label'>Budget Cair</span>
                    <span class='yk-kpi-value'>{$fmt($budgetCair)}</span>
                </div>
                <div class='yk-kpi-item'>
                    <span class='yk-kpi-label'>Realisasi LPJ</span>
                    <span class='yk-kpi-value'>{$fmt($realisasi)}</span>
                </div>
                <div class='yk-kpi-item'>
                    <span class='yk-kpi-label'>Defisit Riil Total</span>
                    <span class='yk-kpi-value'>{$fmt($grossDefisit)}</span>
                </div>
                <div class='yk-kpi-item yk-highlight-danger'>
                    <span class='yk-kpi-label'>Defisit Sisa Belum Diganti</span>
                    <span class='yk-kpi-value'>{$fmt($defisitLpj)}</span>
                </div>
                <div class='yk-kpi-item'>
                    <span class='yk-kpi-label'>Defisit/Reimburse Sudah Dibayar</span>
                    <span class='yk-kpi-value'>{$fmt($defisitPaid)}</span>
                </div>
            ";
        }

        $subBadge = ($sub && $sub !== $kegiatan)
            ? "<span class='yk-badge-sub'>{$sub}</span>"
            : '';

        $urlLpj = "/admin/tanggal-frekuensi-pelaksanaan-projects/{$record->id}/view-lpj";

        $html = "
        <div class='yk-event-target-card'>
            <style>
                .yk-event-target-card {
                    background: var(--yk-card-bg, #f8fafc);
                    border: 1px solid var(--yk-card-border, #e2e8f0);
                    border-radius: 12px;
                    padding: 16px;
                    margin-top: 4px;
                    margin-bottom: 8px;
                    font-size: 0.875rem;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
                }
                :is(.dark) .yk-event-target-card {
                    --yk-card-bg: #1e293b;
                    --yk-card-border: #334155;
                    color: #f1f5f9;
                }
                .yk-card-header {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    justify-content: space-between;
                    gap: 8px;
                    padding-bottom: 10px;
                    border-bottom: 1px solid var(--yk-card-border, #e2e8f0);
                    margin-bottom: 12px;
                }
                .yk-header-left {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 8px;
                }
                .yk-badge-unit {
                    display: inline-flex;
                    align-items: center;
                    padding: 3px 10px;
                    border-radius: 6px;
                    font-weight: 600;
                    font-size: 0.8125rem;
                    background-color: #3b82f6;
                    color: #ffffff;
                }
                .yk-badge-proker {
                    color: var(--yk-text-muted, #64748b);
                    font-size: 0.8125rem;
                }
                :is(.dark) .yk-badge-proker {
                    color: #94a3b8;
                }
                .yk-badge-freq {
                    display: inline-flex;
                    align-items: center;
                    padding: 3px 8px;
                    border-radius: 6px;
                    font-weight: 600;
                    font-size: 0.75rem;
                    background-color: #7c3aed;
                    color: #ffffff;
                }
                .yk-time-badge {
                    display: inline-flex;
                    align-items: center;
                    padding: 3px 10px;
                    border-radius: 9999px;
                    font-size: 0.75rem;
                    font-weight: 600;
                }
                .yk-card-body {
                    display: flex;
                    flex-direction: column;
                    gap: 10px;
                }
                .yk-title-row {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: baseline;
                    gap: 8px;
                }
                .yk-event-name {
                    font-size: 1.0625rem;
                    font-weight: 700;
                    color: var(--yk-title-color, #0f172a);
                    margin: 0;
                }
                :is(.dark) .yk-event-name {
                    color: #f8fafc;
                }
                .yk-badge-sub {
                    background: var(--yk-sub-bg, #e0f2fe);
                    color: #0369a1;
                    padding: 2px 8px;
                    border-radius: 4px;
                    font-size: 0.75rem;
                    font-weight: 600;
                }
                :is(.dark) .yk-badge-sub {
                    background: rgba(14, 165, 233, 0.2);
                    color: #38bdf8;
                }
                .yk-schedule-row {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 16px;
                    font-size: 0.875rem;
                    color: var(--yk-schedule-text, #334155);
                }
                :is(.dark) .yk-schedule-text {
                    color: #cbd5e1;
                }
                .yk-schedule-pill {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    font-weight: 600;
                }
                .yk-status-pill {
                    font-size: 0.75rem;
                    padding: 3px 8px;
                    border-radius: 6px;
                    font-weight: 500;
                    display: inline-flex;
                    align-items: center;
                    gap: 4px;
                }
                .yk-kpi-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                    gap: 8px;
                    margin-top: 6px;
                }
                .yk-kpi-item {
                    background: var(--yk-kpi-bg, #ffffff);
                    border: 1px solid var(--yk-kpi-border, #e2e8f0);
                    border-radius: 8px;
                    padding: 8px 12px;
                    display: flex;
                    flex-direction: column;
                    gap: 3px;
                }
                :is(.dark) .yk-kpi-item {
                    --yk-kpi-bg: #0f172a;
                    --yk-kpi-border: #334155;
                }
                .yk-kpi-label {
                    font-size: 0.6875rem;
                    text-transform: uppercase;
                    letter-spacing: 0.05em;
                    color: var(--yk-text-muted, #64748b);
                    font-weight: 600;
                }
                :is(.dark) .yk-kpi-label {
                    color: #94a3b8;
                }
                .yk-kpi-value {
                    font-size: 0.9375rem;
                    font-weight: 700;
                    color: var(--yk-val-color, #1e293b);
                }
                :is(.dark) .yk-kpi-value {
                    color: #f1f5f9;
                }
                .yk-highlight-positive {
                    border-color: rgba(16, 185, 129, 0.4);
                    background-color: rgba(16, 185, 129, 0.05);
                }
                .yk-highlight-positive .yk-kpi-value {
                    color: #059669;
                }
                :is(.dark) .yk-highlight-positive .yk-kpi-value {
                    color: #34d399;
                }
                .yk-highlight-danger {
                    border-color: rgba(239, 68, 68, 0.4);
                    background-color: rgba(239, 68, 68, 0.05);
                }
                .yk-highlight-danger .yk-kpi-value {
                    color: #dc2626;
                }
                :is(.dark) .yk-highlight-danger .yk-kpi-value {
                    color: #f87171;
                }
                .yk-card-footer {
                    display: flex;
                    align-items: center;
                    justify-content: flex-end;
                    margin-top: 6px;
                    padding-top: 8px;
                    border-top: 1px dashed var(--yk-card-border, #e2e8f0);
                }
                .yk-link-action {
                    font-size: 0.75rem;
                    font-weight: 600;
                    color: #2563eb;
                    text-decoration: none;
                    display: inline-flex;
                    align-items: center;
                    gap: 4px;
                }
                .yk-link-action:hover {
                    text-decoration: underline;
                }
                :is(.dark) .yk-link-action {
                    color: #60a5fa;
                }
            </style>

            <div class='yk-card-header'>
                <div class='yk-header-left'>
                    <span class='yk-badge-unit'>🏫 {$unit}</span>
                    <span class='yk-badge-proker'>📁 {$proker}</span>
                    <span class='yk-badge-freq' style='{$freqBadgeStyle}'>🔄 {$freqLabel}</span>
                </div>
                <span class='yk-time-badge' style='{$badgeStyle}'>
                    {$timeBadgeText}
                </span>
            </div>

            <div class='yk-card-body'>
                <div class='yk-title-row'>
                    <span class='yk-event-name'>{$kegiatan}</span>
                    {$subBadge}
                </div>

                <div class='yk-schedule-row'>
                    <span class='yk-schedule-pill'>
                        <span>📅 Tanggal Target:</span>
                        <strong>{$jadwal}</strong>
                    </span>
                    <span class='yk-status-pill' style='{$proposalBadgeStyle}'>
                        📋 Proposal: <strong>{$proposalStatusText}</strong>
                    </span>
                    <span class='yk-status-pill' style='{$lpjBadgeStyle}'>
                        📑 LPJ: <strong>{$lpjStatusText}</strong>
                    </span>
                </div>

                <div class='yk-kpi-grid'>
                    {$kpiHtml}
                </div>

                <div class='yk-card-footer'>
                    <a href='{$urlLpj}' target='_blank' rel='noopener' class='yk-link-action'>
                        <span>🔍 Buka Rincian LPJ & Frekuensi Pelaksanaan</span>
                        <span>↗</span>
                    </a>
                </div>
            </div>
        </div>
        ";

        return new HtmlString($html);
    }
}
