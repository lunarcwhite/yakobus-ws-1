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

    protected static ?string $title = 'Lihat anggaran project';

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Attach custom query results to the record dynamically
        $items = AnggaranProgramKerja::where('id_program_kerja', $idProgram)
            ->with('itemAnggaran')
            ->get()
            ->map(function ($item) {
                $satuanItemAnggaran = $item->itemAnggaran->satuan_item_anggaran;
                $formatRate = 'Rp. ' . number_format($item->harga_satuan, 0, ',', '.') . ' / ' . $satuanItemAnggaran;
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
                    'harga_satuan' => $formatRate,
                    'total_budget_line' => $item->total_budget_line,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            });

        $record->programKerja = $record->programKerja ?? null;

        $record->items = $items;

        return $record;
    }

    protected function getHeaderActions(): array
    {
        $record = parent::getRecord();

        return [
            EditAction::make()->visible(function () use ($record) {
                return $record->programKerja->id_organization == auth()->user()->id_organization;
            }),
        ];
    }
}
