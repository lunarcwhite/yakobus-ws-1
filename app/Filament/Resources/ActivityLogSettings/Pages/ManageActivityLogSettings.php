<?php

namespace App\Filament\Resources\ActivityLogSettings\Pages;

use App\Filament\Resources\ActivityLogSettings\ActivityLogSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageActivityLogSettings extends ManageRecords
{
    protected static string $resource = ActivityLogSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Aturan Logging')
                ->modalHeading('Tambah Pengaturan Model Activity Log'),
        ];
    }
}
