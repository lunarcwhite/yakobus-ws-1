<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Enums\StatusApproval;
use App\Filament\Actions\AjukanProgramKerjaAction;
use App\Filament\Actions\ApproveProgramKerjaAction;
use App\Filament\Actions\ExecutiveDirectorNotesAction;
use App\Filament\Actions\RejectProgramKerjaByKepalaUnitAction;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Utils\BudgetItemCounter;
use App\Utils\ProjectIssueListMapper;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ViewProgramKerja extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        $user = auth()->user();

        return [
            AjukanProgramKerjaAction::make(),
            ExecutiveDirectorNotesAction::make(),
            ApproveProgramKerjaAction::make(),
            // RejectProgramKerjaByKepalaUnitAction::make($user),
            EditAction::make()
                ->visible(fn($record) => $record->id_organization == Auth::user()->id_organization || $user->hasRole('PIC'))
                ->hidden(
                    fn($record) => in_array(
                        $record->status_approval,
                        StatusApproval::hiddenForEditable()
                    )
                ),
        ];
    }

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idProgram = $record->id;

        $result = app(BudgetItemCounter::class)->count($idProgram);
        // dd($result);

        $record->budgetGroupedTanggalPelaksanaanKegiatan = $result['tanggalPelaksanaanGrouped'];
        // $record->kategoriGroupedDetail = $result['kategoriGroupedDetail'];
        $record->total_budget = $result['total_budget'];

        $data = $record->getScheduleConflictAlert(global: false, asHtml: false);
        $issuesList = ProjectIssueListMapper::make($data);
        // dd($record->budgetGroupedTanggalPelaksanaanKegiatan);
        $record->overlapDate = $issuesList;

        $record->syncOriginal(); // Sync original agar atribut tambahan diatas tidak masuk ke database jika ada update data

        return $record;
    }
}
