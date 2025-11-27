<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\PanitiaProgramKerja;

class ViewPanitiaProgramKerja extends ViewRecord
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Attach custom query results to the record dynamically
        $panitiaProgramKerja = PanitiaProgramKerja::where('id_program_kerja', $idProgram)->get();

        $record->panitiaProgramKerja = $panitiaProgramKerja;

        return $record;
    }
    
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
