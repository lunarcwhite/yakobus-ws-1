<?php

namespace App\Filament\Resources\PenyediaKebutuhans\Pages;

use App\Filament\Resources\PenyediaKebutuhans\PenyediaKebutuhanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePenyediaKebutuhans extends ManageRecords
{
    protected static string $resource = PenyediaKebutuhanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Penyedia Kebutuhan'),
        ];
    }
}
