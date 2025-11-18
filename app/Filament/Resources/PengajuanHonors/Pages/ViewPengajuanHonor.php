<?php

namespace App\Filament\Resources\PengajuanHonors\Pages;

use App\Filament\Resources\PengajuanHonors\PengajuanHonorResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPengajuanHonor extends ViewRecord
{
    protected static string $resource = PengajuanHonorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
