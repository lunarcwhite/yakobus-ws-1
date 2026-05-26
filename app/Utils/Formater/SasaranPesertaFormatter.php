<?php

namespace App\Utils\Formater;

use Illuminate\Support\Collection;

class SasaranPesertaFormatter
{
    public static function format(?Collection $sasaranPeserta): Collection
    {
        return collect($sasaranPeserta)->map(function ($sasaran) {
            return trim(
                ($sasaran->jumlah_peserta ?? '') . ' ' .
                    ($sasaran->satuanPeserta->satuan_peserta ?? '') . ' ' .
                    ($sasaran->jenjang->jenjang ?? '')
            );
        });
    }
}
