<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditAnggaranProgramKerja extends EditRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected static ?string $title = 'Edit budget project';

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $idProgram = $this->record->id_program_kerja;

        // Pastikan relasi diload dengan lengkap untuk menghindari N+1 query
        $allAnggaran = AnggaranProgramKerja::where('id_program_kerja', $idProgram)
            ->with(['itemAnggaran.kategoriItemAnggaran'])
            ->get();

        $data['items'] = $allAnggaran->groupBy('id_item_anggaran')
            ->map(function ($itemsByGroup, $idItemAnggaran) {
                // AMBIL ITEM PERTAMA dari grup untuk mendapatkan data kategori
                $firstItem = $itemsByGroup->first();

                return [
                    // Akses relasi melalui $firstItem
                    'id_kategori_item_anggaran' => $firstItem->itemAnggaran?->kategori_item_anggaran_id,
                    'id_item_anggaran' => $idItemAnggaran,

                    'budgetLine' => $itemsByGroup->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'keterangan' => $item->keterangan,
                            'q1_kuantitas' => $item->q1_kuantitas,
                            'id_satuan_kuantitas' => $item->id_satuan_kuantitas,
                            'q2_frekuensi' => $item->q2_frekuensi,
                            'id_satuan_frekuensi' => $item->id_satuan_frekuensi,
                            'q3_volume' => $item->q3_volume,
                            'id_satuan_volume' => $item->id_satuan_volume,
                            'harga_satuan' => $item->harga_satuan,
                        ];
                    })->toArray(),
                ];
            })
            ->values() // Sangat disarankan untuk tetap diaktifkan agar index array berurutan (0,1,2...)
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            // Ambil ID Program dari data hasil dd (id_program_kerja => 3)
            $idProgram = $data['id_program_kerja'];
            $items = $data['items'] ?? [];

            $allSubmittedIds = [];
            $recordsToUpsert = [];

            // 1. Iterasi sesuai hasil dd
            foreach ($items as $itemGroup) {
                $idItemAnggaran = $itemGroup['id_item_anggaran'] ?? null;

                // Masuk ke budgetLine (array didalam items)
                foreach ($itemGroup['budgetLine'] ?? [] as $line) {

                    // Ambil ID jika ada (seperti id: 3, 6, 4, 5 di dd Anda)
                    if (!empty($line['id'])) {
                        $allSubmittedIds[] = $line['id'];
                    }

                    $recordsToUpsert[] = [
                        'id' => $line['id'] ?? null,
                        'id_program_kerja' => $idProgram,
                        'id_item_anggaran' => $idItemAnggaran,
                        'keterangan' => $line['keterangan'] ?? null,
                        'q1_kuantitas' => $line['q1_kuantitas'] ?? 0,
                        'id_satuan_kuantitas' => $line['id_satuan_kuantitas'] ?? null,
                        'q2_frekuensi' => $line['q2_frekuensi'] ?? 1,
                        'id_satuan_frekuensi' => $line['id_satuan_frekuensi'] ?? null,
                        'q3_volume' => $line['q3_volume'] ?? 1,
                        'id_satuan_volume' => $line['id_satuan_volume'] ?? null,
                        'harga_satuan' => $line['harga_satuan'] ?? 0,
                        'updated_at' => now(),
                    ];
                }
            }

            // 2. Hapus data di database yang TIDAK ADA di array dd (karena sudah dihapus user di form)
            AnggaranProgramKerja::where('id_program_kerja', $idProgram)
                ->whereNotIn('id', $allSubmittedIds)
                ->delete();

            // 3. Simpan atau Update baris per baris
            foreach ($recordsToUpsert as $recordData) {
                $id = $recordData['id'];

                // Jika ID null, Eloquent akan melakukan INSERT. Jika ada, akan melakukan UPDATE.
                AnggaranProgramKerja::updateOrCreate(
                    ['id' => $id],
                    collect($recordData)->except('id')->toArray()
                );
            }

            return $record;
        });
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
                fn(AnggaranProgramKerja $record) => AnggaranProgramKerja::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
    }
}
