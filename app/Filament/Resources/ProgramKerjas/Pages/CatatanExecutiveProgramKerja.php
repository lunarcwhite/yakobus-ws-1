<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Components\Tabs\ProgramKerjaTabs;
use App\Filament\Components\Schema\ProjectRevisionSchema;
use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Services\BuatCatatanRevisi;
use App\Traits\HandlesDraftAction;
use App\Utils\Budget\BudgetItemCounter;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use App\Enums\StatusApproval;

class CatatanExecutiveProgramKerja extends EditRecord
{
    use HandlesDraftAction;

    public ?string $actionType = null;

    protected static string $resource = ProgramKerjaResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idProgram = $record->id;

        $result = app(BudgetItemCounter::class)->count($idProgram);

        $record->budgetGroupedTanggalPelaksanaanKegiatan = $result['tanggalPelaksanaanGrouped'];
        $record->total_budget = $result['total_budget'];

        $resultDesign = app(BudgetItemCounter::class)->count($idProgram, true);
        $record->designBudgetGroupedTanggalPelaksanaanKegiatan = $resultDesign['tanggalPelaksanaanGrouped'];
        $record->total_design_budget = $resultDesign['total_budget'];

        // ✅ conflict v2 (konsisten dengan create/edit/ajukan/issuepicker - CACHED)
        $raw = app(DraftProgramKerjaScheduleConflict::class)
            ->getCachedNormalizedConflicts($record);

        $record->overlapDate = $raw;

        $record->syncOriginal();

        return $record;
    }

    public function getTitle(): string|Htmlable
    {

        $projectName = $this->record->nama_program_kerja;

        return "Beri catatan ke {$projectName}";
    }

    public function getBreadcrumbs(): array
    {
        $breadcrumbs = parent::getBreadcrumbs();

        $lastKey = array_key_last($breadcrumbs);
        $breadcrumbs[$lastKey] = 'Beri catatan';

        return $breadcrumbs;
    }

    public function form(Schema $schema): Schema
    {

        return $schema
            ->components([
                TextEntry::make('draft_manager')
                    ->view('filament.components.draft-manager')
                    ->columnSpanFull()
                    ->visible(fn($livewire) => $livewire instanceof EditRecord)
                    ->hiddenLabel(),
                Grid::make(3) // Membuat grid dengan 2 kolom
                    ->schema([
                        Section::make('')
                            ->schema([
                                ProgramKerjaTabs::make(user: auth()->user()),
                            ])->columnSpan(2),
                        Section::make('')
                            ->schema([
                                Group::make()
                                    ->schema(ProjectRevisionSchema::make($this->record, false)),
                            ]),

                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Buat project notes')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Beri catatan ke project ini?')
                ->modalSubmitActionLabel('Ya')
                ->action(function () {
                    $this->actionType = 'catatan';
                    $this->save();
                }),

            Action::make('approve')
                ->label('Approve Project')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Approve Project?')
                ->modalSubmitActionLabel('Ya, Approve')
                ->visible(fn($record) => $record->status_approval == StatusApproval::DIAJUKAN_KE_PLH)
                ->action(function () {
                    $this->actionType = 'approve';
                    $this->save();
                }),

            Action::make('reject')
                ->label('Reject Project')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Reject Project?')
                ->modalSubmitActionLabel('Ya, Reject')
                ->visible(fn($record) => $record->status_approval == StatusApproval::DIAJUKAN_KE_PLH)
                ->action(function () {
                    $this->actionType = 'reject';
                    $this->save();
                }),

            $this->getCancelFormAction()
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->outlined()
                ->url(fn(): string => route('filament.admin.resources.approval-program-kerjas.index')),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        app(BuatCatatanRevisi::class)
            ->execute(
                record: $record,
                data: $data,
            );

        if ($this->actionType === 'approve') {
            app(\App\Services\ProgramKerjaStatusUpdater::class)->update(
                record: $record,
                toStatus: StatusApproval::DIAPPROVE_PLH,
                phase: 'Approved',
                actor: auth()->user(),
            );
        } elseif ($this->actionType === 'reject') {
            app(\App\Services\ProgramKerjaStatusUpdater::class)->update(
                record: $record,
                toStatus: StatusApproval::DIREJECT_PLH,
                phase: 'Rejected',
                actor: auth()->user(),
            );
        }

        return $record;
    }

    public function getFormActionsAlignment(): string|Alignment
    {
        return Alignment::Right;
    }

    protected function getRedirectUrl(): string
    {
        return ApprovalProgramKerjaResource::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        if ($this->actionType === 'approve') {
            return 'Project Approved';
        } elseif ($this->actionType === 'reject') {
            return 'Project Rejected';
        }
        return 'Project telah di beri catatan.';
    }
}
