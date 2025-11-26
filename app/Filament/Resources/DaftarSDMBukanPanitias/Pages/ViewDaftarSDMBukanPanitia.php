<?php

namespace App\Filament\Resources\DaftarSDMBukanPanitias\Pages;

use App\Filament\Resources\DaftarSDMBukanPanitias\DaftarSDMBukanPanitiaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarSDMBukanPanitia;

class ViewDaftarSDMBukanPanitia extends ViewRecord
{
    protected static string $resource = DaftarSDMBukanPanitiaResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Attach custom query results to the record dynamically
        $daftarSDMBukanPanitia = DaftarSDMBukanPanitia::where('id_program_kerja', $idProgram)->get();

        $record->daftarSDMBukanPanitia = $daftarSDMBukanPanitia;

        return $record;
    }
    
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
