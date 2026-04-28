<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Enums\StatusApproval;
use App\Filament\Actions\AjukanProgramKerjaAction;
use App\Filament\Actions\ApproveProgramKerjaAction;
use App\Filament\Actions\ExecutiveDirectorNotesAction;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Utils\BudgetItemCounter;
use App\Utils\ProjectIssueListMapper;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;

class ViewProgramKerja extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        $user = auth()->user();

        return [
            AjukanProgramKerjaAction::make(),
            ExecutiveDirectorNotesAction::make(),
            Action::make('Reject project')
                ->color('danger')
                ->visible(
                    fn(ProgramKerja $record) => $user->hasRole('KEPALA_UNIT')
                        && $record->status_approval == StatusApproval::DIAJUKAN
                )
                ->url(fn(ProgramKerja $record) => route('filament.admin.resources.program-kerjas.reject', [
                    'record' => $record->id,
                ])),
            ApproveProgramKerjaAction::make(),
            // RejectProgramKerjaByKepalaUnitAction::make($user),
            EditAction::make()
                ->visible(fn($record) => ($record->id_organization == Auth::user()->id_organization && $user->hasRole('UNIT')) || $user->hasRole('PIC'))
                ->hidden(
                    fn($record) => in_array(
                        $record->status_approval,
                        StatusApproval::hiddenForEditable()
                    )
                ),
            Action::make('lihat_perencanaan')
                ->label('Kembali ke perencanaan')
                ->color('info')
                ->visible(
                    fn(ProgramKerja $record) => $record->status_approval == StatusApproval::DIAPPROVE_PLH
                )
                ->url(function () {
                    $idEvent = Request::get('id_event');

                    if ($idEvent) {
                        return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $idEvent]);
                    }
                    return url()->previous();
                }),
        ];
    }

    public function getRecord(): Model
    {
        ini_set('max_execution_time', '300');
        $record = parent::getRecord();
        $idProgram = $record->id;

        $result = BudgetItemCounter::count($idProgram);
        $resultDesain = BudgetItemCounter::count($idProgram, true);

        $record->budgetGroupedTanggalPelaksanaanKegiatan = $result['tanggalPelaksanaanGrouped'];
        $record->total_budget = $result['total_budget'];


        $record->budgetGroupedTanggalPelaksanaanKegiatanDesain = $resultDesain['tanggalPelaksanaanGrouped'];
        $record->total_budget_desain = $resultDesain['total_budget'];

        // ✅ conflict v2 (konsisten dengan create/edit/ajukan/issuepicker)
        $state = $record->toScheduleConflictState();

        $raw = app(DraftProgramKerjaScheduleConflict::class)
            ->executeRaw(state: $state, excludeEventId: null, bufferMinutes: 0, normalize: true);

        $record->overlapDate = $raw;

        $record->syncOriginal();

        return $record;
    }
}
