<?php

namespace App\Exports\Sheets;

use App\Exports\JadwalPelaksanaanEventExport;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class PerOrgTanggalSheet implements FromView, WithTitle, ShouldAutoSize
{
    public function __construct(
        protected string $orgName,
        protected Collection $events,
    ) {}

    public function view(): View
    {
        return view('excel.jadwal-pelaksanaan-tanggal', [
            'orgName' => $this->orgName,
            'events' => $this->events,
        ]);
    }

    public function title(): string
    {
        return JadwalPelaksanaanEventExport::sanitizeSheetTitle('DT - ' . $this->orgName);
    }
}
