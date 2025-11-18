<?php

namespace App\Filament\Resources\RealisasiAnggarans\Pages;

use App\Filament\Resources\RealisasiAnggarans\RealisasiAnggaranResource;
use App\Models\BulanPelaporanLPJ;
use App\Models\RealisasiAnggaran;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRealisasiAnggaran extends EditRecord
{
    protected static string $resource = RealisasiAnggaranResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {

        $record = $this->record;

        // Update BulanPelaporanLPJ record
        $bulanLpj = BulanPelaporanLPJ::find($record->id_bulan_pelaporan_lpj);

        $data['id_program_kerja'] = $bulanLpj->programKerja->nama_program_kerja;
        $data['bulan_pelaporan'] = optional($record->bulanPelaporanLpj)->bulan_pelaporan;
        $data['items'] = RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $record->id_bulan_pelaporan_lpj)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'id_item_anggaran' => $item->id_item_anggaran,
                    'keterangan' => $item->keterangan,
                    'q1_kuantitas' => $item->q1_kuantitas,
                    'id_satuan_kuantitas' => $item->id_satuan_kuantitas,
                    'q2_frekuensi' => $item->q2_frekuensi,
                    'id_satuan_frekuensi' => $item->id_satuan_frekuensi,
                    'q3_volume' => $item->q3_volume,
                    'id_satuan_volume' => $item->id_satuan_volume,
                    'jumlah_q1_q2_q3' => $item->jumlah_q1_q2_q3,
                    'harga_satuan' => $item->harga_satuan,
                    'total' => $item->total,
                ];
            })
            ->toArray();

        $total = 0;
        foreach ($data['items'] as $item) {
            $total += $item['total'];
        }

        $data['total_seluruh_anggaran'] = $total;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Update BulanPelaporanLPJ record
        $bulanLpj = BulanPelaporanLPJ::find($record->id_bulan_pelaporan_lpj);

        if ($bulanLpj) {
            $bulanLpj->update([
                'bulan_pelaporan' => $data['bulan_pelaporan'],
                'id_program_kerja' => $data['id_program_kerja'],
            ]);
        }

        // Sync RealisasiAnggaran items
        $items = $data['items'] ?? [];

        // Delete removed items
        $existingIds = collect($items)->pluck('id')->filter()->toArray();
        RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $bulanLpj->id)
            ->whereNotIn('id', $existingIds)
            ->delete();

        // Update or create items
        foreach ($items as $item) {
            RealisasiAnggaran::updateOrCreate(
                ['id' => $item['id'] ?? null],
                [
                    'id_bulan_pelaporan_lpj' => $bulanLpj->id,
                    'id_item_anggaran' => $item['id_item_anggaran'] ?? null,
                    'keterangan' => $item['keterangan'] ?? null,
                    'q1_kuantitas' => $item['q1_kuantitas'] ?? 0,
                    'id_satuan_kuantitas' => $item['id_satuan_kuantitas'] ?? null,
                    'q2_frekuensi' => $item['q2_frekuensi'] ?? 0,
                    'id_satuan_frekuensi' => $item['id_satuan_frekuensi'] ?? null,
                    'q3_volume' => $item['q3_volume'] ?? 0,
                    'id_satuan_volume' => $item['id_satuan_volume'] ?? null,
                    'jumlah_q1_q2_q3' => $item['jumlah_q1_q2_q3'] ?? 0,
                    'harga_satuan' => $item['harga_satuan'] ?? 0,
                    'total' => $item['total'] ?? 0,
                ]
            );
        }

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()->action(function () {
                $record = $this->record;

                RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $record->id_bulan_pelaporan_lpj)->delete();

                BulanPelaporanLPJ::find($record->id_bulan_pelaporan_lpj)?->delete();

                return redirect(static::getResource()::getUrl('index'));
            }),
        ];
    }
}
