<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Enums\StatusApproval;
use App\Filament\Actions\AjukanProgramKerjaAction;
use App\Filament\Helpers\CustomizedRateBadgeHelper;
use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Utils\BudgetItemCounter;
use App\Utils\QueryUtils;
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
                    return $idProgramKerja == auth()->user()->id_organization || in_array(
                        $record->programKerja->status_approval,
                        StatusApproval::showForEditable()
                    );
                })
        ];
    }
}
