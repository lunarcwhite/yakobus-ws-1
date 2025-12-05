<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;
use App\Models\AnggaranProgramKerja;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\DaftarKebutuhan;
use Illuminate\Database\Eloquent\Model;

class EditDaftarKebutuhan extends EditRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $programKerjaId = $data['id_program_kerja'] ?? null;

        // Ambil semua kebutuhan milik program kerja ini
        $daftarKebutuhan = DaftarKebutuhan::where('id_program_kerja', $programKerjaId)->get();

        // Group berdasarkan id_item_anggaran
        $grouped = $daftarKebutuhan->groupBy('id_anggaran_program_kerja');

        // Ubah ke struktur untuk repeater
        $data['itemAnggaran'] = $grouped->map(function ($items, $idItemAnggaran) {

            return [
                'id_item_anggaran' => $idItemAnggaran,

                // ISI nested daftarKebutuhan
                'daftarKebutuhan' => $items->map(function ($item) {

                    return [
                        'kebutuhan'                 => $item->kebutuhan,
                        'jumlah'                    => $item->jumlah,
                        'id_satuan_kuantitas'       => $item->id_satuan_kuantitas,
                        'keterangan'                => $item->keterangan,
                        'id_penyedia_kebutuhan'     => $item->id_penyedia_kebutuhan,
                        'id_klasifikasi_kebutuhan'  => $item->id_klasifikasi_kebutuhan,
                        'tanggal_mulai_dibutuhkan'  => $item->tanggal_mulai_dibutuhkan,
                        'tanggal_selesai_dibutuhkan' => $item->tanggal_selesai_dibutuhkan,
                        'kategori'                  => $item->kategori,
                        'aktivitas'                 => $item->aktivitas,
                        'kelompok'                  => $item->kelompok,
                    ];
                })->toArray()
            ];
        })->values()->toArray();

        return $data;
    }


    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];
        $programKerjaId = $data['id_program_kerja'];

        // 🔥 Hapus semua daftar kebutuhan lama milik program kerja ini
        DaftarKebutuhan::where('id_program_kerja', $programKerjaId)->delete();

        // 🔥 Loop itemAnggaran
        foreach ($data['itemAnggaran'] ?? [] as $item) {

            $idItemAnggaran = $item['id_item_anggaran'] ?? null;

            // Jika tidak ada id_item_anggaran, null kan
            $dataIdAnggaran = null;
            if ($idItemAnggaran != null) {
                $AnggaranProgramKerja = AnggaranProgramKerja::where('id', $item['id_item_anggaran'])->first();
                $dataIdAnggaran = $AnggaranProgramKerja->id_item_anggaran;
            }

            // 🔥 Loop daftarKebutuhan nested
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

        return $record;
    }


    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()->action(
                fn(DaftarKebutuhan $record) => DaftarKebutuhan::where('id_program_kerja', $record->id_program_kerja)->delete()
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
