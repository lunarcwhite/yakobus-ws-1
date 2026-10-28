<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

final class RekapBudgetDetailExport extends DefaultValueBinder implements FromView, ShouldAutoSize, WithTitle, WithCustomValueBinder
{
    public function __construct(private array $data) {}

    public function title(): string
    {
        return 'Rincian '.($this->data['detailLevel'] === 'frequency' ? 'Frekuensi' : 'Event');
    }

    public function bindValue(Cell $cell, $value)
    {
        if ($cell->getColumn() === 'H' && is_numeric($value)) {
            $cell->setValueExplicit((float) $value, DataType::TYPE_NUMERIC);
        } else {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
        }
        return true;
    }

    public function view(): View
    {
        return view('excel.rekap-budget-details', $this->data);
    }
}
