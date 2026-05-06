<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Request;

class ListPengajuanPencairanAnggarans extends ListRecords
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         CreateAction::make()
    //             ->url(function () {
    //                 $idEvent = Request::query('record');

    //                 if ($idEvent) {
    //                     return PengajuanPencairanAnggaranResource::getUrl('create', [
    //                         'idEvent' => $idEvent
    //                     ]);
    //                 }
    //             })
    //             ->visible(fn() => auth()->user()->hasRole('PIC_EVENT')),
    //     ];
    // }
}
