<?php

namespace App\Filament\Resources\TujuanStrategis\Pages;

use App\Filament\Resources\TujuanStrategis\TujuanStrategisResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTujuanStrategis extends ManageRecords
{
    protected static string $resource = TujuanStrategisResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Tujuan Strategis'),
        ];
    }
}
