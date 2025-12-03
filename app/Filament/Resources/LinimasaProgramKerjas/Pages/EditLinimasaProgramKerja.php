<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Pages;

use App\Filament\Resources\LinimasaProgramKerjas\LinimasaProgramKerjaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\LinimasaProgramKerja;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditLinimasaProgramKerja extends EditRecord
{
    protected static string $resource = LinimasaProgramKerjaResource::class;

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Ambil record LinimasaProgramKerja dengan relasi lengkap
        $record = LinimasaProgramKerja::with([
            'aktivitasKunci.faseProgramKerja.programKerja',
        ])->find($data['id']);

        if (!$record) {
            return $data;
        }

        // 1️⃣ Isi ID Program Kerja
        $data['id_program_kerja'] = $record->aktivitasKunci?->faseProgramKerja?->programKerja?->id;

        // 2️⃣ Ambil semua linimasa terkait program kerja
        $allLinimasa = LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($data) {
            $q->where('id_program_kerja', $data['id_program_kerja']);
        })->get();

        // 3️⃣ GroupBy id_aktivitas_kunci
        $data['linimasaProgramKerja'] = $allLinimasa
            ->groupBy('id_aktivitas_kunci')
            ->map(function ($group, $aktivitasKunciId) {
                return [
                    'id_aktivitas_kunci' => $aktivitasKunciId,
                    'daftarKegiatan' => $group->map(function ($item) {
                        return [
                            'kegiatan' => $item->kegiatan,
                            'id_employee' => $item->id_employee,
                            'rencana_mulai' => $item->rencana_mulai,
                            'rencana_selesai' => $item->rencana_selesai,
                        ];
                    })->toArray(),
                ];
            })
            ->values() // agar index array rapi 0,1,2...
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        $programKerjaId = $data['id_program_kerja'];
        $linimasaInput = $data['linimasaProgramKerja'] ?? [];

        DB::transaction(function () use ($programKerjaId, $linimasaInput) {

            // 1️⃣ Hapus semua linimasa lama terkait program kerja ini
            LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($programKerjaId) {
                $q->where('id_program_kerja', $programKerjaId);
            })->delete();

            // 2️⃣ Insert ulang semua data dari form
            foreach ($linimasaInput as $item) {
                $idAktivitas = $item['id_aktivitas_kunci'];
                $daftarKegiatan = $item['daftarKegiatan'] ?? [];

                foreach ($daftarKegiatan as $kegiatan) {
                    $kegiatan['id_aktivitas_kunci'] = $idAktivitas;
                    LinimasaProgramKerja::create($kegiatan);
                }
            }
        });

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->action(function () {

                    $record = $this->record;

                    // Ambil ID program kerja melalui relasi
                    $programKerjaId = $record->aktivitasKunci
                        ?->faseProgramKerja
                        ?->programKerja
                        ?->id;

                    if (!$programKerjaId) {
                        $record->delete();
                        return;
                    }

                    // Hapus semua linimasa di program kerja tersebut
                    LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($programKerjaId) {
                        $q->where('id_program_kerja', $programKerjaId);
                    })->delete();
                })
                ->successNotificationTitle('Semua linimasa program kerja berhasil dihapus'),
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
