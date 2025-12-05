<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewAnggaranProgramKerja extends ViewRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Attach custom query results to the record dynamically
        $items = AnggaranProgramKerja::where('id_program_kerja', $idProgram)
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
                    'jenis_pembayaran' => $item->jenis_pembayaran,
                    'status_anggaran' => $item->status_anggaran,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            });

        $record->programKerja = $record->programKerja ?? null;

        $record->items = $items;

        $record->total_seluruh_anggaran = $items->sum('total');

        return $record;
    }

    protected function getHeaderActions(): array
    {
        $record = parent::getRecord();

        return [
            EditAction::make()->visible(function () use ($record) {
                return $record->id_organization == auth()->user()->id_organization;
            }),
        ];
    }
}
