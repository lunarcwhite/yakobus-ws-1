<?php

namespace App\Filament\Resources\RealisasiAnggarans\Pages;

use App\Filament\Resources\RealisasiAnggarans\RealisasiAnggaranResource;
use App\Models\RealisasiAnggaran;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewRealisasiAnggaran extends ViewRecord
{
    protected static string $resource = RealisasiAnggaranResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idBulanLpj = $record->id_bulan_pelaporan_lpj;

        $bulan = optional($record->bulanPelaporanLpj)->bulan_pelaporan;

        // Get all related RealisasiAnggaran items
        $items = RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $idBulanLpj)
            ->with('itemAnggaran')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'id_item_anggaran' => $item->id_item_anggaran,
                    'itemAnggaran' => $item->itemAnggaran,
                    'keterangan' => $item->keterangan,
                    'q1_kuantitas' => $item->q1_kuantitas,
                    'satuanKuantitas' => $item->satuanKuantitas,
                    'q2_frekuensi' => $item->q2_frekuensi,
                    'satuanFrekuensi' => $item->satuanFrekuensi,
                    'q3_volume' => $item->q3_volume,
                    'satuanVolume' => $item->satuanVolume,
                    'jumlah_q1_q2_q3' => $item->jumlah_q1_q2_q3,
                    'harga_satuan' => $item->harga_satuan,
                    'total' => $item->total,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            });

        $record->bulan = $bulan;
        $record->items = $items;
        $record->total_seluruh_anggaran = $items->sum('total');

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
