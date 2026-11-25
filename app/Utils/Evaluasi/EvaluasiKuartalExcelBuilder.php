<?php

namespace App\Utils\Evaluasi;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EvaluasiKuartalExcelBuilder
{
    private const HEADER_STYLE = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
    ];

    private const SUBHEADER_STYLE = [
        'font' => ['bold' => true, 'color' => ['rgb' => '1E293B'], 'size' => 10],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
    ];

    private const TITLE_STYLE = [
        'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0F172A']],
    ];

    private const SUBTITLE_STYLE = [
        'font' => ['italic' => true, 'size' => 9.5, 'color' => ['rgb' => '475569']],
    ];

    private const BORDER_ALL = [
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
    ];

    private const TOTAL_ROW_STYLE = [
        'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
    ];

    private const ZEBRA_FILL = [
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
    ];

    /**
     * Membangun workbook Excel multi-sheet Evaluasi Kuartal dan mengembalikan path file tersimpan.
     *
     * @param  array{
     *     quartal: string,
     *     tpName: string,
     *     period: array{start: string, end: string, label: string, name: string},
     *     unitScopeLabel: string,
     *     budgetedOnly: bool,
     *     now: Carbon,
     *     summary: array,
     *     rekap: array,
     *     eventDetails: array,
     *     drilldowns: array<string, array>
     * }  $payload
     */
    public static function build(array $payload): string
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $metaLine = self::formatMetaLine($payload);

        self::buildRekapPerUnitSheet($spreadsheet, $payload, $metaLine);
        self::buildRingkasanKpiSheet($spreadsheet, $payload, $metaLine);
        self::buildDetailPerEventSheet($spreadsheet, $payload['eventDetails'], $payload['period'], $metaLine);
        self::buildDetailProposalSheet($spreadsheet, $payload['drilldowns']['proposal'] ?? [], $payload['period'], $metaLine);
        self::buildDetailBudgetSheet($spreadsheet, $payload['drilldowns']['budget'] ?? [], $payload['period'], $metaLine);
        self::buildDetailOutputSheet($spreadsheet, $payload['drilldowns']['output'] ?? [], $payload['period'], $metaLine);
        self::buildDetailLinimasaSheet($spreadsheet, $payload['drilldowns']['linimasa'] ?? [], $payload['period'], $metaLine);
        self::buildDetailLpjSheet($spreadsheet, $payload['drilldowns']['lpj'] ?? [], $payload['period'], $metaLine);

        $spreadsheet->setActiveSheetIndex(0);

        $exportDir = storage_path('app/exports');
        if (! file_exists($exportDir)) {
            File::ensureDirectoryExists($exportDir);
        }

        $fileName = 'Laporan_Evaluasi_Kinerja_' . strtoupper($payload['quartal']) . '_' . date('Ymd_His') . '.xlsx';
        $fullPath = $exportDir . DIRECTORY_SEPARATOR . $fileName;

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);
        $writer->save($fullPath);

        return $fullPath;
    }

    private static function formatMetaLine(array $payload): string
    {
        $cakupan = $payload['budgetedOnly']
            ? 'Hanya Event Beranggaran'
            : 'Semua Event (Termasuk Non-Biaya)';

        return sprintf(
            'Tahun Pelajaran: %s | Rentang: %s s/d %s | Unit: %s | Cakupan: %s | Dibuat: %s',
            $payload['tpName'],
            $payload['period']['start'],
            $payload['period']['end'],
            $payload['unitScopeLabel'],
            $cakupan,
            $payload['now']->translatedFormat('d F Y H:i')
        );
    }

    /**
     * Sheet 1: Rekapitulasi Per Unit (mempertahankan posisi kolom A..V dan baris 6+ untuk kompatibilitas).
     */
    private static function buildRekapPerUnitSheet(Spreadsheet $spreadsheet, array $payload, string $metaLine): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Rekapitulasi Per Unit');

        self::writeSheetHeader($sheet, "MATRIKS EVALUASI & KINERJA OPERASIONAL PER UNIT — {$payload['period']['label']}", $metaLine, 22);

        $sheet->mergeCells('A4:A5');
        self::setText($sheet, 'A4', 'No');
        $sheet->mergeCells('B4:B5');
        self::setText($sheet, 'B4', 'Unit / Divisi');
        $sheet->mergeCells('C4:C5');
        self::setText($sheet, 'C4', 'Total Event');

        $sheet->mergeCells('D4:G4');
        self::setText($sheet, 'D4', '1. Waktu Pengajuan Proposal');
        self::setText($sheet, 'D5', 'Total Prop');
        self::setText($sheet, 'E5', '> 2 Minggu');
        self::setText($sheet, 'F5', '≤ 2 Minggu');
        self::setText($sheet, 'G5', 'Setelah Event');

        $sheet->mergeCells('H4:K4');
        self::setText($sheet, 'H4', '2. Perubahan Anggaran (Plan vs Desain)');
        self::setText($sheet, 'H5', 'Beranggaran');
        self::setText($sheet, 'I5', 'Tetap');
        self::setText($sheet, 'J5', 'Menambah');
        self::setText($sheet, 'K5', 'Mengurangi');

        $sheet->mergeCells('L4:N4');
        self::setText($sheet, 'L4', '3. Capaian Berbasis Output (Submit Pelaksanaan)');
        self::setText($sheet, 'L5', '% Kehadiran');
        self::setText($sheet, 'M5', 'Tanpa Dokumen Luaran');
        self::setText($sheet, 'N5', 'Output Dihapus');

        $sheet->mergeCells('O4:R4');
        self::setText($sheet, 'O4', '4. Disiplin Linimasa Task');
        self::setText($sheet, 'O5', 'Total Task');
        self::setText($sheet, 'P5', 'Selesai On-Time');
        self::setText($sheet, 'Q5', 'Selesai Telat');
        self::setText($sheet, 'R5', 'Overdue');

        $sheet->mergeCells('S4:V4');
        self::setText($sheet, 'S4', '5. Kepatuhan LPJ (H+30 Pencairan)');
        self::setText($sheet, 'S5', 'Event Wajib');
        self::setText($sheet, 'T5', 'LPJ On-Time');
        self::setText($sheet, 'U5', 'LPJ Telat');
        self::setText($sheet, 'V5', 'Belum Setor (Overdue)');

        $sheet->getStyle('A4:V4')->applyFromArray(self::HEADER_STYLE);
        $sheet->getStyle('A5:V5')->applyFromArray(self::SUBHEADER_STYLE);
        $sheet->getRowDimension(4)->setRowHeight(24);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $rekap = $payload['rekap'];
        $row = 6;
        $no = 1;
        $widths = [1 => 6, 2 => 26];
        for ($i = 3; $i <= 22; $i++) {
            $widths[$i] = 13;
        }
        $widths[13] = 20;
        $widths[14] = 15;
        $widths[22] = 20;

        $totals = [
            'total_event' => 0,
            'prop_total' => 0,
            'prop_more_2w' => 0,
            'prop_less_2w' => 0,
            'prop_after' => 0,
            'budget_events' => 0,
            'budget_tetap' => 0,
            'budget_tambah' => 0,
            'budget_kurang' => 0,
            'output_target_peserta' => 0,
            'output_hadir_peserta' => 0,
            'output_unattached' => 0,
            'output_deleted' => 0,
            'tasks_total' => 0,
            'tasks_done' => 0,
            'tasks_on_time' => 0,
            'tasks_late' => 0,
            'tasks_overdue' => 0,
            'lpj_total' => 0,
            'lpj_on_time' => 0,
            'lpj_late_submitted' => 0,
            'lpj_overdue' => 0,
        ];

        foreach ($rekap as $u) {
            $values = [
                $no++,
                $u['nama'],
                (int) $u['total_event'],
                (int) $u['prop_total'],
                $u['prop_more_2w'] . ' (' . round(($u['prop_more_2w'] / max(1, $u['prop_total'])) * 100) . '%)',
                $u['prop_less_2w'] . ' (' . round(($u['prop_less_2w'] / max(1, $u['prop_total'])) * 100) . '%)',
                $u['prop_after'] . ' (' . round(($u['prop_after'] / max(1, $u['prop_total'])) * 100) . '%)',
                (int) $u['budget_events'],
                (int) $u['budget_tetap'],
                (int) $u['budget_tambah'],
                (int) $u['budget_kurang'],
                $u['output_kehadiran_pct'] . '%',
                (int) $u['output_unattached'],
                (int) $u['output_deleted'],
                (int) $u['tasks_total'],
                $u['tasks_on_time'] . ' (' . round(($u['tasks_on_time'] / max(1, $u['tasks_done'])) * 100) . '%)',
                $u['tasks_late'] . ' (' . round(($u['tasks_late'] / max(1, $u['tasks_done'])) * 100) . '%)',
                (int) $u['tasks_overdue'],
                (int) $u['lpj_total'],
                (int) $u['lpj_on_time'],
                (int) $u['lpj_late_submitted'],
                (int) $u['lpj_overdue'],
            ];

            self::writeRow($sheet, $row, $values, $widths);

            if ($row % 2 === 1) {
                $sheet->getStyle("A{$row}:V{$row}")->applyFromArray(self::ZEBRA_FILL);
            }

            foreach ($totals as $k => $v) {
                $totals[$k] += (int) ($u[$k] ?? 0);
            }

            $row++;
        }

        if ($row > 6) {
            $dataLastRow = $row - 1;
            $sheet->getStyle("A6:A{$dataLastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B6:B{$dataLastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("C6:V{$dataLastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $aggKehadiran = $totals['output_target_peserta'] > 0
                ? round(($totals['output_hadir_peserta'] / $totals['output_target_peserta']) * 100, 1) . '%'
                : '0%';

            $totalValues = [
                '',
                'TOTAL / AGREGAT KESELURUHAN',
                $totals['total_event'],
                $totals['prop_total'],
                $totals['prop_more_2w'] . ' (' . round(($totals['prop_more_2w'] / max(1, $totals['prop_total'])) * 100) . '%)',
                $totals['prop_less_2w'] . ' (' . round(($totals['prop_less_2w'] / max(1, $totals['prop_total'])) * 100) . '%)',
                $totals['prop_after'] . ' (' . round(($totals['prop_after'] / max(1, $totals['prop_total'])) * 100) . '%)',
                $totals['budget_events'],
                $totals['budget_tetap'],
                $totals['budget_tambah'],
                $totals['budget_kurang'],
                $aggKehadiran,
                $totals['output_unattached'],
                $totals['output_deleted'],
                $totals['tasks_total'],
                $totals['tasks_on_time'] . ' (' . round(($totals['tasks_on_time'] / max(1, $totals['tasks_done'])) * 100) . '%)',
                $totals['tasks_late'] . ' (' . round(($totals['tasks_late'] / max(1, $totals['tasks_done'])) * 100) . '%)',
                $totals['tasks_overdue'],
                $totals['lpj_total'],
                $totals['lpj_on_time'],
                $totals['lpj_late_submitted'],
                $totals['lpj_overdue'],
            ];

            self::writeRow($sheet, $row, $totalValues, $widths);
            $sheet->getStyle("A{$row}:V{$row}")->applyFromArray(self::TOTAL_ROW_STYLE);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("C{$row}:V{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lastRow = $row;
        } else {
            $sheet->mergeCells('A6:V6');
            self::setText($sheet, 'A6', 'Tidak ada data unit organisasi pada periode dan filter ini.');
            $sheet->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lastRow = 6;
        }

        $sheet->getStyle("A4:V{$lastRow}")->applyFromArray(self::BORDER_ALL);
        self::applyWidths($sheet, 22, $widths, [1 => 6, 2 => 28]);
    }

    /**
     * Sheet 2: Ringkasan KPI 5 Pilar (menggambarkan 5 kartu KPI pada dashboard).
     */
    private static function buildRingkasanKpiSheet(Spreadsheet $spreadsheet, array $payload, string $metaLine): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Ringkasan KPI 5 Pilar');

        self::writeSheetHeader($sheet, "RINGKASAN EKSEKUTIF KPI 5 PILAR — {$payload['period']['label']}", $metaLine, 5);

        $headers = ['Pilar Evaluasi', 'Indikator / Metrik', 'Nilai / Jumlah', 'Persentase / Rasio', 'Keterangan & Formula Audit'];
        self::writeTableHeaderRow($sheet, 4, $headers);

        $s = $payload['summary'];
        $p = $s['proposals'];
        $b = $s['budgets'];
        $o = $s['outputs'];
        $l = $s['linimasa'];
        $lpj = $s['lpj'];

        $rows = [
            ['Umum', 'Total Event Terdaftar', (int) $s['total_events'], '100%', 'Jumlah event yang masuk dalam rentang tanggal kuartal dan filter unit/cakupan aktif.'],

            ['1. Pengajuan Proposal', 'Proposal Diajukan', (int) $p['total'], self::pctString($p['total'], $s['total_events']), 'Event yang sudah memiliki record pengajuan proposal.'],
            ['1. Pengajuan Proposal', '> 2 Minggu Sebelum Event (Tepat Waktu)', (int) $p['more_than_2_weeks'], $p['pct_more_than_2_weeks'] . '%', 'Diajukan > 14 hari sebelum tanggal mulai event (dari total proposal diajukan).'],
            ['1. Pengajuan Proposal', '≤ 2 Minggu Sebelum Event (Mepet)', (int) $p['less_than_2_weeks'], $p['pct_less_than_2_weeks'] . '%', 'Diajukan 0 s/d 14 hari sebelum tanggal mulai event.'],
            ['1. Pengajuan Proposal', 'Pasca-Event Dimulai (Terlambat)', (int) $p['after_event'], $p['pct_after_event'] . '%', 'Proposal baru diajukan setelah tanggal mulai event berjalan.'],
            ['1. Pengajuan Proposal', 'Belum Berproposal (Wajib Dana)', (int) $p['unsubmitted_budget'], self::pctString($p['unsubmitted_budget'], $s['total_events']), 'Event beranggaran yang belum mengajukan proposal sama sekali.'],
            ['1. Pengajuan Proposal', 'Kegiatan Non-Biaya Tanpa Proposal', (int) $p['no_proposal_free'], self::pctString($p['no_proposal_free'], $s['total_events']), 'Kegiatan Rp 0 yang tidak memerlukan pencairan dana.'],

            ['2. Stabilitas Anggaran', 'Event Beranggaran (Desain/Planning > 0)', (int) $b['total_events'], self::pctString($b['total_events'], $s['total_events']), 'Denominator perbandingan stabilitas anggaran fase Desain vs Perencanaan.'],
            ['2. Stabilitas Anggaran', 'Sesuai Pagu Desain (Tetap)', (int) $b['unchanged'], $b['pct_unchanged'] . '%', 'Selisih pagu Perencanaan - Desain = Rp 0.'],
            ['2. Stabilitas Anggaran', 'Menambah Anggaran (Planning > Desain)', (int) $b['increased'], $b['pct_increased'] . '%', 'Pagu Perencanaan melebihi pagu Desain awal yayasan.'],
            ['2. Stabilitas Anggaran', 'Memangkas Anggaran (Planning < Desain)', (int) $b['decreased'], $b['pct_decreased'] . '%', 'Pagu Perencanaan lebih rendah dibanding pagu Desain awal.'],
            ['2. Stabilitas Anggaran', 'Kegiatan Non-Anggaran (Rp 0)', (int) $b['zero_budget'], self::pctString($b['zero_budget'], $s['total_events']), 'Event tanpa alokasi anggaran di fase Desain maupun Perencanaan.'],

            ['3. Capaian Berbasis Output', 'Event Submit Pelaksanaan', (int) $o['submitted_events_count'], self::pctString($o['submitted_events_count'], $s['total_events']), 'Sumber perhitungan pilar output hanya dari frekuensi/event yang sudah submit pelaksanaan.'],
            ['3. Capaian Berbasis Output', 'Frekuensi Submit Pelaksanaan', (int) $o['submitted_freqs_count'], '-', 'Jumlah sesi/frekuensi kegiatan yang sudah submit pelaksanaan atau LPJ.'],
            ['3. Capaian Berbasis Output', 'Target Peserta (Event Submit Pelaksanaan)', (int) $o['total_target_peserta'], '-', 'Akumulasi target peserta (Rincian Peserta atau fallback Sasaran Peserta).'],
            ['3. Capaian Berbasis Output', 'Peserta Hadir (Event Submit Pelaksanaan)', (int) $o['total_hadir_peserta'], $o['pct_kehadiran'] . '%', 'Rasio kehadiran peserta terhadap target peserta.'],
            ['3. Capaian Berbasis Output', 'Total Output Pelaksanaan', (int) $o['total_lpj_outputs'], '100%', 'Total baris output kunci pada frekuensi yang sudah submit pelaksanaan.'],
            ['3. Capaian Berbasis Output', 'Output Berdokumen Luaran', (int) $o['attached_outputs'], self::pctString($o['attached_outputs'], $o['total_lpj_outputs']), 'Output pelaksanaan yang sudah melampirkan berkas luaran.'],
            ['3. Capaian Berbasis Output', 'Output Tanpa Dokumen Luaran', (int) $o['unattached_outputs'], $o['pct_unattached'] . '%', 'Output pelaksanaan yang belum mengunggah berkas attachment luaran.'],
            ['3. Capaian Berbasis Output', 'Output Kunci Terdaftar (Aktif + Dihapus)', (int) $o['total_registered_outputs'], '100%', 'Total output kunci perencanaan aktif ditambah output yang tercatat dihapus di audit log.'],
            ['3. Capaian Berbasis Output', 'Output Kunci Dihapus Pasca-Desain (Log)', (int) $o['deleted_count'], $o['pct_deleted'] . '%', 'Output kunci yang dihapus dari event yang telah submit pelaksanaan.'],

            ['4. Kedisiplinan Linimasa', 'Total Task Checklist Linimasa', (int) $l['total_tasks'], '100%', 'Seluruh task linimasa pada event dalam cakupan filter.'],
            ['4. Kedisiplinan Linimasa', 'Task Selesai', (int) $l['completed_tasks'], self::pctString($l['completed_tasks'], $l['total_tasks']), 'Task dengan status selesai (status = 1).'],
            ['4. Kedisiplinan Linimasa', 'Selesai Tepat Waktu (On-Time)', (int) $l['completed_on_time'], $l['pct_on_time'] . '%', 'Task selesai dengan aktual_selesai <= rencana_selesai (dari task selesai).'],
            ['4. Kedisiplinan Linimasa', 'Selesai Terlambat', (int) $l['completed_late'], self::pctString($l['completed_late'], $l['completed_tasks']), 'Task selesai melewati tanggal target rencana_selesai.'],
            ['4. Kedisiplinan Linimasa', 'Belum Selesai & Overdue', (int) $l['overdue_tasks'], self::pctString($l['overdue_tasks'], $l['total_tasks']), 'Task belum selesai yang sudah melewati tanggal rencana_selesai.'],
            ['4. Kedisiplinan Linimasa', 'Sedang Berjalan (Dalam Tenggat)', (int) $l['ongoing_tasks'], self::pctString($l['ongoing_tasks'], $l['total_tasks']), 'Task belum selesai yang masih berada dalam masa tenggat.'],

            ['5. Kepatuhan LPJ (H+30)', 'Total Event Wajib LPJ (Selesai)', (int) $lpj['total_ended'], '100%', 'Event selesai yang mengajukan pencairan dana (Diajukan/Disetujui Keuangan) atau telah submit LPJ.'],
            ['5. Kepatuhan LPJ (H+30)', 'Total LPJ Masuk', (int) $lpj['submitted_total'], self::pctString($lpj['submitted_total'], $lpj['total_ended']), 'Event wajib LPJ yang sudah menyerahkan LPJ.'],
            ['5. Kepatuhan LPJ (H+30)', 'Submit Tepat Waktu (<= 30 Hari)', (int) $lpj['submitted_on_time'], $lpj['pct_on_time_submitted'] . '%', 'LPJ diserahkan <= 30 hari kalender setelah tanggal selesai event (dari LPJ masuk).'],
            ['5. Kepatuhan LPJ (H+30)', 'Submit Terlambat (> 30 Hari)', (int) $lpj['submitted_late'], self::pctString($lpj['submitted_late'], $lpj['submitted_total']), 'LPJ diserahkan melewati batas toleransi 30 hari kalender.'],
            ['5. Kepatuhan LPJ (H+30)', 'Belum Setor & Overdue (> 30 Hari)', (int) $lpj['overdue_unsubmitted'], self::pctString($lpj['overdue_unsubmitted'], $lpj['total_ended']), 'Event selesai berpencairan yang belum setor LPJ dan sudah lewat H+30.'],
            ['5. Kepatuhan LPJ (H+30)', 'Masa Toleransi (<= 30 Hari)', (int) $lpj['ongoing_within_30'], self::pctString($lpj['ongoing_within_30'], $lpj['total_ended']), 'Event baru selesai belum setor LPJ yang masih dalam masa toleransi 30 hari.'],
        ];

        $row = 5;
        $widths = [];
        foreach ($rows as $r) {
            self::writeRow($sheet, $row, $r, $widths);
            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray(self::ZEBRA_FILL);
            }
            $row++;
        }

        $lastRow = $row - 1;
        $sheet->getStyle("A5:A{$lastRow}")->getFont()->setBold(true);
        $sheet->getStyle("C5:D{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E5:E{$lastRow}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("A4:E{$lastRow}")->applyFromArray(self::BORDER_ALL);
        $sheet->setAutoFilter("A4:E{$lastRow}");
        self::applyWidths($sheet, 5, $widths, [1 => 28, 2 => 42, 3 => 16, 4 => 18, 5 => 64]);
    }

    /**
     * Sheet 3: Detail Per Event (ringkasan 360 derajat per kegiatan).
     */
    private static function buildDetailPerEventSheet(Spreadsheet $spreadsheet, array $eventDetails, array $period, string $metaLine): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Detail Per Event');

        self::writeSheetHeader($sheet, "RINCIAN EVALUASI LENGKAP PER EVENT — {$period['label']}", $metaLine, 28);

        $headers = [
            'No',
            'Unit / Divisi',
            'Program Kerja',
            'Nama Kegiatan / Event',
            'PIC Event',
            'Tgl Mulai Event',
            'Tgl Selesai Event',
            'Status Proposal',
            'Tgl Submit Proposal',
            'Selisih Proposal',
            'Pagu Desain (Rp)',
            'Pagu Perencanaan (Rp)',
            'Selisih Anggaran (Rp)',
            'Status Anggaran',
            'Submit Pelaksanaan',
            'Target Peserta',
            'Peserta Hadir',
            '% Kehadiran',
            'Output Tanpa Dokumen',
            'Output Dihapus (Log)',
            'Total Task Linimasa',
            'Task On-Time',
            'Task Telat',
            'Task Overdue',
            'Dana Dicairkan Sah (Rp)',
            'Status Kepatuhan LPJ',
            'Tenggat LPJ (H+30)',
            'Tgl Submit LPJ',
        ];
        $widths = self::writeTableHeaderRow($sheet, 4, $headers);

        $currencyCols = [11, 12, 13, 25];
        $row = 5;
        $no = 1;

        $totals = [
            'design' => 0.0,
            'plan' => 0.0,
            'diff' => 0.0,
            'target_peserta' => 0,
            'hadir_peserta' => 0,
            'unattached' => 0,
            'deleted' => 0,
            'tasks_total' => 0,
            'tasks_on_time' => 0,
            'tasks_late' => 0,
            'tasks_overdue' => 0,
            'pencairan' => 0.0,
        ];

        foreach ($eventDetails as $ev) {
            $values = [
                $no++,
                $ev['unit'],
                $ev['nama_proker'],
                $ev['nama_kegiatan'],
                $ev['pic_event'] ?? '-',
                $ev['tgl_mulai'],
                $ev['tgl_selesai'],
                $ev['proposal_status'],
                $ev['proposal_submitted_at'],
                $ev['proposal_diff'],
                (float) $ev['pagu_desain'],
                (float) $ev['pagu_perencanaan'],
                (float) $ev['selisih_anggaran'],
                $ev['budget_status'],
                $ev['pelaksanaan_status'],
                (int) $ev['target_peserta'],
                (int) $ev['hadir_peserta'],
                $ev['pct_kehadiran'],
                (int) $ev['output_unattached'],
                (int) $ev['output_deleted'],
                (int) $ev['tasks_total'],
                (int) $ev['tasks_on_time'],
                (int) $ev['tasks_late'],
                (int) $ev['tasks_overdue'],
                (float) $ev['pencairan_nominal'],
                $ev['lpj_status'],
                $ev['lpj_deadline'],
                $ev['lpj_submitted_at'],
            ];

            self::writeRow($sheet, $row, $values, $widths);
            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:AB{$row}")->applyFromArray(self::ZEBRA_FILL);
            }

            $totals['design'] += (float) $ev['pagu_desain'];
            $totals['plan'] += (float) $ev['pagu_perencanaan'];
            $totals['diff'] += (float) $ev['selisih_anggaran'];
            $totals['target_peserta'] += (int) $ev['target_peserta'];
            $totals['hadir_peserta'] += (int) $ev['hadir_peserta'];
            $totals['unattached'] += (int) $ev['output_unattached'];
            $totals['deleted'] += (int) $ev['output_deleted'];
            $totals['tasks_total'] += (int) $ev['tasks_total'];
            $totals['tasks_on_time'] += (int) $ev['tasks_on_time'];
            $totals['tasks_late'] += (int) $ev['tasks_late'];
            $totals['tasks_overdue'] += (int) $ev['tasks_overdue'];
            $totals['pencairan'] += (float) $ev['pencairan_nominal'];
            $row++;
        }

        if ($row > 5) {
            self::styleDetailRange(
                $sheet,
                5,
                $row - 1,
                28,
                [1, 6, 7, 9, 10, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 27, 28],
                $currencyCols,
                [],
                $currencyCols
            );

            $aggHadir = $totals['target_peserta'] > 0
                ? round(($totals['hadir_peserta'] / $totals['target_peserta']) * 100, 1) . '%'
                : '-';

            $totalRow = [
                '',
                'TOTAL KESELURUHAN',
                '',
                ($no - 1) . ' Event',
                '',
                '',
                '',
                '',
                '',
                '',
                $totals['design'],
                $totals['plan'],
                $totals['diff'],
                '',
                '',
                $totals['target_peserta'],
                $totals['hadir_peserta'],
                $aggHadir,
                $totals['unattached'],
                $totals['deleted'],
                $totals['tasks_total'],
                $totals['tasks_on_time'],
                $totals['tasks_late'],
                $totals['tasks_overdue'],
                $totals['pencairan'],
                '',
                '',
                '',
            ];
            self::writeRow($sheet, $row, $totalRow, $widths);
            self::styleTotalRow($sheet, $row, 28, [16, 17, 18, 19, 20, 21, 22, 23, 24], $currencyCols, $currencyCols);
            $lastRow = $row;
        } else {
            self::writeEmptyRow($sheet, 5, 28);
            $lastRow = 5;
        }

        $sheet->getStyle("A4:AB{$lastRow}")->applyFromArray(self::BORDER_ALL);
        $sheet->setAutoFilter("A4:AB{$lastRow}");
        self::applyWidths($sheet, 28, $widths, [1 => 6, 2 => 18, 3 => 28, 4 => 34, 5 => 24, 8 => 26, 14 => 22, 26 => 26]);
    }

    /**
     * Sheet 4: Detail Audit Proposal.
     */
    private static function buildDetailProposalSheet(Spreadsheet $spreadsheet, array $drilldown, array $period, string $metaLine): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Detail Proposal');

        self::writeSheetHeader($sheet, "DETAIL AUDIT PENGAJUAN PROPOSAL — {$period['label']}", $metaLine, 13);

        $headers = [
            'No',
            'Unit / Divisi',
            'Program Kerja',
            'Nama Kegiatan',
            'PIC Event',
            'Tgl Mulai Event',
            'Tgl Selesai Event',
            'Pagu Anggaran (Rp)',
            'Tgl Submit Proposal',
            'Selisih Pengajuan',
            'Status Kepatuhan',
            'Status LPJ',
            'Alasan Audit / Keterangan',
        ];
        $widths = self::writeTableHeaderRow($sheet, 4, $headers);

        $items = $drilldown['items'] ?? [];
        $currencyCols = [8];
        $row = 5;
        $no = 1;
        $totalPagu = 0.0;

        foreach ($items as $item) {
            $pagu = (float) ($item['pagu_raw'] ?? 0);
            $totalPagu += $pagu;

            self::writeRow($sheet, $row, [
                $no++,
                $item['unit'] ?? 'N/A',
                $item['nama_proker'] ?? '-',
                $item['nama_kegiatan'] ?? '-',
                $item['pic_event'] ?? '-',
                $item['tgl_event'] ?? '-',
                $item['tgl_selesai_event'] ?? '-',
                $pagu,
                $item['tgl_submit'] ?? '-',
                $item['diff_text'] ?? '-',
                $item['status_label'] ?? '-',
                ! empty($item['is_lpj_submitted']) ? 'Sudah Submit LPJ' : 'Belum Submit LPJ',
                $item['audit_reason'] ?? '-',
            ], $widths);

            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:M{$row}")->applyFromArray(self::ZEBRA_FILL);
            }
            $row++;
        }

        if ($row > 5) {
            self::styleDetailRange($sheet, 5, $row - 1, 13, [1, 6, 7, 9, 10, 12], $currencyCols, [13], $currencyCols);
            self::writeRow($sheet, $row, [
                '',
                'TOTAL KESELURUHAN',
                '',
                ($no - 1) . ' Event',
                '',
                '',
                '',
                $totalPagu,
                '',
                '',
                '',
                '',
                '',
            ], $widths);
            self::styleTotalRow($sheet, $row, 13, [], $currencyCols, $currencyCols);
            $lastRow = $row;
        } else {
            self::writeEmptyRow($sheet, 5, 13);
            $lastRow = 5;
        }

        $sheet->getStyle("A4:M{$lastRow}")->applyFromArray(self::BORDER_ALL);
        $sheet->setAutoFilter("A4:M{$lastRow}");
        self::applyWidths($sheet, 13, $widths, [1 => 6, 2 => 18, 3 => 28, 4 => 34, 5 => 24, 11 => 28, 12 => 20, 13 => 54]);
    }

    /**
     * Sheet 5: Detail Stabilitas Anggaran (Desain vs Perencanaan).
     */
    private static function buildDetailBudgetSheet(Spreadsheet $spreadsheet, array $drilldown, array $period, string $metaLine): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Detail Anggaran');

        self::writeSheetHeader($sheet, "DETAIL AUDIT STABILITAS ANGGARAN (DESAIN VS PERENCANAAN) — {$period['label']}", $metaLine, 14);

        $headers = [
            'No',
            'Unit / Divisi',
            'Program Kerja',
            'Nama Kegiatan',
            'PIC Event',
            'Tgl Mulai Event',
            'Pagu Desain (Rp)',
            'Pagu Perencanaan (Rp)',
            'Selisih Nominal (Rp)',
            'Selisih (%)',
            'Status Perubahan',
            'Status Proposal',
            'Status LPJ',
            'Alasan Audit / Keterangan',
        ];
        $widths = self::writeTableHeaderRow($sheet, 4, $headers);

        $items = $drilldown['items'] ?? [];
        $currencyCols = [7, 8, 9];
        $row = 5;
        $no = 1;
        $sumDesign = 0.0;
        $sumPlan = 0.0;
        $sumDiff = 0.0;

        foreach ($items as $item) {
            $design = (float) ($item['anggaran_desain_raw'] ?? 0);
            $plan = (float) ($item['anggaran_perencanaan_raw'] ?? 0);
            $diff = (float) ($item['selisih_raw'] ?? 0);

            $sumDesign += $design;
            $sumPlan += $plan;
            $sumDiff += $diff;

            self::writeRow($sheet, $row, [
                $no++,
                $item['unit'] ?? 'N/A',
                $item['nama_proker'] ?? '-',
                $item['nama_kegiatan'] ?? '-',
                $item['pic_event'] ?? '-',
                $item['tgl_event'] ?? '-',
                $design,
                $plan,
                $diff,
                $item['selisih_pct'] ?? '0%',
                $item['status_label'] ?? '-',
                ! empty($item['has_proposal']) ? 'Sudah Ada Proposal' : 'Belum Ada Proposal',
                ! empty($item['is_lpj_submitted']) ? 'Sudah Submit LPJ' : 'Belum Submit LPJ',
                $item['audit_reason'] ?? '-',
            ], $widths);

            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:N{$row}")->applyFromArray(self::ZEBRA_FILL);
            }
            $row++;
        }

        if ($row > 5) {
            self::styleDetailRange($sheet, 5, $row - 1, 14, [1, 6, 10, 12, 13], $currencyCols, [14], $currencyCols);
            $totalPct = $sumDesign > 0 ? round(($sumDiff / $sumDesign) * 100, 1) . '%' : '0%';
            self::writeRow($sheet, $row, [
                '',
                'TOTAL KESELURUHAN',
                '',
                ($no - 1) . ' Event',
                '',
                '',
                $sumDesign,
                $sumPlan,
                $sumDiff,
                $totalPct,
                '',
                '',
                '',
                '',
            ], $widths);
            self::styleTotalRow($sheet, $row, 14, [10], $currencyCols, $currencyCols);
            $lastRow = $row;
        } else {
            self::writeEmptyRow($sheet, 5, 14);
            $lastRow = 5;
        }

        $sheet->getStyle("A4:N{$lastRow}")->applyFromArray(self::BORDER_ALL);
        $sheet->setAutoFilter("A4:N{$lastRow}");
        self::applyWidths($sheet, 14, $widths, [1 => 6, 2 => 18, 3 => 28, 4 => 34, 5 => 24, 11 => 24, 12 => 20, 13 => 20, 14 => 54]);
    }

    /**
     * Sheet 6: Detail Output & Partisipasi (event yang sudah submit pelaksanaan).
     */
    private static function buildDetailOutputSheet(Spreadsheet $spreadsheet, array $drilldown, array $period, string $metaLine): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Detail Output & Partisipasi');

        self::writeSheetHeader($sheet, "DETAIL CAPAIAN OUTPUT & PARTISIPASI PESERTA — {$period['label']}", $metaLine, 13);

        $headers = [
            'No',
            'Unit / Divisi',
            'Program Kerja',
            'Nama Kegiatan',
            'PIC Event',
            'Tgl Pelaksanaan / Log',
            'Kategori Audit',
            'Indikator / Output / Item',
            'Target',
            'Realisasi / Status Dokumen',
            'Status Kepatuhan',
            'Status LPJ',
            'Alasan Audit / Keterangan',
        ];
        $widths = self::writeTableHeaderRow($sheet, 4, $headers);

        $items = $drilldown['items'] ?? [];
        $row = 5;
        $no = 1;

        foreach ($items as $item) {
            $lpjText = ($item['type'] ?? '') === 'dihapus'
                ? 'Output Dihapus dari Perencanaan'
                : (! empty($item['is_lpj_submitted']) ? 'Sudah Submit LPJ' : 'Belum Submit LPJ');

            self::writeRow($sheet, $row, [
                $no++,
                $item['unit'] ?? 'N/A',
                $item['nama_proker'] ?? '-',
                $item['nama_kegiatan'] ?? '-',
                $item['pic_event'] ?? '-',
                $item['tgl_pelaksanaan'] ?? '-',
                $item['kategori_audit'] ?? '-',
                $item['nama_item'] ?? '-',
                $item['target_info'] ?? '-',
                $item['realisasi_info'] ?? '-',
                $item['status_label'] ?? '-',
                $lpjText,
                $item['audit_reason'] ?? '-',
            ], $widths);

            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:M{$row}")->applyFromArray(self::ZEBRA_FILL);
            }
            $row++;
        }

        if ($row === 5) {
            self::writeEmptyRow($sheet, 5, 13);
            $lastRow = 5;
        } else {
            $lastRow = $row - 1;
            self::styleDetailRange($sheet, 5, $lastRow, 13, [1, 6, 12], [], [8, 13]);
        }

        $sheet->getStyle("A4:M{$lastRow}")->applyFromArray(self::BORDER_ALL);
        $sheet->setAutoFilter("A4:M{$lastRow}");
        self::applyWidths($sheet, 13, $widths, [1 => 6, 2 => 18, 3 => 28, 4 => 32, 5 => 24, 7 => 22, 8 => 32, 10 => 26, 11 => 24, 12 => 22, 13 => 54]);
    }

    /**
     * Sheet 7: Detail Kedisiplinan Linimasa Task.
     */
    private static function buildDetailLinimasaSheet(Spreadsheet $spreadsheet, array $drilldown, array $period, string $metaLine): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Detail Linimasa');

        self::writeSheetHeader($sheet, "DETAIL AUDIT KEDISIPLINAN LINIMASA TASK — {$period['label']}", $metaLine, 12);

        $headers = [
            'No',
            'Unit / Divisi',
            'Program Kerja',
            'Nama Kegiatan',
            'PIC Event',
            'Task Checklist Linimasa',
            'Target Selesai',
            'Aktual Selesai',
            'Selisih / Keterangan Waktu',
            'Status Linimasa',
            'Status LPJ',
            'Alasan Audit / Keterangan',
        ];
        $widths = self::writeTableHeaderRow($sheet, 4, $headers);

        $items = $drilldown['items'] ?? [];
        $row = 5;
        $no = 1;

        foreach ($items as $item) {
            self::writeRow($sheet, $row, [
                $no++,
                $item['unit'] ?? 'N/A',
                $item['nama_proker'] ?? '-',
                $item['nama_kegiatan'] ?? '-',
                $item['pic_event'] ?? '-',
                $item['task_name'] ?? '-',
                $item['target_date'] ?? '-',
                $item['actual_date'] ?? '-',
                $item['days_variance'] ?? '-',
                $item['status_label'] ?? '-',
                ! empty($item['is_lpj_submitted']) ? 'Sudah Submit LPJ' : 'Belum Submit LPJ',
                $item['audit_reason'] ?? '-',
            ], $widths);

            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:L{$row}")->applyFromArray(self::ZEBRA_FILL);
            }
            $row++;
        }

        if ($row === 5) {
            self::writeEmptyRow($sheet, 5, 12);
            $lastRow = 5;
        } else {
            $lastRow = $row - 1;
            self::styleDetailRange($sheet, 5, $lastRow, 12, [1, 7, 8, 9, 11], [], [6, 12]);
        }

        $sheet->getStyle("A4:L{$lastRow}")->applyFromArray(self::BORDER_ALL);
        $sheet->setAutoFilter("A4:L{$lastRow}");
        self::applyWidths($sheet, 12, $widths, [1 => 6, 2 => 18, 3 => 28, 4 => 32, 5 => 24, 6 => 34, 10 => 24, 11 => 20, 12 => 54]);
    }

    /**
     * Sheet 8: Detail Kepatuhan LPJ (H+30).
     */
    private static function buildDetailLpjSheet(Spreadsheet $spreadsheet, array $drilldown, array $period, string $metaLine): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Detail LPJ (H+30)');

        self::writeSheetHeader($sheet, "DETAIL AUDIT KEPATUHAN PENYELESAIAN LPJ (TENGGAT H+30) — {$period['label']}", $metaLine, 14);

        $headers = [
            'No',
            'Unit / Divisi',
            'Program Kerja',
            'Nama Kegiatan',
            'PIC Event',
            'Tgl Mulai Event',
            'Event Selesai',
            'Dana Dicairkan (Rp)',
            'Status Pencairan',
            'Jml Pengajuan Pencairan',
            'Tenggat LPJ (H+30)',
            'Tgl Submit LPJ',
            'Status Kepatuhan LPJ',
            'Alasan Audit / Keterangan',
        ];
        $widths = self::writeTableHeaderRow($sheet, 4, $headers);

        $items = $drilldown['items'] ?? [];
        $currencyCols = [8];
        $row = 5;
        $no = 1;
        $totalPencairan = 0.0;
        $totalPengajuan = 0;

        foreach ($items as $item) {
            $pencairan = (float) ($item['pencairan_raw'] ?? 0);
            $pengajuanCount = (int) ($item['pencairan_count'] ?? 0);
            $totalPencairan += $pencairan;
            $totalPengajuan += $pengajuanCount;

            self::writeRow($sheet, $row, [
                $no++,
                $item['unit'] ?? 'N/A',
                $item['nama_proker'] ?? '-',
                $item['nama_kegiatan'] ?? '-',
                $item['pic_event'] ?? '-',
                $item['tgl_mulai'] ?? '-',
                $item['tgl_selesai'] ?? '-',
                $pencairan,
                $item['pencairan_status_label'] ?? '-',
                $pengajuanCount,
                $item['tgl_deadline'] ?? '-',
                $item['tgl_submit'] ?? '-',
                $item['status_label'] ?? '-',
                $item['audit_reason'] ?? '-',
            ], $widths);

            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:N{$row}")->applyFromArray(self::ZEBRA_FILL);
            }
            $row++;
        }

        if ($row > 5) {
            self::styleDetailRange($sheet, 5, $row - 1, 14, [1, 6, 7, 10, 11, 12], $currencyCols, [14], $currencyCols);
            self::writeRow($sheet, $row, [
                '',
                'TOTAL KESELURUHAN',
                '',
                ($no - 1) . ' Event Wajib LPJ',
                '',
                '',
                '',
                $totalPencairan,
                '',
                $totalPengajuan,
                '',
                '',
                '',
                '',
            ], $widths);
            self::styleTotalRow($sheet, $row, 14, [10], $currencyCols, $currencyCols);
            $lastRow = $row;
        } else {
            self::writeEmptyRow($sheet, 5, 14);
            $lastRow = 5;
        }

        $sheet->getStyle("A4:N{$lastRow}")->applyFromArray(self::BORDER_ALL);
        $sheet->setAutoFilter("A4:N{$lastRow}");
        self::applyWidths($sheet, 14, $widths, [1 => 6, 2 => 18, 3 => 28, 4 => 34, 5 => 24, 9 => 22, 13 => 26, 14 => 54]);
    }

    private static function writeSheetHeader(Worksheet $sheet, string $title, string $metaLine, int $totalCols): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        self::setText($sheet, 'A1', $title);
        self::setText($sheet, 'A2', $metaLine);
        $sheet->getStyle('A1')->applyFromArray(self::TITLE_STYLE);
        $sheet->getStyle('A2')->applyFromArray(self::SUBTITLE_STYLE);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(8);
    }

    /**
     * @return array<int, int>
     */
    private static function writeTableHeaderRow(Worksheet $sheet, int $row, array $headers): array
    {
        $widths = [];
        foreach ($headers as $idx => $header) {
            $colIdx = $idx + 1;
            $col = Coordinate::stringFromColumnIndex($colIdx);
            $text = (string) $header;
            self::setText($sheet, "{$col}{$row}", $text);
            $widths[$colIdx] = min(36, max(12, mb_strlen($text) + 4));
        }
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(self::HEADER_STYLE);
        $sheet->getRowDimension($row)->setRowHeight(26);

        return $widths;
    }

    /**
     * Menulis satu baris data dengan proteksi formula injection (string eksplisit, numerik eksplisit)
     * sambil melacak lebar teks maksimum per kolom tanpa memanggil GD AutoSize.
     *
     * @param  array<int, int>  $widths
     */
    private static function writeRow(Worksheet $sheet, int $row, array $values, array &$widths): void
    {
        foreach (array_values($values) as $idx => $value) {
            $colIdx = $idx + 1;
            $coord = Coordinate::stringFromColumnIndex($colIdx) . $row;

            if (is_int($value) || is_float($value)) {
                $sheet->setCellValueExplicit($coord, $value, DataType::TYPE_NUMERIC);
                $len = strlen((string) $value) + 4;
            } else {
                $str = (string) ($value ?? '');
                $sheet->setCellValueExplicit($coord, $str, DataType::TYPE_STRING);
                $len = mb_strlen($str) + 3;
            }

            $widths[$colIdx] = min(40, max($widths[$colIdx] ?? 10, $len));
        }
    }

    private static function setText(Worksheet $sheet, string $coord, string $value): void
    {
        $sheet->setCellValueExplicit($coord, $value, DataType::TYPE_STRING);
    }

    private static function styleDetailRange(
        Worksheet $sheet,
        int $startRow,
        int $endRow,
        int $totalCols,
        array $centerCols = [],
        array $rightCols = [],
        array $wrapCols = [],
        array $currencyCols = []
    ): void {
        if ($endRow < $startRow) {
            return;
        }

        $lastCol = Coordinate::stringFromColumnIndex($totalCols);
        $sheet->getStyle("A{$startRow}:{$lastCol}{$endRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        foreach ($centerCols as $c) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getStyle("{$col}{$startRow}:{$col}{$endRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        foreach ($rightCols as $c) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getStyle("{$col}{$startRow}:{$col}{$endRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        foreach ($wrapCols as $c) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getStyle("{$col}{$startRow}:{$col}{$endRow}")->getAlignment()->setWrapText(true);
        }
        foreach ($currencyCols as $c) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getStyle("{$col}{$startRow}:{$col}{$endRow}")->getNumberFormat()->setFormatCode('#,##0');
        }
    }

    private static function styleTotalRow(
        Worksheet $sheet,
        int $row,
        int $totalCols,
        array $centerCols = [],
        array $rightCols = [],
        array $currencyCols = []
    ): void {
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray(self::TOTAL_ROW_STYLE);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        foreach ($centerCols as $c) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        foreach ($rightCols as $c) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        foreach ($currencyCols as $c) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode('#,##0');
        }
    }

    private static function writeEmptyRow(Worksheet $sheet, int $row, int $totalCols): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);
        $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
        self::setText($sheet, "A{$row}", 'Tidak ada data rincian pada periode dan filter ini.');
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    /**
     * Menerapkan lebar kolom eksplisit tanpa memicu kalkulasi font GD PhpSpreadsheet.
     *
     * @param  array<int, int>  $computedWidths
     * @param  array<int, int>  $fixedWidths
     */
    private static function applyWidths(Worksheet $sheet, int $totalCols, array $computedWidths, array $fixedWidths = []): void
    {
        for ($i = 1; $i <= $totalCols; $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $width = $fixedWidths[$i] ?? ($computedWidths[$i] ?? 14);
            $sheet->getColumnDimension($col)->setWidth($width);
        }
    }

    private static function pctString(int|float $numerator, int|float $denominator): string
    {
        if ($denominator <= 0) {
            return '0%';
        }

        return round(($numerator / $denominator) * 100, 1) . '%';
    }
}
