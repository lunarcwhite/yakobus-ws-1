<?php

namespace App\Services\Export;

use App\Enums\StatusFrekuensi;
use App\Models\ProgramKerja;
use App\Models\TujuanEvent;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Event\OutputKunciHelper;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectReportCsvExportService
{
    public const HEADERS = [
        'No',
        'Nama Project',
        'Unit / Divisi',
        'Tahun Pelajaran',
        'PIC Project',
        'Status Project Report',
        'Outcome Project',
        'Indikator Outcome',
        'Aktual Outcome',
        'Nama Event',
        'Frekuensi Event',
        'Sub Kegiatan / Periode',
        'Rencana Tanggal',
        'Aktual Tanggal',
        'Rencana Budget Event (Rp)',
        'Aktual Budget Frekuensi (Rp)',
        'Total Realisasi Event (Rp)',
        'Surplus / Defisit Event (Rp)',
        'Serapan Budget Event (%)',
        'Target Output',
        'Ketercapaian Output',
        'Target Sasaran Peserta',
        'Aktual Kehadiran Peserta',
        'Kehadiran Panitia',
        'Kesesuaian Rundown',
        'Penyampaian Materi',
        'Ketepatan Waktu Linimasa',
        'Ketercapaian Tujuan Event',
        'Status LPJ Event',
        'Catatan Refleksi & Feedback',
        'Catatan Penolakan / Review',
    ];

    /**
     * Eager load relations required for high-speed export without N+1 query.
     */
    public static function eagerLoadRelations($query)
    {
        return $query->with([
            'organization',
            'tahunPelajaran',
            'approvalProjectReport',
            'aktor.peran',
            'aktor.employee',
            'outcome.indikatorOutcome',
            'tanggalPelaksanaanKegiatan.tanggalPelaksanaanKegiatanDesain',
            'tanggalPelaksanaanKegiatan.biWeeklyDates',
            'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
            'tanggalPelaksanaanKegiatan.sasaranPeserta',
            'tanggalPelaksanaanKegiatan.kegiatanOutputKunci.outputOutcome',
            'tanggalPelaksanaanKegiatan.tujuanEvent',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.outputKunciFrekuensiKegiatan',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.tujuanEventFrekuensi',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.rincianPeserta',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.sasaranPeserta',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.aktorPanitia',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.rundownEventPersiapan',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.rundownPersiapan',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.daftarMateriPersiapan',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.approvalLpj',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.realisasiAnggaran',
            'feedbackRefleksiProgramKerja.creator',
        ]);
    }

    /**
     * Stream single project export to CSV.
     */
    public function downloadSingleProject(ProgramKerja $project): StreamedResponse
    {
        $filename = 'Project-Report-' . str_replace([' ', '/', '\\'], '-', $project->nama_program_kerja ?? 'Project') . '-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($project) {
            $stream = fopen('php://output', 'w');
            fputs($stream, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($stream, self::HEADERS, ';');

            $project->load([
                'organization',
                'tahunPelajaran',
                'approvalProjectReport',
                'aktor.peran',
                'aktor.employee',
                'outcome.indikatorOutcome',
                'tanggalPelaksanaanKegiatan.tanggalPelaksanaanKegiatanDesain',
                'tanggalPelaksanaanKegiatan.biWeeklyDates',
                'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
                'tanggalPelaksanaanKegiatan.sasaranPeserta',
                'tanggalPelaksanaanKegiatan.kegiatanOutputKunci.outputOutcome',
                'tanggalPelaksanaanKegiatan.tujuanEvent',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.outputKunciFrekuensiKegiatan',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.tujuanEventFrekuensi',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.rincianPeserta',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.sasaranPeserta',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.aktorPanitia',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.rundownEventPersiapan',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.rundownPersiapan',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.daftarMateriPersiapan',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.approvalLpj',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.realisasiAnggaran',
                'feedbackRefleksiProgramKerja.creator',
            ]);

            $rowNumber = 1;
            $this->writeProjectRows($project, $stream, $rowNumber);

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Stream multiple projects export to CSV with chunking.
     */
    public function downloadMultipleProjects($query, string $filename = 'Laporan-Konsolidasi-Seluruh-Project.csv'): StreamedResponse
    {
        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            fputs($stream, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($stream, self::HEADERS, ';');

            $rowNumber = 1;

            self::eagerLoadRelations($query)->chunk(50, function ($projects) use ($stream, &$rowNumber) {
                foreach ($projects as $project) {
                    $this->writeProjectRows($project, $stream, $rowNumber);
                }
            });

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Write project rows to the open stream.
     */
    public function writeProjectRows(ProgramKerja $project, $stream, int &$rowNumber): void
    {
        // 1. Project level metadata
        $namaProject = $project->nama_program_kerja ?? '-';
        $unit = $project->organization?->nama_organization ?? '-';
        $tahun = $project->tahunPelajaran?->tahun_pelajaran ?? '-';
        $pic = ProgramKerjaPicPicker::get($project) ?? '-';

        $approval = $project->approvalProjectReport;
        $statusReport = $approval?->status_approved?->getLabel() ?? ($approval?->status_report ? 'Submitted' : 'Draft (Belum Submit)');
        $catatanPenolakan = $approval?->catatan ?? '-';

        // Outcomes & Indikators
        $outcomes = [];
        $indikators = [];
        $aktualOutcomes = [];
        foreach ($project->outcome ?? [] as $out) {
            if (!empty($out->outcome)) {
                $outcomes[] = $out->outcome;
            }
            foreach ($out->indikatorOutcome ?? [] as $ind) {
                if (!empty($ind->indikator_outcome)) {
                    $indikators[] = $ind->indikator_outcome;
                }
                if ($ind->aktual !== null && $ind->aktual !== '') {
                    $aktualOutcomes[] = $ind->aktual;
                }
            }
        }
        $outcomeStr = !empty($outcomes) ? implode('; ', array_unique($outcomes)) : '-';
        $indikatorStr = !empty($indikators) ? implode('; ', $indikators) : '-';
        $aktualOutcomeStr = !empty($aktualOutcomes) ? implode('; ', $aktualOutcomes) : '-';

        // Feedback & Refleksi
        $feedbacks = [];
        foreach ($project->feedbackRefleksiProgramKerja ?? [] as $fb) {
            if (!empty($fb->feedback)) {
                $creator = $fb->creator?->name ? " ({$fb->creator->name})" : '';
                $cleanFb = trim(preg_replace('/\s+/', ' ', strip_tags($fb->feedback)));
                $feedbacks[] = $cleanFb . $creator;
            }
        }
        $feedbackStr = !empty($feedbacks) ? implode(' | ', $feedbacks) : '-';

        // Events
        $events = $project->tanggalPelaksanaanKegiatan ?? collect();

        // Edge case: Project has no events
        if ($events->isEmpty()) {
            fputcsv($stream, [
                $rowNumber++,
                $namaProject,
                $unit,
                $tahun,
                $pic,
                $statusReport,
                $outcomeStr,
                $indikatorStr,
                $aktualOutcomeStr,
                '-',
                '-',
                '-',
                '-',
                '-',
                0,
                0,
                0,
                0,
                '0%',
                '-',
                '-',
                '-',
                '-',
                '-',
                '-',
                '-',
                '-',
                '-',
                '-',
                $feedbackStr,
                $catatanPenolakan,
            ], ';');
            return;
        }

        foreach ($events as $event) {
            $namaEvent = $event->nama_kegiatan ?? '-';
            $frekuensiEvent = $event->frekuensi?->getLabel() ?? '-';

            // Planned budget for this event
            $rencanaBudgetEvent = (int) ($event->anggaranProgramKerja?->sum('total_budget_line') ?? 0);

            // Target participant from event level (fallback)
            $sasaranPesertaCount = (int) ($event->sasaranPeserta?->sum('jumlah_peserta') ?? 0);

            // Target outputs for this event
            $targetOutputList = [];
            foreach ($event->kegiatanOutputKunci ?? [] as $to) {
                if ($to->outputOutcome) {
                    $targetOutputList[] = trim(($to->outputOutcome->target ?? '') . ' ' . ($to->outputOutcome->output_outcome ?? ''));
                } else {
                    $targetOutputList[] = trim(($to->target ?? '') . ' ' . ($to->output_kunci ?? ''));
                }
            }
            $targetOutputStr = !empty($targetOutputList) ? implode('; ', $targetOutputList) : '-';

            // Pre-calculate total realisasi for the entire event across its frequencies
            $frekuensis = $event->tanggalFrekuensiPelaksanaanProject ?? collect();
            $totalRealisasiEvent = 0;
            foreach ($frekuensis as $f) {
                $totalRealisasiEvent += (int) ($f->realisasiAnggaran?->sum('total') ?? 0);
            }
            $surplusDefisitEvent = $rencanaBudgetEvent - $totalRealisasiEvent;
            $serapanPersen = $rencanaBudgetEvent > 0
                ? round(($totalRealisasiEvent / $rencanaBudgetEvent) * 100, 1) . '%'
                : ($totalRealisasiEvent > 0 ? '>100%' : '0%');

            // Edge case: Event has no frekuensi records
            if ($frekuensis->isEmpty()) {
                $desain = $event->tanggalPelaksanaanKegiatanDesain;
                $pMulai = $desain?->tanggal_mulai_kegiatan ?? $event->tanggal_mulai_kegiatan;
                $pSelesai = $desain?->tanggal_selesai_kegiatan ?? $event->tanggal_selesai_kegiatan;
                $rencanaTgl = ($pMulai && $pSelesai)
                    ? (Carbon::parse($pMulai)->isSameDay(Carbon::parse($pSelesai))
                        ? Carbon::parse($pMulai)->format('d M Y')
                        : Carbon::parse($pMulai)->format('d M Y') . ' - ' . Carbon::parse($pSelesai)->format('d M Y'))
                    : '-';

                fputcsv($stream, [
                    $rowNumber++,
                    $namaProject,
                    $unit,
                    $tahun,
                    $pic,
                    $statusReport,
                    $outcomeStr,
                    $indikatorStr,
                    $aktualOutcomeStr,
                    $namaEvent,
                    $frekuensiEvent,
                    '-',
                    $rencanaTgl,
                    '-',
                    $rencanaBudgetEvent,
                    0,
                    $totalRealisasiEvent,
                    $surplusDefisitEvent,
                    $serapanPersen,
                    $targetOutputStr,
                    '-',
                    $sasaranPesertaCount > 0 ? "{$sasaranPesertaCount} Peserta" : '-',
                    '-',
                    '-',
                    '-',
                    '-',
                    '-',
                    '-',
                    '-',
                    $feedbackStr,
                    $catatanPenolakan,
                ], ';');
                continue;
            }

            // Target Tujuan for this event (used for matching target vs aktual)
            $targetTujuan = $event->tujuanEvent ?? collect();

            // Iterate over each frequency period
            foreach ($frekuensis as $freqIndex => $freq) {
                $subKegiatan = !empty($freq->nama_sub_kegiatan)
                    ? $freq->nama_sub_kegiatan
                    : ('Periode ' . ($freqIndex + 1));

                // 1. Rencana Tanggal
                if ($freq->tanggal_mulai && $freq->tanggal_selesai) {
                    $tMulai = Carbon::parse($freq->tanggal_mulai);
                    $tSelesai = Carbon::parse($freq->tanggal_selesai);
                    $rencanaTanggal = $tMulai->isSameDay($tSelesai)
                        ? $tMulai->format('d M Y')
                        : $tMulai->format('d M Y') . ' - ' . $tSelesai->format('d M Y');
                } else {
                    $desain = $event->tanggalPelaksanaanKegiatanDesain;
                    $pMulai = $desain?->tanggal_mulai_kegiatan ?? $event->tanggal_mulai_kegiatan;
                    $pSelesai = $desain?->tanggal_selesai_kegiatan ?? $event->tanggal_selesai_kegiatan;
                    $rencanaTanggal = ($pMulai && $pSelesai)
                        ? (Carbon::parse($pMulai)->isSameDay(Carbon::parse($pSelesai))
                            ? Carbon::parse($pMulai)->format('d M Y')
                            : Carbon::parse($pMulai)->format('d M Y') . ' - ' . Carbon::parse($pSelesai)->format('d M Y'))
                        : '-';
                }

                // 2. Aktual Tanggal (prioritize actual dates from rundown if available)
                $rundownAktualDates = $freq->rundownEventPersiapan
                    ? $freq->rundownEventPersiapan->pluck('aktual_tanggal')->filter()->sort()->values()
                    : collect();

                if ($rundownAktualDates->isNotEmpty()) {
                    $minAkt = Carbon::parse($rundownAktualDates->first());
                    $maxAkt = Carbon::parse($rundownAktualDates->last());
                    $aktualTanggal = $minAkt->isSameDay($maxAkt)
                        ? $minAkt->format('d M Y')
                        : $minAkt->format('d M Y') . ' - ' . $maxAkt->format('d M Y');
                } else {
                    $rundownPlanDates = $freq->rundownPersiapan
                        ? $freq->rundownPersiapan->pluck('tanggal')->filter()->sort()->values()
                        : collect();
                    if ($rundownPlanDates->isNotEmpty()) {
                        $minRund = Carbon::parse($rundownPlanDates->first());
                        $maxRund = Carbon::parse($rundownPlanDates->last());
                        $aktualTanggal = $minRund->isSameDay($maxRund)
                            ? $minRund->format('d M Y')
                            : $minRund->format('d M Y') . ' - ' . $maxRund->format('d M Y');
                    } else {
                        $aktualTanggal = DisplayJadwalPelaksanaan::getDetailState($freq);
                    }
                }

                // 3. Budget Frekuensi
                $aktualBudgetFrekuensi = (int) ($freq->realisasiAnggaran?->sum('total') ?? 0);

                // 4. Ketercapaian Output
                $outputDetails = [];
                foreach ($freq->outputKunciFrekuensiKegiatan ?? [] as $item) {
                    $isNew = true;
                    foreach ($event->kegiatanOutputKunci ?? [] as $target) {
                        if (OutputKunciHelper::isMatch($item, $target)) {
                            $isNew = false;
                            break;
                        }
                    }
                    $outputDetails[] = trim(($item->aktual ?? '-') . ' ' . ($item->output_kunci ?? '')) . ($isNew ? ' (Baru)' : '');
                }
                $ketercapaianOutputStr = !empty($outputDetails) ? implode('; ', $outputDetails) : '-';

                // 5. Peserta
                $targetPesertaCount = $freq->rincianPeserta ? $freq->rincianPeserta->count() : 0;
                if ($targetPesertaCount === 0 && $freq->sasaranPeserta) {
                    $targetPesertaCount = (int) $freq->sasaranPeserta->sum('jumlah_peserta');
                }
                if ($targetPesertaCount === 0) {
                    $targetPesertaCount = $sasaranPesertaCount;
                }

                $hadirPesertaCount = $freq->rincianPeserta ? $freq->rincianPeserta->where('kehadiran', 1)->count() : 0;
                if ($hadirPesertaCount === 0 && (!$freq->rincianPeserta || $freq->rincianPeserta->isEmpty()) && $freq->sasaranPeserta) {
                    $hadirPesertaCount = (int) $freq->sasaranPeserta->sum(fn($s) => $s->realisasi_peserta ?? 0);
                }
                $persenPeserta = $targetPesertaCount > 0 ? round(($hadirPesertaCount / $targetPesertaCount) * 100) : 0;
                $rencanaPesertaStr = $targetPesertaCount > 0 ? "{$targetPesertaCount} Peserta" : '-';
                $kehadiranPesertaStr = $targetPesertaCount > 0
                    ? "{$hadirPesertaCount} Peserta ({$persenPeserta}%)"
                    : ($hadirPesertaCount > 0 ? "{$hadirPesertaCount} Peserta" : '-');

                // 6. Panitia
                $totalPanitia = $freq->aktorPanitia ? $freq->aktorPanitia->count() : 0;
                $hadirPanitia = $freq->aktorPanitia ? $freq->aktorPanitia->where('kehadiran', 1)->count() : 0;
                $persenPanitia = $totalPanitia > 0 ? round(($hadirPanitia / $totalPanitia) * 100) : 0;
                $panitiaStr = $totalPanitia > 0 ? "{$hadirPanitia}/{$totalPanitia} Panitia ({$persenPanitia}%)" : '-';

                // 7. Kesesuaian Rundown
                $totalRundown = $freq->rundownEventPersiapan ? $freq->rundownEventPersiapan->count() : 0;
                $terlaksanaRundown = 0;
                if ($totalRundown > 0) {
                    foreach ($freq->rundownEventPersiapan as $item) {
                        if ($item->aktual_mulai && $item->aktual_selesai) {
                            $terlaksanaRundown++;
                        }
                    }
                    $persenRundown = round(($terlaksanaRundown / $totalRundown) * 100);
                    $rundownStr = "{$terlaksanaRundown}/{$totalRundown} Agenda ({$persenRundown}%)";
                } else {
                    $rundownStr = '-';
                }

                // 8. Penyampaian Materi
                $materiTersampaikan = $freq->rundownEventPersiapan
                    ? $freq->rundownEventPersiapan->filter(fn($item) => (bool) $item->materi_tersampaikan)->count()
                    : 0;
                $totalMateri = $freq->daftarMateriPersiapan ? $freq->daftarMateriPersiapan->count() : 0;
                if ($totalMateri === 0 && $freq->rundownEventPersiapan) {
                    $totalMateri = $freq->rundownEventPersiapan->whereNotNull('id_daftar_materi_persiapan')->count();
                }
                if ($totalMateri === 0) {
                    $totalMateri = $materiTersampaikan;
                } else {
                    $totalMateri = max($totalMateri, $materiTersampaikan);
                }
                $persenMateri = $totalMateri > 0 ? min(100, round(($materiTersampaikan / $totalMateri) * 100)) : 0;
                $materiStr = $totalMateri > 0 ? "{$materiTersampaikan}/{$totalMateri} Materi ({$persenMateri}%)" : '-';

                // 9. Ketepatan Waktu Linimasa
                $linimasas = $freq->linimasaProgramKerja ?? collect();
                $totalL = $linimasas->count();
                $onTime = 0;
                foreach ($linimasas as $task) {
                    if ($task->status == 1 && $task->aktual_selesai && $task->rencana_selesai) {
                        if (Carbon::parse($task->aktual_selesai)->startOfDay()->lte(Carbon::parse($task->rencana_selesai)->startOfDay())) {
                            $onTime++;
                        }
                    }
                }
                $percentL = $totalL > 0 ? round(($onTime / $totalL) * 100) : 0;
                $linimasaStr = $totalL > 0 ? "{$onTime}/{$totalL} Tugas ({$percentL}%)" : '-';

                // 10. Ketercapaian Tujuan Event
                $tujuanDetails = [];
                foreach ($freq->tujuanEventFrekuensi ?? [] as $item) {
                    $isNew = true;
                    foreach ($targetTujuan as $target) {
                        if ($target->target === $item->target && $target->tujuan_event === $item->tujuan_event) {
                            $isNew = false;
                            break;
                        }
                    }
                    $tujuanDetails[] = trim(($item->aktual ?? '-') . ' ' . ($item->tujuan_event ?? '')) . ($isNew ? ' (Baru)' : '');
                }
                $tujuanStr = !empty($tujuanDetails) ? implode('; ', $tujuanDetails) : '-';

                // 11. Status LPJ Event
                $statusLpj = $freq->approvalLpj?->status_approved?->getLabel() ?? 'Belum Ada LPJ';

                // Emit CSV row
                fputcsv($stream, [
                    $rowNumber++,
                    $namaProject,
                    $unit,
                    $tahun,
                    $pic,
                    $statusReport,
                    $outcomeStr,
                    $indikatorStr,
                    $aktualOutcomeStr,
                    $namaEvent,
                    $frekuensiEvent,
                    $subKegiatan,
                    $rencanaTanggal,
                    $aktualTanggal,
                    $rencanaBudgetEvent,
                    $aktualBudgetFrekuensi,
                    $totalRealisasiEvent,
                    $surplusDefisitEvent,
                    $serapanPersen,
                    $targetOutputStr,
                    $ketercapaianOutputStr,
                    $rencanaPesertaStr,
                    $kehadiranPesertaStr,
                    $panitiaStr,
                    $rundownStr,
                    $materiStr,
                    $linimasaStr,
                    $tujuanStr,
                    $statusLpj,
                    $feedbackStr,
                    $catatanPenolakan,
                ], ';');
            }
        }
    }
}
