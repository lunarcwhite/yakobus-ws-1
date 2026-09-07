<?php

namespace App\Utils\ProgramKerja;

use App\Models\ProgramKerja;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Illuminate\Support\HtmlString;

class TooltipProgramKerjaHelper
{
    // ONLY WORKS IF PROGRAM KERJA IS THE RECORD MODEL
    public static function make(ProgramKerja $record, ?bool $noGap = false)
    {
        // Ambil tanggal pelaksanaan event
        $tanggalPelaksanaanEvents = $record->relationLoaded('tanggalPelaksanaanKegiatan')
            ? $record->tanggalPelaksanaanKegiatan
            : $record->tanggalPelaksanaanKegiatan()->get();

        // dd($tanggalPelaksanaanEvents);

        $namaEvent = '';

        foreach ($tanggalPelaksanaanEvents as $event) {
            // dd($event);
            $namaEvent .= "- {$event->nama_event_dengan_tanggal}\n\n";

            // dd($namaEvent);
        }

        $pic = ProgramKerjaPicPicker::get($record);

        $priority = $record->kategoriOutcome->penjadwalanKategori->priority ?? 'Belum di isi';

        $icon = '📅';

        $detail =
            "Priority : {$priority}\n" .
            "PIC Project : {$pic}\n\n" .
            "Tanggal Pelaksanaan Event:\n" .
            $namaEvent;

        return self::returnHtml($detail, $icon, $noGap);

        // if you want the icon have no gap

    }

    public static function returnHtml($detail, $icon, bool $noGap = false)
    {
        if ($noGap) {
            return new HtmlString("
            <span
                title=\"{$detail}\"
                style=\"
                    display:inline-flex;
                    align-items:center;
                    font-size:12px;
                    font-weight:700;
                    cursor:help;
                \"
            >
                <span style=\"font-size:12px;\">{$icon}</span>
            </span>
        ");
        }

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
