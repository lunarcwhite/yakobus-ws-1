<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class RekapProgramKerjaExport extends DefaultValueBinder implements FromView, ShouldAutoSize, WithEvents, WithTitle, WithCustomValueBinder
{
    protected $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function view(): View
    {
        return view('excel.rekap-program-kerja', $this->data);
    }

    public function title(): string
    {
        return 'Ringkasan Project';
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value) && str_starts_with($value, '=')) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }
        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $sheet->getStyle('D1:F' . $sheet->getHighestRow())
                ->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle('B1:C' . $sheet->getHighestRow())
                ->getNumberFormat()->setFormatCode('#,##0.##');
            if (isset($this->data['recapDetails'])) {
                $sheet->setShowSummaryBelow(false);
                // Keep the same parent/child order as the browser and PDF.
                for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
                    $label = (string) $sheet->getCell('C'.$row)->getValue();
                    if (! in_array($sheet->getCell('A'.$row)->getValue(), [null, ''], true)) {
                        continue;
                    }
                    $status = (string) $sheet->getCell('G'.$row)->getValue();
                    $indent = match (true) {
                        $status === 'Subtotal event sesuai filter' => 1,
                        $status === 'Subtotal cakupan' => 2,
                        str_contains($label, ' / Event #') => 3,
                        str_contains($label, 'Honor ekskur tingkat project'), str_starts_with($label, 'Honor terpusat — ') => 1,
                        default => 0,
                    };
                    if ($indent > 0) {
                        $sheet->getStyle('C'.$row)->getAlignment()->setIndent($indent)->setWrapText(true);
                        $sheet->getRowDimension($row)->setOutlineLevel($indent);
                    }
                }
            }
        }];
    }
}
