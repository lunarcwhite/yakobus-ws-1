<?php

namespace App\Filament\Resources\FaseProgramKerjas\Pages;

use App\Filament\Resources\FaseProgramKerjas\FaseProgramKerjaResource;
use App\Livewire\FaseProgramKerjaGantt;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;

class ListFaseProgramKerjas extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = FaseProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            FaseProgramKerjaGantt::class,
        ];
    }
}
