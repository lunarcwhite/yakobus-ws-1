<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\ProgramKerja;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditAnggaranProgramKerja extends EditRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected static ?string $title = 'Edit budget project';

    protected ?int $idProgramKerja = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $idProgram = $data['id_program_kerja'];
        // Ambil seluruh baris anggaran
        $anggaranRows = AnggaranProgramKerja::where('id_program_kerja', $idProgram)
            ->with([
                'itemAnggaran',
                'itemAnggaran.kategoriItemAnggaran',
                'tanggalPelaksanaanKegiatan',
                'satuanKuantitas',
                'satuanFrekuensi',
                'satuanVolume',
                'sumberDana'
            ])
            ->get();

        $formattedEvents = [];

        // 1. Kelompokkan berdasarkan Event
        $groupedByEvent = $anggaranRows->groupBy('id_tanggal_pelaksanaan_kegiatan');

        foreach ($groupedByEvent as $eventId => $rowsInEvent) {

            $budgetCategory = [];

            // 2. Kelompokkan berdasarkan kategori item anggaran
            $groupedByCategory = $rowsInEvent->groupBy(
                fn($row) => $row->itemAnggaran?->kategoriItemAnggaran?->id
            );

            foreach ($groupedByCategory as $categoryId => $rowsInCategory) {

                $items = [];

                // 3. Kelompokkan berdasarkan item anggaran
                $groupedByItem = $rowsInCategory->groupBy('id_item_anggaran');

                foreach ($groupedByItem as $itemId => $rowsInItem) {
                    $idSumberDana = $rowsInItem[0]['id_sumber_dana'];
                    $budgetLines = [];

                    // 4. Setiap row = 1 budget line
                    foreach ($rowsInItem as $row) {
                        $budgetLines[] = [
                            'id' => $row->id,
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
                        'id_sumber_dana' => $idSumberDana,
                        'budgetLine' => $budgetLines,
                    ];
                }

                $budgetCategory[] = [
                    'id_kategori_item_anggaran' => $categoryId,
                    'items' => $items,
                ];
            }

            $formattedEvents[] = [
                'id_tanggal_pelaksanaan_kegiatan' => $eventId,
                'budgetCategory' => $budgetCategory,
            ];
        }

        // Assign ke form state
        $data['tanggalPelaksanaanKegiatan'] = $formattedEvents;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $idProgram = $data['id_program_kerja'];
            $events = $data['tanggalPelaksanaanKegiatan'] ?? [];
            // $keptIds = []; // Tempat menyimpan ID yang masih ada di form

            // Hapus baris di database yang ID-nya tidak ada dalam list keptIds
            // (Berarti user menghapus baris tersebut di form repeater)
            AnggaranProgramKerja::where('id_program_kerja', $idProgram)
                // ->whereNotIn('id', $keptIds)
                ->delete();


            foreach ($events as $event) {
                $idEvent = $event['id_tanggal_pelaksanaan_kegiatan'] ?? null;
                $budgetCategories = $event['budgetCategory'] ?? [];
                foreach ($budgetCategories as $budgetCategory) {
                    $items = $budgetCategory['items'] ?? [];
                    foreach ($items as $item) {
                        $idItemAnggaran = $item['id_item_anggaran'] ?? null;
                        $idSumberDana = $item['id_sumber_dana'] ?? null;

                        $budgetLines = $item['budgetLine'] ?? [];

                        foreach ($budgetLines as $budgetLine) {
                            AnggaranProgramKerja::create(
                                [
                                    'id_item_anggaran' => $idItemAnggaran,
                                    'id_sumber_dana'      => $idSumberDana,
                                    'id_tanggal_pelaksanaan_kegiatan' => $idEvent,
                                    'id_program_kerja' => $idProgram,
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

                            // $keptIds[] = $existingRecord->id;
                        }
                    }
                }
            }

            return $record;
        });
    }

    protected function afterSave(): void
    {
        $idProgramKerja = $this->data['id_program_kerja'];

        $project = ProgramKerja::where('id', $idProgramKerja)->first();

        if ($project['max_anggaran'] != 0 && $project->anggaranProgramKerja->sum('total_budget_line') > $project['max_anggaran']) {
            Notification::make()->warning()->title('Budget project yang anda buat melebihi budget maximum yang ditentukan ' . FormatAngkaJadiMataUang::rupiah($project['max_anggaran']))->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->url(fn(AnggaranProgramKerja $record) => $record->programKerja?->getAnggaranUrl())
                ->visible(fn(AnggaranProgramKerja $record) => $record->programKerja !== null),
            DeleteAction::make()->action(
                fn(AnggaranProgramKerja $record) => AnggaranProgramKerja::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
    }
}
