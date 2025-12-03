<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Pages;

use App\Filament\Resources\LinimasaProgramKerjas\LinimasaProgramKerjaResource;
use App\Livewire\FaseProgramKerjaGantt;
use App\Models\FaseProgramKerja;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewLinimasaProgramKerja extends ViewRecord
{
    protected static string $resource = LinimasaProgramKerjaResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->aktivitasKunci->faseProgramKerja->programKerja->id;

        // Attach custom query results to the record dynamically
        $faseProgramKerja = FaseProgramKerja::where('id_program_kerja', $idProgram)->get();
        // dd($faseProgramKerja);

        $record->faseProgramKerja = $faseProgramKerja;
        // dd($record);
        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            FaseProgramKerjaGantt::class,
        ];
    }
}
