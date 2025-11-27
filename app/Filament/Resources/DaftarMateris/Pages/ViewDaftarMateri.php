<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarMateri;

class ViewDaftarMateri extends ViewRecord
{
    protected static string $resource = DaftarMateriResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Attach custom query results to the record dynamically
        $daftarMateri = DaftarMateri::where('id_program_kerja', $idProgram)->get();

        $record->daftarMateri = $daftarMateri;

        return $record;
    }
    
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
