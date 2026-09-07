<?php

namespace App\Filament\Resources\HonorPendalamanMateris\Pages;

use App\Filament\Resources\HonorPendalamanMateris\HonorPendalamanMateriResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHonorPendalamanMateri extends EditRecord
{
    protected static string $resource = HonorPendalamanMateriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
