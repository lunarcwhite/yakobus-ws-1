<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use Filament\Actions\Action;
use App\Models\DaftarKebutuhan;
use Illuminate\Support\Facades\DB;
use App\Models\AnggaranProgramKerja;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;

class CreateDaftarKebutuhan extends CreateRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;

    protected ?int $programKerjaId = null;

    protected function handleRecordCreation(array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($data) {
            $lastCreated = null;

            foreach ($data['itemAnggaran'] ?? [] as $item) {
                $idAnggaranPK = $item['id_item_anggaran'] ?? null;
                $idItemAnggaran = null;

                // Ambil data anggaran sekali saja untuk mendapatkan id_item_anggaran
                if ($idAnggaranPK) {
                    $anggaran = AnggaranProgramKerja::find($idAnggaranPK);
                    $idItemAnggaran = $anggaran?->id_item_anggaran;
                }

                foreach ($item['daftarKebutuhan'] ?? [] as $kebutuhan) {
                    $lastCreated = DaftarKebutuhan::create([
                        'id_program_kerja'           => $this->programKerjaId,
                        'id_anggaran_program_kerja'  => $idAnggaranPK,
                        'id_item_anggaran'           => $idItemAnggaran,
                        'kebutuhan'                  => $kebutuhan['kebutuhan'],
                        'jumlah'                     => $kebutuhan['jumlah'],
                        'id_satuan_kuantitas'        => $kebutuhan['id_satuan_kuantitas'],
                        'keterangan'                 => $kebutuhan['keterangan'] ?? null,
                        'id_penyedia_kebutuhan'      => $kebutuhan['id_penyedia_kebutuhan'],
                        'id_klasifikasi_kebutuhan'   => $kebutuhan['id_klasifikasi_kebutuhan'],
                        'tanggal_mulai_dibutuhkan'   => $kebutuhan['tanggal_mulai_dibutuhkan'],
                        'tanggal_selesai_dibutuhkan' => $kebutuhan['tanggal_selesai_dibutuhkan'],
                        'kategori'                   => $kebutuhan['kategori'],
                        'aktivitas'                  => $kebutuhan['aktivitas'] ?? null,
                        'kelompok'                   => $kebutuhan['kelompok'] ?? null,
                    ]);
                }
            }

            return $lastCreated ?? new DaftarKebutuhan();
        });
    }

    protected function getRedirectUrl(): string
    {
        if ($this->programKerjaId) {
            return route('filament.admin.resources.perencanaan-program-kerjas.view', [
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
                ->url(
                    fn() => url()->previous() === url()->current()
                        ? static::getResource()::getUrl('index')
                        : url()->previous()
                ),
        ];
    }
}
