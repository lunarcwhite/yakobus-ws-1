<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Enums\StatusApproval;
use App\Filament\Actions\AjukanProgramKerjaAction;
use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Utils\Budget\BudgetItemCounter;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewAnggaranProgramKerja extends ViewRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected static ?string $title = 'Lihat budget project';

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idProgram = $record->id_program_kerja;

        $result = app(BudgetItemCounter::class)->count($idProgram);

        $record->nama_project = $result['namaProject'];
        $record->anggaran_project = $result['total_budget'];

        $record->tanggalPelaksanaanKegiatan = $result['tanggalPelaksanaanGrouped'];

        return $record;
    }

    protected function getHeaderActions(): array
    {
        $record = parent::getRecord();
        $idProgramKerja = $record->id_program_kerja;
        return [
            AjukanProgramKerjaAction::make($idProgramKerja),
            EditAction::make()
                ->visible(function () use ($idProgramKerja, $record) {
                    return in_array($record->programKerja?->id_organization, auth()->user()->organizationIds()) || in_array(
                        $record->programKerja?->status_approval,
                        StatusApproval::showForEditable()
                    );
                })
        ];
    }
}
