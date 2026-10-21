<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class RekapProgramKerjaExport implements FromView, ShouldAutoSize, WithEvents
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

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $sheet->getStyle('D1:F' . $sheet->getHighestRow())
                ->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle('B1:C' . $sheet->getHighestRow())
                ->getNumberFormat()->setFormatCode('#,##0.##');
        }];
    }
}
