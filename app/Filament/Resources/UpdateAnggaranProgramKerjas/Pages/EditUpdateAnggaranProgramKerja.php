<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages;

use App\Filament\Resources\UpdateAnggaranProgramKerjas\UpdateAnggaranProgramKerjaResource;
use App\Models\UpdateAnggaranProgramKerja;
use App\Traits\HandlesDraftAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUpdateAnggaranProgramKerja extends EditRecord
{
    use HandlesDraftAction;

    protected static string $resource = UpdateAnggaranProgramKerjaResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {

        $idProgram = $this->record->id_program_kerja;

        $data['items'] = UpdateAnggaranProgramKerja::where('id_program_kerja', $idProgram)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'id_anggaran_program_kerja' => $item->id_anggaran_program_kerja,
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

        // count total from anggaran items,
        $total = 0;
        foreach ($data['items'] as $item) {
            $total += $item['total'];
        }

        $data['total_seluruh_anggaran'] = $total;

        return $data;

    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $idProgram = $data['id_program_kerja'];
        $items = $data['items'] ?? [];

        // 1. Get IDs from the submitted form data
        // This gathers all the IDs that are still present in the UI
        $submittedIds = collect($items)
            ->pluck('id')
            ->filter()
            ->toArray();

        // 2. Delete items that were removed
        // If it's in the DB for this Program but NOT in the submitted IDs, delete it.
        UpdateAnggaranProgramKerja::where('id_program_kerja', $idProgram)
            ->whereNotIn('id', $submittedIds)
            ->delete();

        // 3. Loop through items to Update existing or Create new
        foreach ($items as $item) {
            UpdateAnggaranProgramKerja::updateOrCreate(
                // Search Criteria:
                // If 'id' exists in the array, it updates that specific row.
                // If 'id' is null (new item), it creates a new row.
                [
                    'id' => $item['id'] ?? null,
                ],
                // Data to set:
                [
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
                    'status_anggaran' => $item['status_anggaran'] ?? 1,
                ]
            );
        }

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->action(
                fn (UpdateAnggaranProgramKerja $record) => UpdateAnggaranProgramKerja::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
    }
}
