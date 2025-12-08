<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAnggaranProgramKerja extends EditRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {

        $idProgram = $this->record->id_program_kerja;

        $data['items'] = AnggaranProgramKerja::where('id_program_kerja', $idProgram)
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

        // 1. Identify IDs coming from the form
        // We filter out nulls because new items won't have an ID yet.
        $submittedIds = collect($items)
            ->pluck('id')
            ->filter()
            ->toArray();

        // 2. Delete items that exist in DB but were REMOVED from the form
        // We explicitly scope by 'id_program_kerja' to avoid deleting other programs' data
        AnggaranProgramKerja::where('id_program_kerja', $idProgram)
            ->whereNotIn('id', $submittedIds)
            ->delete();

        // 3. Upsert (Update existing or Create new)
        foreach ($items as $item) {
            AnggaranProgramKerja::updateOrCreate(
                // Search Criteria: If ID exists, find it. If ID is null, this triggers a Create.
                [
                    'id' => $item['id'] ?? null,
                ],
                // Values to Update or Insert
                [
                    'id_program_kerja' => $idProgram,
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
            ViewAction::make(),
            DeleteAction::make()->action(
                fn (AnggaranProgramKerja $record) => AnggaranProgramKerja::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
    }
}
