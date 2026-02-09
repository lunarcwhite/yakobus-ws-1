<?php

namespace App\Filament\Helpers;

use App\Utils\BudgetItemCounter;
use Illuminate\Support\HtmlString;
use App\Utils\FormatAngkaJadiMataUang;
use App\Utils\ProgramKerjaPicPicker;

class TooltipProgramKerjaHelper
{
    public static function make($record)
    {
        // Ambil tanggal pelaksanaan event
        $tanggalPelaksanaanEvents = $record
            ->tanggalPelaksanaanKegiatan()
            ->get();

        $namaEvent = '';

        foreach ($tanggalPelaksanaanEvents as $event) {
            $namaEvent .= "- {$event->nama_event_dengan_tanggal}\n\n";
        }

        $pic = ProgramKerjaPicPicker::get($record);

        $icon = '📅';

        $detail =
            "PIC Project : {$pic}\n\n" .
            "Tanggal Pelaksanaan Event:\n" .
            $namaEvent;

        return new HtmlString("
            <span
                title=\"{$detail}\"
                style=\"
                    display:inline-flex;
                    align-items:center;
                    gap:6px;
                    padding:2px 8px;
                    font-size:12px;
                    font-weight:700;
                    cursor:help;
                \"
            >
                <span style=\"font-size:12px;\">{$icon}</span>
            </span>
        ");
    }
}
