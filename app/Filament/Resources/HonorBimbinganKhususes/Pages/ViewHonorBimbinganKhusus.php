<?php

namespace App\Filament\Resources\HonorBimbinganKhususes\Pages;

use App\Filament\Resources\HonorBimbinganKhususes\HonorBimbinganKhususResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHonorBimbinganKhusus extends ViewRecord
{
    protected static string $resource = HonorBimbinganKhususResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
