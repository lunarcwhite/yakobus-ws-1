<?php

namespace App\Filament\Helpers;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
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

        $cfg = [
            'icon' => '📅',
        ];

        $linkProject = ProgramKerjaResource::getUrl('view', ['record' => $idProgramKerja, 'tab' => "Budget"]);
        $color      = $options['color'] ?? '#d97706';
        $fontWeight = $options['fontWeight'] ?? '500';
        $label = "Lihat project";

        $link = new HtmlString("
            <a href='{$linkProject}'
               style='color: {$color}; text-decoration: none; font-weight: {$fontWeight};'
               onmouseover='this.style.textDecoration=\"underline\"'
               onmouseout='this.style.textDecoration=\"none\"'>
               {$label}
            </a>
        ");

        // Cari record ProgramKerja berdasarkan ID
        $record = ProgramKerja::find($idProgramKerja);

        // Jika record tidak ditemukan, cegah error
        if (! $record) {
            return false;
        }

        $tanggalPelaksanaanEvent = $record->tanggalPelaksanaanKegiatan()->get();

        $namaEvent = "";

        if (!empty($tanggalPelaksanaanEvent)) {

            foreach ($tanggalPelaksanaanEvent as $pelaksanaanEvent) {

                // Tambahkan nama kategori
                $namaEvent .= "- {$pelaksanaanEvent->nama_event_dengan_tanggal} \n";

                $namaEvent .= "\n"; // spasi antar event
            }
        }

        $pic = ProgramKerjaPicPicker::get($record);

        $detail =
            "PIC Project : {$pic}\n\n"
            . "Tanggal Pelaksanaan Event:\n" .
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
                <span style='font-size:12px;'>{$cfg['icon']}</span>
            </span>
        ");

        $content = "<p>"
            . $record->nama_program_kerja
            . $tooltip
            . "</p>"
            . $link;

        return new HtmlString($content);
    }
}
