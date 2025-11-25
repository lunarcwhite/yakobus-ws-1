<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\KategoriItemAnggaranPengajuanPencairanAnggaran;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\IfJenisPengajuanPencairanAnggaranIsTransfer;

class CreatePengajuanPencairanAnggaran extends CreateRecord
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;


    //buat konfirmasi pengajuan
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
