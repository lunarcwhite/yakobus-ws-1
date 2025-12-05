<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarKebutuhan;
use App\Models\AnggaranProgramKerja;
use Pest\Matchers\Any;
use PhpParser\Node\Stmt\TryCatch;

class CreateDaftarKebutuhan extends CreateRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;
    protected ?int $programKerjaId = null;

    protected function handleRecordCreation(array $data): Model
    {
        // dd($data);
        $this->programKerjaId = $data['id_program_kerja'];
        $programKerjaId = $data['id_program_kerja'];

        foreach ($data['itemAnggaran'] ?? [] as $item) {

            $idItemAnggaran = $item['id_item_anggaran'] ?? null;
            $dataIdAnggaran = null;
            if ($idItemAnggaran != null) {
                $AnggaranProgramKerja = AnggaranProgramKerja::where('id', $item['id_item_anggaran'])->first();
                $dataIdAnggaran = $AnggaranProgramKerja->id_item_anggaran;
            }

            foreach ($item['daftarKebutuhan'] ?? [] as $kebutuhan) {
                try {
                    DaftarKebutuhan::create([
                        'id_program_kerja'         => $programKerjaId,
                        'id_anggaran_program_kerja' => $idItemAnggaran,
                        'id_item_anggaran'         => $dataIdAnggaran,
                        'kebutuhan'                => $kebutuhan['kebutuhan'],
                        'jumlah'                   => $kebutuhan['jumlah'],
                        'id_satuan_kuantitas'      => $kebutuhan['id_satuan_kuantitas'],
                        'keterangan'               => $kebutuhan['keterangan'] ?? null,
                        'id_penyedia_kebutuhan'    => $kebutuhan['id_penyedia_kebutuhan'],
                        'id_klasifikasi_kebutuhan' => $kebutuhan['id_klasifikasi_kebutuhan'],
                        'tanggal_mulai_dibutuhkan' => $kebutuhan['tanggal_mulai_dibutuhkan'],
                        'tanggal_selesai_dibutuhkan' => $kebutuhan['tanggal_selesai_dibutuhkan'],
                        'kategori'                 => $kebutuhan['kategori'],
                        'aktivitas'                => $kebutuhan['aktivitas'] ?? null,
                        'kelompok'                 => $kebutuhan['kelompok'] ?? null,
                    ]);
                } catch (\Throwable $th) {
                    dd($th->getMessage());
                }
            }
        }

        return new DaftarKebutuhan;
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
