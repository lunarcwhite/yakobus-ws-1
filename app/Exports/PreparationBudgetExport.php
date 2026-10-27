<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class PreparationBudgetExport implements WithMultipleSheets
{
    public function __construct(private array $report) {}

    public function sheets(): array
    {
        $report = $this->report;
        $summary = [['Dashboard Preparation', $report['year']],
            ['Cakupan', 'Seluruh BOS/non-BOS dan investasi/non-investasi; project investasi ditandai.'],
            ['Unit', $report['filters']['organization_id'] ?? 'Seluruh unit yang dapat diakses'],
            ['Project Approved Executive Director', $report['filters']['only_approved_plh'] ? 'Ya' : 'Tidak'],
            ['Approved Planning', $report['filters']['strict_planning'] ? 'Ya' : 'Tidak'],
            ['Pencarian project/unit', $report['filters']['search']],
            ['Formula', 'Preparation = pengajuan operasional + honor (seluruh status). Penerimaan = cash diambil + transfer bertanggal pembayaran + alokasi honor dibayarkan.'],
            ['Catatan', 'Selisih bukan saldo kas atau seluruhnya belum dipertanggungjawabkan. Cash/transfer bruto; pengembalian dan LPJ dibahas pada Reporting. Honor di luar project mengikuti unit/tahun, bukan approval project.'],
            ['Project / Sumber', 'Unit', 'Investasi', 'Planning', 'Operasional', 'Honor', 'Preparation', 'Cash Diambil', 'Transfer', 'Honor Dibayarkan', 'Diterima', 'Selisih', 'Disetujui Finance', 'Draft / Menunggu', 'Ditolak', 'Disetujui Belum Diterima']];
        foreach ($report['groups'] as $group) {
            $summary[] = [$group['name'], $group['unit'], $group['investment'] ? 'Investasi' : '', ...array_map(fn ($k) => $group[$k], ['planning', 'operational', 'honor', 'preparation', 'cash', 'transfer', 'honor_paid', 'received', 'difference', 'approved', 'waiting', 'rejected', 'approved_unreceived'])];
        }
        $summary[] = ['TOTAL', '', '', ...array_map(fn ($k) => $report['totals'][$k], ['planning', 'operational', 'honor', 'preparation', 'cash', 'transfer', 'honor_paid', 'received', 'difference', 'approved', 'waiting', 'rejected', 'approved_unreceived'])];
        $sources = [['Project / Sumber', 'Unit', 'Investasi', 'Record Sumber', 'Event / Frekuensi', 'Keterangan / Penerima', 'Jenis', 'Status Approval', 'Diajukan', 'Diterima / Dibayarkan', 'Bukti Pencatatan Pembayaran', 'Rincian Asal']];
        foreach ($report['sources'] as $source) {
            $g = $report['groups'][$source['group_key']];
            $sources[] = [$g['name'], $g['unit'], $g['investment'] ? 'Investasi' : '', $source['source'], $source['event'], $source['description'], $source['kind'], $source['status'], $source['amount'], $source['received'], $source['payment_refs'], $source['item_refs']];
        }
        $planning = [['Project', 'Unit', 'Investasi', 'Record Anggaran', 'Event', 'Keterangan', 'Nominal Tersimpan', 'Dihitung dalam Planning']];
        foreach ($report['planning_lines'] as $line) {
            $g = $report['groups'][$line['group_key']];
            $planning[] = [$g['name'], $g['unit'], $g['investment'] ? 'Investasi' : '', $line['source'], $line['event'], $line['description'], $line['amount'], $line['included'] ? 'Ya' : 'Tidak (proposal belum disetujui)'];
        }

        return [$this->sheet('Ringkasan', $summary), $this->sheet('Sumber Preparation', $sources), $this->sheet('Sumber Planning', $planning)];
    }

    private function sheet(string $title, array $rows): object
    {
        return new class($title, $rows) extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithTitle
        {
            public function __construct(private string $sheetTitle, private array $rows) {}

            public function array(): array
            {
                return $this->rows;
            }

            public function title(): string
            {
                return $this->sheetTitle;
            }

            public function bindValue(Cell $cell, mixed $value): bool
            {
                // Source text is never interpreted as a workbook formula. Amounts stay numeric.
                $cell->setValueExplicit($value, is_int($value) || is_float($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);

                return true;
            }
        };
    }
}
