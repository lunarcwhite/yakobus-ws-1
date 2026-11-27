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
            \App\Filament\Actions\PageHeaderActionGroup::make('Pengajuan', [
                AjukanProgramKerjaAction::make(),
                \App\Filament\Actions\EventTambahanAction::make(),
            ]),
            ExecutiveDirectorNotesAction::make(),
            \App\Filament\Actions\PageHeaderActionGroup::make('Persetujuan', [
                Action::make('Reject project')
                    ->color('danger')
                    ->visible(
                        fn(ProgramKerja $record) => $user->hasRole('KEPALA_UNIT')
                            && in_array($record->id_organization, $user->organizationIds())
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
            ]),
            // RejectProgramKerjaByKepalaUnitAction::make($user),
            EditAction::make()
                ->visible(function ($record) use ($user) {
                    if (!$user) return false;
                    $isOwnerUnit = in_array($record->id_organization, $user->organizationIds()) && $user->hasRole('UNIT');
                    $isAssignedPic = $user->hasRole('PIC') && $user->employee && $record->aktor()->where('id_employee', $user->employee->id)->where(function ($q) {
                        $picId = \App\Slug\PicProject::getId();
                        if ($picId) {
                            $q->where('id_peran', $picId);
                        }
                        $q->orWhereHas('peran', fn($pq) => $pq->where('peran', 'PIC Project'));
                    })->exists();
                    return $isOwnerUnit || $isAssignedPic;
                })
                ->hidden(
                    fn($record) => in_array(
                        $record->status_approval,
                        StatusApproval::hiddenForEditable()
                    )
                ),
            \App\Filament\Actions\PageHeaderActionGroup::make('Navigasi', [
                Action::make('daftarEventTambahan')->label('Pengajuan Event Tambahan')
                    ->visible(fn (ProgramKerja $record) => auth()->user() !== null && app(\App\Services\Event\PengajuanEventTambahanService::class)->canView(auth()->user(), $record))
                    ->url(fn (ProgramKerja $record) => \App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource::getUrl('index', ['filters' => ['id_program_kerja' => ['value' => $record->id]]])),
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
            ]),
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

        $events = $record->tanggalPelaksanaanKegiatan()
            ->with([
                'sasaranPeserta',
                'biWeeklyDates',
                'tanggalPelaksanaanKegiatanDesain.sasaranPeserta',
                'tanggalPelaksanaanKegiatanDesain.biWeeklyDates',
            ])
            ->get();

        $record->designTanggalPelaksanaanKegiatan = $events->reject(fn ($event) => $event->is_event_tambahan)->map(function ($event) {
            return $event->tanggalPelaksanaanKegiatanDesain ?? $event;
        });


        // ✅ conflict v2 (konsisten dengan create/edit/ajukan/issuepicker - CACHED)
        $raw = app(DraftProgramKerjaScheduleConflict::class)
            ->getCachedNormalizedConflicts($record);

        $record->overlapDate = $raw;

        $record->syncOriginal();

        return $record;
    }
}
