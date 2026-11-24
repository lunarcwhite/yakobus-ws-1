<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\ProgramKerja;
use App\Traits\HandlesDraftAction;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateAnggaranProgramKerja extends CreateRecord
{
    use HandlesDraftAction;

    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected static ?string $title = 'Buat budget project';

    // 1. Deklarasikan properti untuk menampung ID
    protected ?int $idProgramKerja = null;

    protected function handleRecordCreation(array $data): Model
    {
        // dd($data);
        return DB::transaction(function () use ($data) {
            // 2. Simpan ID ke properti class agar bisa diakses di luar method ini
            $this->idProgramKerja = $data['id_program_kerja'];

            $idProgram = $this->idProgramKerja;
            $events = $data['tanggalPelaksanaanKegiatan'] ?? [];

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
                            $rawHarga = $budgetLine['harga_satuan'] ?? 0;
                            $cleanHarga = is_string($rawHarga) ? (float) str_replace(',', '', $rawHarga) : (float) $rawHarga;
                            $q1 = (float) ($budgetLine['q1_kuantitas'] ?? 1);
                            $q2 = (float) ($budgetLine['q2_frekuensi'] ?? 1);
                            $q3 = (float) ($budgetLine['q3_volume'] ?? 1);

                            AnggaranProgramKerja::create([
                                'id_program_kerja'                => $idProgram,
                                'id_item_anggaran'                => $idItemAnggaran,
                                'id_sumber_dana'                  => $idSumberDana,
                                'id_tanggal_pelaksanaan_kegiatan' => $idEvent,
                                'keterangan'                      => $budgetLine['keterangan'] ?? null,
                                'q1_kuantitas'                    => $q1,
                                'id_satuan_kuantitas'             => $budgetLine['id_satuan_kuantitas'] ?? null,
                                'q2_frekuensi'                    => $q2,
                                'id_satuan_frekuensi'             => $budgetLine['id_satuan_frekuensi'] ?? null,
                                'q3_volume'                       => $q3,
                                'id_satuan_volume'                => $budgetLine['id_satuan_volume'] ?? null,
                                'harga_satuan'                    => $cleanHarga,
                                'total_budget_line'               => $q1 * $q2 * $q3 * $cleanHarga,
                                'input_phase'                     => 'Planning',
                            ]);
                        }
                    }
                }
            }

            return AnggaranProgramKerja::where('id_program_kerja', $idProgram)->first() ?? new AnggaranProgramKerja;
        });
    }

    protected function afterCreate(): void
    {
        $idProgramKerja = $this->idProgramKerja;

        $project = ProgramKerja::where('id', $idProgramKerja)->first();

        if ($project['max_anggaran'] != 0 && $project->anggaranProgramKerja->sum('total_budget_line') > $project['max_anggaran']) {
            Notification::make()->warning()->title('Budget project yang anda buat melebihi budget maximum yang ditentukan ' . FormatAngkaJadiMataUang::rupiah($project['max_anggaran']))->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        return ProgramKerjaResource::getUrl('view', ['record' => $this->idProgramKerja, 'tab' => "Budget"]);
    }
}
