<?php

namespace App\Filament\Resources\RealisasiAnggarans\Pages;

use App\Filament\Resources\RealisasiAnggarans\RealisasiAnggaranResource;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\RealisasiAnggaran;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRealisasiAnggaran extends CreateRecord
{
    protected static string $resource = RealisasiAnggaranResource::class;

    protected function handleRecordCreation(array $data): Model
    {

        $idProgram = $data['id_program_kerja'];
        $bulanPelaporan = $data['bulan_pelaporan'];

        $dataBulanPelaporanSudahAda = TanggalFrekuensiPelaksanaanProject::where('bulan_pelaporan', $bulanPelaporan)->where('id_program_kerja', $idProgram)->first();

        // dd($dataBulanPelaporanSudahAda);

        if($dataBulanPelaporanSudahAda == null){
            $bulanLpj = TanggalFrekuensiPelaksanaanProject::Create([
                'id_program_kerja' => $idProgram,
                'bulan_pelaporan' => $bulanPelaporan,
            ]);
            $bulanPelaporanPj = $bulanLpj->id;
        }else{
            $bulanPelaporanPj = $dataBulanPelaporanSudahAda->id;
        }

        $items = $data['items'] ?? [];

        foreach ($items as $item) {
            RealisasiAnggaran::create([
                'id_tgl_frekuensi' => $bulanPelaporanPj,
                'id_item_anggaran' => $item['id_item_anggaran'] ?? null,
                'keterangan' => $item['keterangan'] ?? null,
                'q1_kuantitas' => $item['q1_kuantitas'] ?? 0,
                'id_satuan_kuantitas' => $item['id_satuan_kuantitas'] ?? null,
                'q2_frekuensi' => $item['q2_frekuensi'] ?? 0,
                'id_satuan_frekuensi' => $item['id_satuan_frekuensi'] ?? null,
                'q3_volume' => $item['q3_volume'] ?? 0,
                'id_satuan_volume' => $item['id_satuan_volume'] ?? null,
                'jumlah_q1_q2_q3' => $item['jumlah_q1_q2_q3'] ?? 0,
                'harga_satuan' => $item['harga_satuan'] ?? 0,
                'total' => $item['total'] ?? 0,
                'jenis_pembayaran' => $item['jenis_pembayaran'] ?? null,
            ]);
        }

        return new RealisasiAnggaran;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
