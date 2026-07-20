<?php

namespace App\Exports;

use App\Exports\Concerns\SanitizesSheetTitle;
use App\Exports\Sheets\PerOrgEventSheet;
use App\Exports\Sheets\PerOrgTanggalSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class JadwalPelaksanaanEventExport implements WithMultipleSheets, ShouldAutoSize
{
    use SanitizesSheetTitle;

    protected Collection $events;

    public function __construct(Collection $events)
    {
        $this->events = $events;
    }

    public function sheets(): array
    {
        $sheets = [];
        $usedTitles = [];

        // Group event per organization
        $grouped = $this->events->groupBy(function ($event) {
            return $event->programKerja?->organization?->nama_organization ?? 'Tanpa Unit / Divisi';
        });

        // Urutkan berdasarkan nama organization
        $grouped->sortBy(fn($_, $orgName) => $orgName, SORT_REGULAR, false)
            ->each(function (Collection $events, string $orgName) use (&$sheets, &$usedTitles) {
                // Sheet ringkasan event (1 baris = 1 event)
                $eventTitle = $this->uniqueTitle('EV - ' . $orgName, $usedTitles);
                $sheets[] = new PerOrgEventSheet($orgName, $events);

                // Sheet detail tanggal (1 baris = 1 tanggal frekuensi)
                $tanggalTitle = $this->uniqueTitle('DT - ' . $orgName, $usedTitles);
                $sheets[] = new PerOrgTanggalSheet($orgName, $events);

                // Tandai title yang sudah dipakai (anti duplikat)
                $usedTitles[] = $eventTitle;
                $usedTitles[] = $tanggalTitle;
            });

        return $sheets;
    }
}
