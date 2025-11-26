<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarKebutuhan;

class ViewDaftarKebutuhan extends ViewRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Attach custom query results to the record dynamically
        $daftarKebutuhan = DaftarKebutuhan::where('id_program_kerja', $idProgram)->get();

        $record->daftarKebutuhan = $daftarKebutuhan;

        return $record;
    }
    
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
