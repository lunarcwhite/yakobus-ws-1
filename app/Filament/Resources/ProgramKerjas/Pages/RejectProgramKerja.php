<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Enums\StatusApproval;
use App\Filament\Components\Tabs\ProgramKerjaTabs;
use App\Filament\Components\Schema\ProjectRevisionSchema;
use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Services\BuatCatatanRevisi;
use App\Services\ProgramKerjaStatusUpdater;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class RejectProgramKerja extends EditRecord
{
    use HandlesDraftAction;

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
                ->label('Reject Project') // Ubah label
                ->requiresConfirmation() // Menampilkan modal konfirmasi
                ->modalHeading('Reject Project Ini?') // Judul modal
                ->modalSubmitActionLabel('Ya, Reject') // Label tombol konfirmasi
                ->color('danger') // Warna
                ->action(function () {
                    // Logika untuk menyimpan data secara manual
                    $this->save();
                }),
            // --- TOMBOL CANCEL (KUSTOM) ---
            $this->getCancelFormAction()
                ->label('Kembali') // Ubah teks menjadi 'Kembali'
                ->icon('heroicon-o-arrow-left') // Tambah ikon panah kiri
                ->color('gray') // Ubah warna jadi abu-abu
                ->outlined() // Membuat tombol gaya outline
                ->url(fn(): string => route('filament.admin.resources.approval-program-kerjas.index')),
        ];
    }

    public function getFormActionsAlignment(): string|Alignment
    {
        return Alignment::Right;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        app(BuatCatatanRevisi::class)
            ->execute(
                record: $record,
                data: $data,
            );

        app(ProgramKerjaStatusUpdater::class)->update(
            record: $record,
            toStatus: StatusApproval::DIREJECT_KEPALA_UNIT,
            phase: 'Rejected',
            actor: auth()->user(),
        );

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return ApprovalProgramKerjaResource::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Project rejected';
    }
}
