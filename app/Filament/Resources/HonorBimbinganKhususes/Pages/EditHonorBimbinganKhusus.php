<?php

namespace App\Filament\Resources\HonorBimbinganKhususes\Pages;

use App\Filament\Resources\HonorBimbinganKhususes\HonorBimbinganKhususResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHonorBimbinganKhusus extends EditRecord
{
    protected static string $resource = HonorBimbinganKhususResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
