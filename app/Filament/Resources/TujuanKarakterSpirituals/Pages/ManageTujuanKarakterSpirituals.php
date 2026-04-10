<?php

namespace App\Filament\Resources\TujuanKarakterSpirituals\Pages;

use App\Filament\Resources\TujuanKarakterSpirituals\TujuanKarakterSpiritualResource;
use App\Imports\TujuanKarakterSpiritualImport;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTujuanKarakterSpirituals extends ManageRecords
{
    protected static string $resource = TujuanKarakterSpiritualResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExcelImportAction::make()
                ->use(TujuanKarakterSpiritualImport::class)
                ->label('Import data tujuan')
                ->modelLabel('')
                ->modalDescription('Import data ke database dari file Excel.')
                ->color('success')
                ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
            CreateAction::make(),
        ];
    }
}
