<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Models\DaftarMateri;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use App\Filament\Resources\DaftarMateris\Schemas\DaftarMateriForm;
use App\Traits\HandlesDraftAction;
use Filament\Actions\Action;
use Filament\Schemas\Schema;

class CreateDaftarMateri extends CreateRecord
{
    use HandlesDraftAction;

    protected static string $resource = DaftarMateriResource::class;

    protected ?int $programKerjaId = null;

    public function form(Schema $schema): Schema
    {
        return DaftarMateriForm::configureCreate($schema);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($data) {
            $programKerjaId = $data['id_program_kerja'] ?? null;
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
            return $lastCreated ?? new DaftarMateri();
        });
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(function () {
                    $previousUrl = url()->previous();

                    if ($previousUrl === url()->current() || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
        ];
    }
}
