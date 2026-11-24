<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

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
                $showOutcome = $this->data['showOutcome'] ?? false;
                $showStatus = $this->data['showStatusApproval'] ?? false;

                // Standard base columns: A: No, B: Unit / Divisi, C: Project
                $sheet->getColumnDimension('A')->setWidth(6);
                $sheet->getColumnDimension('B')->setWidth(22);
                $sheet->getColumnDimension('C')->setWidth(32);

                $currentColIndex = 4; // Start at column 4 (D)

                if ($showOutcome) {
                    $colKategori = Coordinate::stringFromColumnIndex($currentColIndex++);
                    $colOutcome = Coordinate::stringFromColumnIndex($currentColIndex++);

                    $sheet->getColumnDimension($colKategori)->setWidth(20);
                    $sheet->getColumnDimension($colOutcome)->setWidth(45);
                    $sheet->getStyle($colOutcome)->getAlignment()->setWrapText(true);
                }

                $colIsu = Coordinate::stringFromColumnIndex($currentColIndex++);
                $colMulai = Coordinate::stringFromColumnIndex($currentColIndex++);
                $colSelesai = Coordinate::stringFromColumnIndex($currentColIndex++);
                $colPic = Coordinate::stringFromColumnIndex($currentColIndex++);

                $sheet->getColumnDimension($colIsu)->setWidth(65);
                $sheet->getStyle($colIsu)->getAlignment()->setWrapText(true);

                $sheet->getColumnDimension($colMulai)->setWidth(15);
                $sheet->getColumnDimension($colSelesai)->setWidth(15);

                $sheet->getColumnDimension($colPic)->setWidth(25);
                $sheet->getStyle($colPic)->getAlignment()->setWrapText(true);

                if ($showStatus) {
                    $colStatus = Coordinate::stringFromColumnIndex($currentColIndex++);
                    $sheet->getColumnDimension($colStatus)->setWidth(24);
                }
            },
        ];
    }
}
