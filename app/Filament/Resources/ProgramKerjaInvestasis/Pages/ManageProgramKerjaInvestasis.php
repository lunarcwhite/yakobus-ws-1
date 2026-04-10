<?php

namespace App\Filament\Resources\ProgramKerjaInvestasis\Pages;

use App\Filament\Resources\ProgramKerjaInvestasis\ProgramKerjaInvestasiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProgramKerjaInvestasis extends ManageRecords
{
    protected static string $resource = ProgramKerjaInvestasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->visible(function () {
                    return auth()->user()->hasRole('SUPER_ADMIN');
                }),
        ];
    }
}
