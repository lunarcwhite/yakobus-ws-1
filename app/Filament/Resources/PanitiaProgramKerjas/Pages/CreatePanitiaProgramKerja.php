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

    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected static ?string $title = 'Buat Panitia Event Project';

    protected ?int $programKerjaId = null;

    protected static bool $canCreateAnother = false;

    public function form(Schema $schema): Schema
    {
        return PanitiaProgramKerjaForm::configureCreate($schema);
    }

    protected function handleRecordCreation(array $data): Model
    {
        // Ambil ID Program Kerja dari data utama
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($data) {
            $lastPanitia = new PanitiaProgramKerja();

            // Loop level 1: Iterasi tanggal pelaksanaan kegiatan
            foreach ($data['tanggalPelaksanaanKegiatan'] ?? [] as $tglKegiatan) {

                // Ambil ID Tanggal Pelaksanaan (jika dibutuhkan untuk relasi)
                $idTanggalPelaksanaan = $tglKegiatan['id_tanggal_pelaksanaan_kegiatan'] ?? null;

                // Loop level 2: Iterasi panitia di dalam tanggal tersebut
                foreach ($tglKegiatan['panitiaProgramKerja'] ?? [] as $item) {

                    // 1. Simpan Parent: Panitia
                    // Pastikan kolom 'id_tanggal_pelaksanaan_kegiatan' ada di tabel panitia_program_kerjas jika ingin direlasikan
                    $panitia = PanitiaProgramKerja::create([
                        'id_program_kerja' => $this->programKerjaId,
                        'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                        'id_tanggal_pelaksanaan_kegiatan' => $idTanggalPelaksanaan, // Tambahkan jika perlu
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
            }

            // Filament mewajibkan mengembalikan instance Model. 
            // Jika loop kosong, pastikan mengembalikan model yang valid atau lempar exception.
            return $lastPanitia;
        });
    }
    protected function getRedirectUrl(): string
    {
        if ($this->programKerjaId) {
            return route('filament.admin.resources.program-kerjas.perencanaan', [
                'record' => $this->programKerjaId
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
                        return route('filament.admin.resources.program-kerjas.perencanaan', [
                            'record' => $this->programKerjaId
                        ]);
                    }

                    return $previousUrl;
                }),
        ];
    }
}
