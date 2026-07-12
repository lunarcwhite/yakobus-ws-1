<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Enums\StatusApproval;
use App\Filament\Actions\AjukanProgramKerjaAction;
use App\Filament\Actions\ApproveProgramKerjaAction;
use App\Filament\Actions\ExecutiveDirectorNotesAction;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Utils\Budget\BudgetItemCounter;
use App\Utils\Formater\ProjectIssueListMapper;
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
            Action::make('approveProgramPlh')
                ->label('Approve Project')
                ->icon('heroicon-s-check-circle')
                ->color('success')
                ->visible(fn(ProgramKerja $record) => $user->hasRole('PLH') && $record->status_approval == StatusApproval::DIAJUKAN_KE_PLH)
                ->requiresConfirmation()
                ->modalHeading('Approve Project?')
                ->action(function (ProgramKerja $record) {
                    app(\App\Services\ProgramKerjaStatusUpdater::class)->update(
                        record: $record,
                        toStatus: StatusApproval::DIAPPROVE_PLH,
                        phase: 'Approved',
                        actor: auth()->user(),
                    );
                    \Filament\Notifications\Notification::make()->title('Project Approved')->success()->send();
                })
                ->successRedirectUrl(\App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::getUrl('index')),

            Action::make('rejectProgramPlh')
                ->label('Reject Project')
                ->icon('heroicon-m-x-circle')
                ->color('danger')
                ->visible(fn(ProgramKerja $record) => $user->hasRole('PLH') && $record->status_approval == StatusApproval::DIAJUKAN_KE_PLH)
                ->requiresConfirmation()
                ->modalHeading('Reject Project?')
                ->action(function (ProgramKerja $record) {
                    app(\App\Services\ProgramKerjaStatusUpdater::class)->update(
                        record: $record,
                        toStatus: StatusApproval::DIREJECT_PLH,
                        phase: 'Rejected',
                        actor: auth()->user(),
                    );
                    \Filament\Notifications\Notification::make()->title('Project Rejected')->success()->send();
                })
                ->successRedirectUrl(\App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource::getUrl('index')),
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

        $record->budgetGroupedTanggalPelaksanaanKegiatan = $result['tanggalPelaksanaanGrouped'];
        $record->total_budget = $result['total_budget'];

        $resultDesign = BudgetItemCounter::count($idProgram, true);
        $record->designBudgetGroupedTanggalPelaksanaanKegiatan = $resultDesign['tanggalPelaksanaanGrouped'];
        $record->total_design_budget = $resultDesign['total_budget'];

        $hasDesignEvents = \App\Models\TanggalPelaksanaanKegiatanDesain::where('id_program_kerja', $idProgram)->exists();
        if ($hasDesignEvents) {
            $record->designTanggalPelaksanaanKegiatan = \App\Models\TanggalPelaksanaanKegiatanDesain::where('id_program_kerja', $idProgram)
                ->with(['sasaranPeserta', 'biWeeklyDates'])
                ->get();
        } else {
            $record->designTanggalPelaksanaanKegiatan = $record->tanggalPelaksanaanKegiatan()
                ->with(['sasaranPeserta', 'biWeeklyDates'])
                ->get();
        }


        // ✅ conflict v2 (konsisten dengan create/edit/ajukan/issuepicker - CACHED)
        $raw = app(DraftProgramKerjaScheduleConflict::class)
            ->getCachedNormalizedConflicts($record);

        $record->overlapDate = $raw;

        $record->syncOriginal();

        return $record;
    }
}
