<?php

namespace App\Filament\Resources\PengajuanHonors\Pages;

use App\Filament\Resources\PengajuanHonors\PengajuanHonorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPengajuanHonors extends ListRecords
{
    protected static string $resource = PengajuanHonorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Pengajuan Honor'),
        ];
    }

    
}
