<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class StatusWarnaKegiatanExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithColumnWidths, WithColumnFormatting, WithEvents, WithCustomValueBinder
{
    public function __construct(protected Builder $events) {}

    public function query(): Builder
    {
        return clone $this->events;
    }

    public function headings(): array
    {
        return ['event', 'warna', 'id_event', 'unit', 'program_kerja', 'sub_event', 'tanggal_mulai', 'tanggal_selesai', 'pic'];
    }

    public function map($event): array
    {
        return [
            $event->nama_kegiatan,
            $event->statusWarnaKegiatan?->status,
            (string) $event->id,
            $event->programKerja?->organization?->nama_organization,
            $event->programKerja?->nama_program_kerja,
            $event->nama_sub_kegiatan,
            $event->tanggal_mulai_kegiatan === null ? null : Date::dateTimeToExcel(\Carbon\Carbon::parse($event->tanggal_mulai_kegiatan)),
            $event->tanggal_selesai_kegiatan === null ? null : Date::dateTimeToExcel(\Carbon\Carbon::parse($event->tanggal_selesai_kegiatan)),
            $event->employee?->nama,
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnWidths(): array
    {
        return ['A' => 55, 'B' => 55, 'C' => 12, 'D' => 20, 'E' => 45, 'F' => 40, 'G' => 16, 'H' => 16, 'I' => 28];
    }

    public function columnFormats(): array
    {
        return ['G' => 'dd mmm yyyy', 'H' => 'dd mmm yyyy'];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $lastRow = $sheet->getHighestRow();
            $sheet->freezePane('C2');
            $sheet->setAutoFilter('A1:I' . $lastRow);
            $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1:I1')->getFill()->setFillType('solid')->getStartColor()->setRGB('1E3A5F');
            $sheet->getStyle('A1:I' . $lastRow)->getAlignment()->setWrapText(true)->setVertical('top');

            for ($row = 2; $row <= $lastRow; $row++) {
                $sheet->getCell('B' . $row)->getDataValidation()
                    ->setType(DataValidation::TYPE_LIST)
                    ->setErrorStyle(DataValidation::STYLE_STOP)
                    ->setAllowBlank(true)
                    ->setShowDropDown(true)
                    ->setShowErrorMessage(true)
                    ->setShowInputMessage(true)
                    ->setPromptTitle('Isi status warna')
                    ->setPrompt('Pilih warna. Biarkan id_event tetap; lalu gunakan Import Status Warna.')
                    ->setFormula1('"MERAH - Blocking,BIRU - Routine / Embedded / Academic Replacement,KUNING - Perlu Detail,ABU-ABU - False Conflict"');
                $sheet->getStyle('B' . $row)->getFill()->setFillType('solid')->getStartColor()->setRGB('FFF2CC');
            }
        }];
    }
}
