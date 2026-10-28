<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

final class RekapProgramKerjaWorkbook implements WithMultipleSheets
{
    public function __construct(private array $data) {}

    public function sheets(): array
    {
        return [new RekapProgramKerjaExport($this->data), new RekapBudgetDetailExport($this->data)];
    }
}
