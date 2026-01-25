<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAnggaranProgramKerjas extends ListRecords
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         CreateAction::make()->label('Buat budget project'),
    //     ];
    // }
}
