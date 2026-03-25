<?php

namespace App\Filament\Resources\KategoriProgramKerjas\Pages;

use App\Filament\Resources\KategoriProgramKerjas\KategoriProgramKerjaResource;
use App\Imports\KategoriProgramKerjaImport;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageKategoriProgramKerjas extends ManageRecords
{
    protected static string $resource = KategoriProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExcelImportAction::make()
                ->use(KategoriProgramKerjaImport::class)
                ->label('Import Excel Data Master Kategori Project')
                ->modelLabel('')
                ->modalDescription('Import data ke database dari file Excel.')
                ->color('success')
                ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
            CreateAction::make(),
        ];
    }
}
