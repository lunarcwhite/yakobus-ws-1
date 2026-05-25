<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Imports\AddKategoriProgramKerjaImport;
use Barryvdh\DomPDF\Facade\Pdf;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListProgramKerjas extends ListRecords
{
    protected static string $resource = ProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [

            ExcelImportAction::make()
                ->use(AddKategoriProgramKerjaImport::class)
                ->label('Import Excel Data Kategori Project')
                ->modelLabel('')
                ->modalDescription('Import data ke database dari file Excel.')
                ->color('info')
                ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
            CreateAction::make()->label('Buat project design')
                ->visible(function () {
                    return Auth::user()->hasRole(['UNIT', 'SUPER_ADMIN']);
                }),
        ];
    }
}
