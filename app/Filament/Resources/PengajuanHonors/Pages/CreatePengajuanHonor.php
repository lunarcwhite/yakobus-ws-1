<?php

namespace App\Filament\Resources\PengajuanHonors\Pages;

use App\Filament\Resources\PengajuanHonors\PengajuanHonorResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePengajuanHonor extends CreateRecord
{
    protected static string $resource = PengajuanHonorResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
