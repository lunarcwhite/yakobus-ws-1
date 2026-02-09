<?php

namespace App\Filament\Helpers;

use App\Models\ProgramKerja;
use App\Utils\ProgramKerjaPicPicker;
use Illuminate\Support\HtmlString;

class DisplayProjectHelper
{
    public static function make($idProgramKerja)
    {
        if (! $idProgramKerja) {
            return false;
        }

        $icon = '📅';

        // Ambil data Program Kerja
        $record = ProgramKerja::find($idProgramKerja);

        if (! $record) {
            return false;
        }

        // Ambil tanggal pelaksanaan event
        $tanggalPelaksanaanEvents = $record
            ->tanggalPelaksanaanKegiatan()
            ->get();

        $namaEvent = '';

        foreach ($tanggalPelaksanaanEvents as $event) {
            $namaEvent .= "- {$event->nama_event_dengan_tanggal}\n\n";
        }

        $pic = ProgramKerjaPicPicker::get($record);

        $detail =
            "PIC Project : {$pic}\n\n" .
            "Tanggal Pelaksanaan Event:\n" .
            $namaEvent;

        $tooltip = new HtmlString("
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

        $link = ProgramKerjaLinkHelper::make($idProgramKerja);

        $content =
            '<p>' .
            $record->nama_program_kerja .
            $tooltip .
            '</p>' .
            $link;

        return new HtmlString($content);
    }
}
