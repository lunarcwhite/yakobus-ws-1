<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use App\Models\PanitiaProgramKerja;
use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;
use App\Filament\Resources\PanitiaProgramKerjas\Schemas\PanitiaProgramKerjaForm;
use App\Traits\HandlesDraftAction;
use Filament\Schemas\Schema;

class CreatePanitiaProgramKerja extends CreateRecord
{
    use HandlesDraftAction;

    public $idTanggalPelaksanaanKegiatan;

    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected static ?string $title = 'Buat Panitia Event Project';

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $this->idTanggalPelaksanaanKegiatan = $data['id_tanggal_pelaksanaan_kegiatan'];

        return DB::transaction(function () use ($data) {
            $lastPanitia = new PanitiaProgramKerja();

            // Langsung iterasi ke panitia karena tidak ada wrapper 'tanggalPelaksanaanKegiatan' di array $data
            foreach ($data['panitiaProgramKerja'] ?? [] as $item) {

                // 1. Simpan Parent: Panitia
                $panitia = PanitiaProgramKerja::create([
                    'id_program_kerja'                => $data['id_program_kerja'],
                    'id_tanggal_pelaksanaan_kegiatan' => $this->idTanggalPelaksanaanKegiatan,
                    'id_peran_panitia'                => $item['id_peran_panitia'] ?? null,
                ]);

                // 2. Simpan Child: Aktor
                if (!empty($item['aktorPanitiaProgramKerja'])) {
                    $panitia->aktorPanitiaProgramKerja()->createMany(
                        array_map(fn($aktor) => [
                            'id_employee' => $aktor['id_employee'] ?? null,
                        ], $item['aktorPanitiaProgramKerja'])
                    );
                }

                // 3. Simpan Child: Tugas
                if (!empty($item['tugasPanitiaProgramKerja'])) {
                    $panitia->tugasPanitiaProgramKerja()->createMany(
                        array_map(fn($tugas) => [
                            'tugas' => $tugas['tugas'] ?? null,
                        ], $item['tugasPanitiaProgramKerja'])
                    );
                }

                $lastPanitia = $panitia;
            }

            return $lastPanitia;
        });
    }
    protected function getRedirectUrl(): string
    {
        if ($this->idTanggalPelaksanaanKegiatan) {
            return route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.view', [
                'record' => $this->idTanggalPelaksanaanKegiatan
            ]);
        }

        return $this->getResource()::getUrl('view');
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
                        return route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.view', [
                            'record' => $this->idTanggalPelaksanaanKegiatan
                        ]);
                    }

                    return $previousUrl;
                }),
        ];
    }
}
