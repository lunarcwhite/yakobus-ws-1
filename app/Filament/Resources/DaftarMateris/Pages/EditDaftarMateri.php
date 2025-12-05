<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\DaftarMateri;
use Illuminate\Database\Eloquent\Model;

class EditDaftarMateri extends EditRecord
{
    protected static string $resource = DaftarMateriResource::class;

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $id_program_kerja = $this->record->id_program_kerja;

        // Ambil semua materi milik program kerja ini
        $daftarMateri = DaftarMateri::where('id_program_kerja', $id_program_kerja)->get();

        // Group berdasarkan id_output_outcome
        $grouped = $daftarMateri->groupBy('id_output_outcome');

        $data['outputKunci'] = [];

        foreach ($grouped as $idOutputOutcome => $items) {
            $materiList = [];

            foreach ($items as $value) {
                $materiList[] = [
                    'materi' => $value->materi,
                    'tujuan' => $value->tujuan,
                    'keterangan' => $value->keterangan,
                ];
            }

            $data['outputKunci'][] = [
                'id_output_outcome' => $idOutputOutcome,
                'daftarMateri' => $materiList,
            ];
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $idProgram = $data['id_program_kerja'];

        $this->programKerjaId = $idProgram;

        // Delete old panitia
        try {
            DaftarMateri::where('id_program_kerja', $idProgram)->delete();
        } catch (\Throwable $th) {
            dd($th->getMessage());
        }

        try {
            $outputKunci = $data['outputKunci'] ?? [];
            // dd($outputKunci);
            foreach ($outputKunci as $item) {
                // dd($item);
                foreach ($item['daftarMateri'] as $value) {
                    try {
                        $materi = DaftarMateri::create([
                            'id_output_outcome' => $item['id_output_outcome'] ?? null,
                            'id_program_kerja' => $idProgram,
                            'materi' => $value['materi'] ?? null,
                            'tujuan' => $value['tujuan'] ?? null,
                            'keterangan' => $value['keterangan'] ?? null,
                        ]);
                    } catch (\Throwable $th) {
                        dd($th->getMessage());
                    }
                }
            }
        } catch (\Throwable $th) {
            dd($th->getMessage());
        }

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()->action(fn(DaftarMateri $record) => DaftarMateri::where('id_program_kerja', $record->id_program_kerja)->delete())];
    }

    protected function getRedirectUrl(): string
    {
        // Ambil ID Program Kerja yang disimpan
        $programKerjaId = $this->programKerjaId;

        // Cek jika ID Program Kerja ditemukan
        if ($programKerjaId) {
            // Contoh 1: Redirect ke halaman Index (List) Resource DaftarMateri
            // dengan Query Parameter filter Program Kerja (Paling umum)
            $url = route('filament.admin.resources.perencanaan-program-kerjas.view', ['record' => $programKerjaId]);

            return $url;
        }

        // Default: Jika ID Program Kerja tidak ditemukan, kembali ke halaman Index Resource
        return $this->getResource()::getUrl('index');
    }
}
