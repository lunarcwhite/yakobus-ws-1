<?php

namespace App\Filament\Resources\Jenjangs\Pages;

use App\Filament\Resources\Jenjangs\JenjangResource;
use App\Models\ProgramKerja;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewJenjangs extends ViewRecord
{
    protected static string $resource = JenjangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $record->programKerja = ProgramKerja::whereHas('tanggalPelaksanaanKegiatan.sasaranPeserta', function ($query) use ($record) {
            $query->where('id_jenjang', $record->id);
        })->get();

        // dd($record->programKerja);

        $record->syncOriginal();

        return $record;
    }
}
