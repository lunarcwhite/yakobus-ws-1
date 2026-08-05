<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class RekapProgramKerjaLatarBelakangExport implements FromView, WithEvents
{
    protected $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function view(): View
    {
        return view('excel.rekap-program-kerja-latar-belakang', $this->data);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $showStatus = $this->data['showStatusApproval'] ?? false;

                if ($showStatus) {
                    // When Status Approval column is enabled at the end (Column H)
                    $sheet->getStyle('D')->getAlignment()->setWrapText(true); // Latar Belakang Isu
                    $sheet->getStyle('G')->getAlignment()->setWrapText(true); // PIC Project

                    $sheet->getColumnDimension('A')->setWidth(6);
                    $sheet->getColumnDimension('B')->setWidth(22);
                    $sheet->getColumnDimension('C')->setWidth(32);
                    $sheet->getColumnDimension('D')->setWidth(65); // Latar Belakang Isu
                    $sheet->getColumnDimension('E')->setWidth(15);
                    $sheet->getColumnDimension('F')->setWidth(15);
                    $sheet->getColumnDimension('G')->setWidth(25); // PIC Project
                    $sheet->getColumnDimension('H')->setWidth(24); // Status Approval
                } else {
                    // Standard columns
                    $sheet->getStyle('D')->getAlignment()->setWrapText(true); // Latar Belakang Isu
                    $sheet->getStyle('G')->getAlignment()->setWrapText(true); // PIC Project

                    $sheet->getColumnDimension('A')->setWidth(6);
                    $sheet->getColumnDimension('B')->setWidth(22);
                    $sheet->getColumnDimension('C')->setWidth(32);
                    $sheet->getColumnDimension('D')->setWidth(65);
                    $sheet->getColumnDimension('E')->setWidth(15);
                    $sheet->getColumnDimension('F')->setWidth(15);
                    $sheet->getColumnDimension('G')->setWidth(25);
                }
            },
        ];
    }
}
