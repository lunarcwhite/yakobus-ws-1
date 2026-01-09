<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListProgramKerjas extends ListRecords
{
    protected static string $resource = ProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat design project')
                ->visible(function () {
                    return Auth::user()->hasRole(['KEPALA_UNIT', 'UNIT', 'SUPER_ADMIN']);
                }),
        ];
    }
}
