<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Models\PengajuanAnggaranDiterima;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePengajuanPencairanAnggaran extends CreateRecord
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    // buat konfirmasi pengajuan
    protected function handleRecordCreation(array $data): Model
    {
        $pengajuanPencairan = static::getModel()::create($data);
        $pengajuanPencairanId = $pengajuanPencairan->id;

        if ($pengajuanPencairan->jenis_pencairan_anggaran == 'Cash') {

            PengajuanAnggaranDiterima::create([
                'id_pengajuan_pencairan_anggaran' => $pengajuanPencairanId,
            ]);

        } else {
            // create table konfirmasi pengajuan buat transfer (belum)

        }

        return $pengajuanPencairan;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
