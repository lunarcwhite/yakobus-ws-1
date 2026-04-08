<?php

namespace App\Filament\Resources\JoinTanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\JoinTanggalPelaksanaanKegiatans\JoinTanggalPelaksanaanKegiatanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageJoinTanggalPelaksanaanKegiatans extends ManageRecords
{
    protected static string $resource = JoinTanggalPelaksanaanKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
