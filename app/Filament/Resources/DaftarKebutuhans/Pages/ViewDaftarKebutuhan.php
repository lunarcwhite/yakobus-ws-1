<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;
use App\Models\AnggaranProgramKerja;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarKebutuhan;
use App\Models\ItemAnggaran;

class ViewDaftarKebutuhan extends ViewRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $programKerjaId = $record->id_program_kerja;

        // Ambil semua anggaran program kerja + item + daftar kebutuhan + relasi tambahan
        $anggaran = AnggaranProgramKerja::with([
            'itemAnggaran',
            'daftarKebutuhan.penyediaKebutuhan',
            'daftarKebutuhan.klasifikasiKebutuhan',
            'daftarKebutuhan.satuanKuantitas',
        ])
            ->where('id_program_kerja', $programKerjaId)
            ->get()
            ->map(function ($item) {
                // dd($item);
                return [
                    'id_item_anggaran'     => $item->itemAnggaran?->id,
                    'itemAnggaran'         => [
                        'nama_item_anggaran' => $item->itemAnggaran?->nama_item_anggaran,
                    ],

                    'daftarKebutuhan' => $item->daftarKebutuhan->map(function ($k) {
                        return [
                            'penyediaKebutuhan' => [
                                'penyedia_kebutuhan' => $k->penyediaKebutuhan?->penyedia_kebutuhan,
                            ],
                            'klasifikasiKebutuhan' => [
                                'klasifikasi_kebutuhan' => $k->klasifikasiKebutuhan?->klasifikasi_kebutuhan,
                            ],
                            'satuanKuantitas' => [
                                'satuan_kuantitas' => $k->satuanKuantitas?->satuan_kuantitas,
                            ],
                            'tanggal_mulai_dibutuhkan'   => $k->tanggal_mulai_dibutuhkan,
                            'tanggal_selesai_dibutuhkan' => $k->tanggal_selesai_dibutuhkan,
                            'kebutuhan'        => $k->kebutuhan,
                            'jumlah'           => $k->jumlah,
                            'keterangan'       => $k->keterangan,
                            'kategori'         => $k->kategori,
                            'aktivitas'        => $k->aktivitas,
                            'kelompok'         => $k->kelompok,
                        ];
                    })->toArray(),
                ];
            });

        // simpan struktur ini ke record supaya mutateFormDataBeforeFill dapat memakainya
        $record->anggaranProgramKerja = $anggaran->toArray();

        return $record;
    }




    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
