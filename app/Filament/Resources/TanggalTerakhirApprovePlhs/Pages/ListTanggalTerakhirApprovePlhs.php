<?php

namespace App\Filament\Resources\TanggalTerakhirApprovePlhs\Pages;

use App\Filament\Resources\TanggalTerakhirApprovePlhs\TanggalTerakhirApprovePlhResource;
use App\Models\TanggalTerakhirApprovalPlh;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTanggalTerakhirApprovePlhs extends ListRecords
{
    protected static string $resource = TanggalTerakhirApprovePlhResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Tanggal Terakhir Approve PLH')
                ->visible(function () {
                    return TanggalTerakhirApprovalPlh::count() < 1;
                }),

        ];
    }
}
