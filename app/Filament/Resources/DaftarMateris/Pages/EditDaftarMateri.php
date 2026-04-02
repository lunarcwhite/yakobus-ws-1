<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use App\Models\DaftarMateri;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\DB;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\DaftarMateris\DaftarMateriResource;

class EditDaftarMateri extends EditRecord
{
    protected static string $resource = DaftarMateriResource::class;

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $idProgramKerja = $this->record->id_program_kerja;
        $this->programKerjaId = $idProgramKerja;

        // Ambil data beserta relasinya agar efisien
        $materis = DaftarMateri::with('tujuanMateri', 'outputOutcome')
            ->where('id_program_kerja', $idProgramKerja)
            ->get();

        // Mapping sesuai struktur form: Tanggal -> Output -> Materi -> Tujuan
        $data['tanggalPelaksanaanKegiatan'] = $materis
            // 1. Kelompokkan berdasarkan id_tanggal_pelaksanaan_kegiatan
            ->groupBy('id_tanggal_pelaksanaan_kegiatan')
            ->map(function ($itemsByTanggal, $idTanggal) {
                return [
                    'id_tanggal_pelaksanaan_kegiatan' => $idTanggal,

                    // 2. Di dalam setiap tanggal, kelompokkan berdasarkan id_output_outcome
                    'outputKunci' => $itemsByTanggal->groupBy('id_output_outcome')
                        ->map(function ($itemsByOutput, $idOutput) {
                            return [
                                'id_output_outcome' => $idOutput,

                                // 3. Mapping data daftar materi
                                'daftarMateri' => $itemsByOutput->map(function ($itemMateri) {
                                    return [
                                        'id'     => $itemMateri->id, // Penting untuk Filament agar tidak membuat record ganda saat update
                                        'materi' => $itemMateri->materi,

                                        // 4. Mapping data tujuanMateri (relasi)
                                        // Gunakan koleksi relasi yang sudah diload
                                        'tujuanMateri' => $itemMateri->tujuanMateri->map(function ($tujuan) {
                                            return [
                                                'id'        => $tujuan->id, // Penting untuk tracking update
                                                'tujuan'    => $tujuan->tujuan,
                                                'karakter'  => $tujuan->karakter,
                                                'indikator' => $tujuan->indikator,
                                            ];
                                        })->toArray(),
                                    ];
                                })->toArray(),
                            ];
                        })->values()->toArray(),
                ];
            })->values()->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($data) {
            $programKerjaId = $data['id_program_kerja'] ?? null;
            DaftarMateri::where('id_program_kerja', $programKerjaId)->delete();
            $lastCreated = null;

            // Level 1: Iterasi Tanggal Pelaksanaan
            foreach ($data['tanggalPelaksanaanKegiatan'] ?? [] as $tglPelaksanaan) {

                // Level 2: Iterasi Output Kunci
                foreach ($tglPelaksanaan['outputKunci'] ?? [] as $output) {
                    $idOutputOutcome = $output['id_output_outcome'] ?? null;

                    // Level 3: Iterasi Daftar Materi
                    foreach ($output['daftarMateri'] ?? [] as $itemMateri) {

                        // Simpan DaftarMateri satu per satu agar kita dapat ID-nya untuk tujuanMateri
                        $materi = DaftarMateri::create([
                            'id_program_kerja'  => $programKerjaId,
                            'id_output_outcome' => $idOutputOutcome,
                            'id_tanggal_pelaksanaan_kegiatan' => $tglPelaksanaan['id_tanggal_pelaksanaan_kegiatan'],
                            'materi'            => $itemMateri['materi'] ?? null,
                        ]);

                        // Level 4: Simpan Tujuan Materi (jika ada relasi)
                        if (!empty($itemMateri['tujuanMateri'])) {
                            foreach ($itemMateri['tujuanMateri'] as $tujuan) {
                                // Asumsi relasi di model DaftarMateri bernama 'tujuanMateri'
                                // Jika belum ada relasi, sesuaikan dengan DB::table atau model terkait
                                $materi->tujuanMateri()->create([
                                    'tujuan'    => $tujuan['tujuan'] ?? null,
                                    'karakter'  => $tujuan['karakter'] ?? null,
                                    'indikator' => $tujuan['indikator'] ?? null,
                                ]);
                            }
                        }

                        $lastCreated = $materi;
                    }
                }
            }

            // Return model terakhir agar Filament tidak error
            return $record ?? $lastCreated;
        });
    }
    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(
                    fn() => url()->previous() === url()->current()
                        ? static::getResource()::getUrl('index')
                        : url()->previous()
                ),

        ];
    }

    protected function getRedirectUrl(): string
    {
        if ($this->programKerjaId) {
            return route('filament.admin.resources.program-kerjas.perencanaan', [
                'record' => $this->programKerjaId
            ]);
        }

        return $this->getResource()::getUrl('index');
    }
}
