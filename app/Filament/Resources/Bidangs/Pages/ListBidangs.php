<?php

namespace App\Filament\Resources\Bidangs\Pages;

use App\Filament\Resources\Bidangs\BidangResource;
use App\Utils\Formater\FormatBidangCodeUtils;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBidangs extends ListRecords
{
    protected static string $resource = BidangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Perbaiki Kode Bidang')->label('Perbaiki Kode Bidang')->action(function () {
                FormatBidangCodeUtils::fixAllCodes();

            })->successNotificationTitle('Kode Bidang berhasil diperbaiki!')->color('success'),
            CreateAction::make()->label('Tambah Bidang'),
        ];
    }
}
