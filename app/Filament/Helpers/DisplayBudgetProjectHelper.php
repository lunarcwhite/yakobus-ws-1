<?php

namespace App\Filament\Helpers;

use App\Models\ProgramKerja; // Tambahkan import model
use App\Utils\FormatAngkaJadiMataUang;
use Illuminate\Support\HtmlString;

class DisplayBudgetProjectHelper
{
    /**
     * Return HtmlString badge plafon (Aman / Stretching / Over Limit).
     * Universal: bisa dipakai di description(), infolist, view, dll.
     */
    public static function make($idProgramKerja)
    {
        if (! $idProgramKerja) {
            return false;
        }

        // Cari record ProgramKerja berdasarkan ID
        $record = ProgramKerja::find($idProgramKerja);

        // Jika record tidak ditemukan, cegah error
        if (! $record) {
            return false;
        }

        // Menghormati kode asli dengan menggunakan $record yang sudah didefinisikan di atas
        // Pastikan relasi 'anggaranProgramKerja' ada di model ProgramKerja
        $content = "<p>" . FormatAngkaJadiMataUang::rupiah($record->anggaranProgramKerja->sum('total_budget_line'))
            . CountJumlahItemAnggaranProjectBadgeHelper::make($record->id) . "</p>"
            . AnggaranLinkHelper::make($record);

        return new HtmlString($content);
    }
}
