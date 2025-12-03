<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\PanitiaProgramKerja;
use Illuminate\Database\Eloquent\Model;

class EditPanitiaProgramKerja extends EditRecord
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $id_program_kerja = $this->record->id_program_kerja;
        // dd($data);
        $data['panitiaProgramKerja'] = PanitiaProgramKerja::where('id_program_kerja', $id_program_kerja)
            ->with('aktorPanitiaProgramKerja')
            ->with('tugasPanitiaProgramKerja')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'id_program_kerja' => $item->id_program_kerja,
                    'id_peran_panitia' => $item->id_peran_panitia,
                    'aktorPanitiaProgramKerja' => $item->aktorPanitiaProgramKerja,
                    'tugasPanitiaProgramKerja' => $item->tugasPanitiaProgramKerja,
                ];
            })
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        $idProgram = $data['id_program_kerja'];
        $panitiaProgramKerja = $data['panitiaProgramKerja'] ?? [];

        // Delete old panitia 
        PanitiaProgramKerja::where('id_program_kerja', $idProgram)->delete();

        //create new data panitia
        foreach ($panitiaProgramKerja as $item) {
            // dd($item['tugasPanitiaProgramKerja']);
            try {
                $panitia = PanitiaProgramKerja::create([
                    'id_program_kerja' => $idProgram,
                    'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                ]);
            } catch (\Throwable $th) {
                dd($th->getMessage());
            }

            foreach ($item['aktorPanitiaProgramKerja'] as $aktor) {
                try {
                    $panitia->aktorPanitiaProgramKerja()->create([
                        'id_employee' => $aktor['id_employee'] ?? null,
                    ]);
                } catch (\Throwable $th) {
                    dd($th->getMessage());
                }
            }

            foreach ($item['tugasPanitiaProgramKerja'] as $tugas) {
                try {
                    $panitia->tugasPanitiaProgramKerja()->create([
                        'tugas' => $tugas['tugas'] ?? null,
                        'tools' => $tugas['tools'] ?? null,
                    ]);
                } catch (\Throwable $th) {
                    dd($th->getMessage());
                }
            }
        }
        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()->action(
                fn (PanitiaProgramKerja $record) => PanitiaProgramKerja::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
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
