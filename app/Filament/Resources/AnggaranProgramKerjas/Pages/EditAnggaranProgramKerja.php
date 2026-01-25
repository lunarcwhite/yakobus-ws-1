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
        $idProgram = $data['id_program_kerja'];

        // 1. Ambil semua baris anggaran untuk program ini
        $anggaranRows = AnggaranProgramKerja::where('id_program_kerja', $idProgram)
            ->with([
                'itemAnggaran',
                'tanggalPelaksanaanKegiatan',
                'programKerja',
                'satuanKuantitas',
                'satuanFrekuensi',
                'satuanVolume',
            ])
            ->get();

        $formattedEvents = [];

        // 2. Kelompokkan berdasarkan id_tanggal_pelaksanaan_kegiatan (Event)
        $groupedByEvent = $anggaranRows->groupBy('id_tanggal_pelaksanaan_kegiatan');

        foreach ($groupedByEvent as $eventId => $rowsInEvent) {
            $items = [];

            // 3. Di dalam event, kelompokkan lagi berdasarkan id_item_anggaran
            $groupedByItem = $rowsInEvent->groupBy('id_item_anggaran');

            foreach ($groupedByItem as $itemId => $rowsInItem) {
                $budgetLines = [];

                // 4. Masukkan baris-baris budget ke dalam budgetLine
                foreach ($rowsInItem as $row) {
                    $budgetLines[] = [
                        'id' => $row->id, // Penting jika menggunakan metode updateOrCreate
                        'harga_satuan' => $row->harga_satuan,
                        'keterangan' => $row->keterangan,
                        'q1_kuantitas' => $row->q1_kuantitas,
                        'id_satuan_kuantitas' => $row->id_satuan_kuantitas,
                        'q2_frekuensi' => $row->q2_frekuensi,
                        'id_satuan_frekuensi' => $row->id_satuan_frekuensi,
                        'q3_volume' => $row->q3_volume,
                        'id_satuan_volume' => $row->id_satuan_volume,
                    ];
                }

                $items[] = [
                    'id_item_anggaran' => $itemId,
                    'budgetLine' => $budgetLines,
                ];
            }

            $formattedEvents[] = [
                'id_tanggal_pelaksanaan_kegiatan' => $eventId,
                'items' => $items,
            ];
        }

        // 5. Masukkan kembali ke dalam key yang dikenali oleh Repeater di form
        $data['tanggalPelaksanaanKegiatan'] = $formattedEvents;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $idProgram = $data['id_program_kerja'];
            $events = $data['tanggalPelaksanaanKegiatan'] ?? [];

            $keptIds = []; // Tempat menyimpan ID yang masih ada di form

            foreach ($events as $event) {
                $idEvent = $event['id_tanggal_pelaksanaan_kegiatan'] ?? null;
                $items = $event['items'] ?? [];

                foreach ($items as $item) {
                    $idItemAnggaran = $item['id_item_anggaran'] ?? null;
                    $budgetLines = $item['budgetLine'] ?? [];

                    foreach ($budgetLines as $budgetLine) {
                        // Cari apakah baris ini sudah ada di database sebelumnya
                        // Kita asumsikan ada kolom 'id' di tabel AnggaranProgramKerja
                        $existingRecord = AnggaranProgramKerja::updateOrCreate(
                            [
                                // Kriteria pencarian (kombinasi unik atau pakai ID jika ada di state)
                                'id' => $budgetLine['id'] ?? null,
                            ],
                            [
                                'id_program_kerja'                => $idProgram,
                                'id_item_anggaran'                => $idItemAnggaran,
                                'id_tanggal_pelaksanaan_kegiatan' => $idEvent,
                                'keterangan'                      => $budgetLine['keterangan'] ?? null,
                                'q1_kuantitas'                    => $budgetLine['q1_kuantitas'] ?? 0,
                                'id_satuan_kuantitas'             => $budgetLine['id_satuan_kuantitas'] ?? null,
                                'q2_frekuensi'                    => $budgetLine['q2_frekuensi'] ?? 1,
                                'id_satuan_frekuensi'             => $budgetLine['id_satuan_frekuensi'] ?? null,
                                'q3_volume'                       => $budgetLine['q3_volume'] ?? 1,
                                'id_satuan_volume'                => $budgetLine['id_satuan_volume'] ?? null,
                                'harga_satuan'                    => $budgetLine['harga_satuan'] ?? 0,
                            ]
                        );

                        $keptIds[] = $existingRecord->id;
                    }
                }
            }

            // Hapus baris di database yang ID-nya tidak ada dalam list keptIds
            // (Berarti user menghapus baris tersebut di form repeater)
            AnggaranProgramKerja::where('id_program_kerja', $idProgram)
                ->whereNotIn('id', $keptIds)
                ->delete();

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
