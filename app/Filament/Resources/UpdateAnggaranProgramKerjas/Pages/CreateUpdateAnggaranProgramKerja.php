<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages;

use App\Filament\Resources\UpdateAnggaranProgramKerjas\UpdateAnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\UpdateAnggaranProgramKerja;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUpdateAnggaranProgramKerja extends CreateRecord
{
    protected static string $resource = UpdateAnggaranProgramKerjaResource::class;

    protected function afterFill(): void
    {

        // // Get ?id_program_kerja= from the URL
        $idProgramKerja = request()->query('id_program_kerja');

        $data['items'] = AnggaranProgramKerja::where('id_program_kerja', $idProgramKerja)
            ->get()
            ->map(function ($item) {
                return [
                    'id_anggaran_program_kerja' => $item->id,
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
                    'jenis_pembayaran' => $item->jenis_pembayaran,
                    'status_anggaran' => $item->status_anggaran,
                ];
            })
            ->toArray();

        $total = 0;
        foreach ($data['items'] as $item) {
            $total += $item['total'];
        }

        $this->form->fill([
            'id_program_kerja' => $idProgramKerja,
            'items' => $data['items'],
            'total_seluruh_anggaran' => $total,
        ]);

    }

    protected function handleRecordCreation(array $data): Model
    {

        $idProgram = $data['id_program_kerja'];

        $items = $data['items'] ?? [];

        foreach ($items as $item) {
            UpdateAnggaranProgramKerja::create([
                'id_program_kerja' => $idProgram,
                'id_anggaran_program_kerja' => $item['id_anggaran_program_kerja'] ?? null,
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
                'jenis_pembayaran' => $item['jenis_pembayaran'] ?? null,
            ]);
        }

        return new UpdateAnggaranProgramKerja;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
