<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Pages;

use App\Filament\Resources\LinimasaProgramKerjas\LinimasaProgramKerjaResource;
use App\Filament\Widgets\ProgramKerja\FaseProgramKerjaGantt;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;

class ListLinimasaProgramKerjas extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = LinimasaProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            // FaseProgramKerjaGantt::class,
        ];
    }
}
