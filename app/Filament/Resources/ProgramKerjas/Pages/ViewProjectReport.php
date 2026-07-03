<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Components\Tabs\ProgramKerjaTabs;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\RelationManagers\IndikatorOutcomeRelationManager;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Illuminate\Database\Eloquent\Model;

use App\Filament\Resources\ProgramKerjas\RelationManagers\TanggalPelaksanaanKegiatanRelationManager;
use App\Filament\Resources\ProgramKerjas\RelationManagers\PelaksanaanEventRelationManager;
use App\Filament\Resources\ProgramKerjas\RelationManagers\AnggaranProgramKerjaRelationManager;
use App\Filament\Resources\ProgramKerjas\RelationManagers\RealisasiAnggaranReportRelationManager;
use App\Filament\Resources\ProgramKerjas\RelationManagers\FeedbackRefleksiProgramKerjaRelationManager;

class ViewProjectReport extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Project Details')
                    ->tabs([
                        ProgramKerjaTabs::only('informasi', auth()->user()),
                    ])
                    ->columnSpanFull()
            ]);
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Informasi Project';
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('cetak_project_report')
                ->label('Cetak Project Report')
                ->color('info')
                ->icon('heroicon-o-printer')
                ->url(fn(Model $record) => route('cetak.project-report', $record->id))
                ->openUrlInNewTab(),

            \Filament\Actions\Action::make('submit_project_report')
                ->label('Submit Project Report')
                ->color('success')
                ->icon('heroicon-o-paper-airplane')
                ->visible(function (Model $record) {
                    $user = auth()->user();
                    if (!$user) {
                        return false;
                    }
                    $picActors = \App\Utils\Formater\ProgramKerjaPicPicker::getPicAktor($record);
                    $isPic = $picActors->contains(fn($aktor) => $aktor->employee?->user_id == $user->id);
                    if (!$isPic) {
                        return false;
                    }
                    $approval = $record->approvalProjectReport;
                    return !$approval || !$approval->status_report;
                })
                ->requiresConfirmation()
                ->action(function (Model $record) {
                    \App\Models\ApprovalProjectReport::updateOrCreate(
                        ['id_program_kerja' => $record->id],
                        [
                            'status_report' => 1,
                            'status_approved' => \App\Enums\StatusApproval::DIAJUKAN,
                        ]
                    );
                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil!')
                        ->body('Project Report berhasil disubmit.')
                        ->success()
                        ->send();
                    $this->record->refresh();
                }),

            \Filament\Actions\Action::make('batalkan_submit_project_report')
                ->label('Batalkan Submit Project Report')
                ->color('danger')
                ->icon('heroicon-o-x-circle')
                ->visible(function (Model $record) {
                    $user = auth()->user();
                    if (!$user) {
                        return false;
                    }
                    if (!$user->hasRole('SUPER_ADMIN')) {
                        return false;
                    }
                    $approval = $record->approvalProjectReport;
                    return $approval && $approval->status_report;
                })
                ->requiresConfirmation()
                ->action(function (Model $record) {
                    $approval = $record->approvalProjectReport;
                    if ($approval) {
                        $approval->delete();
                    }
                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil!')
                        ->body('Submit Project Report berhasil dibatalkan.')
                        ->success()
                        ->send();
                    $this->record->refresh();
                }),

            \Filament\Actions\Action::make('approve_project_report')
                ->label('Approve Project Report')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->requiresConfirmation()
                ->visible(function (Model $record) {
                    $user = auth()->user();
                    $approval = $record->approvalProjectReport;
                    if (!$approval) {
                        return false;
                    }
                    if ($user->hasRole('KEPALA_UNIT') && $approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN) {
                        return $user->id_organization == $record->id_organization;
                    }
                    if ($user->hasRole('KEUANGAN') && $approval->status_approved === \App\Enums\StatusApproval::DIAPPROVE_KEPALA_UNIT) {
                        return true;
                    }
                    return false;
                })
                ->action(function (Model $record) {
                    $user = auth()->user();
                    $approval = $record->approvalProjectReport;
                    if (!$approval) {
                        return;
                    }
                    if ($user->hasRole('KEPALA_UNIT')) {
                        $approval->update([
                            'status_approved' => \App\Enums\StatusApproval::DIAPPROVE_KEPALA_UNIT,
                            'stamp_waktu_under_review' => now(),
                        ]);
                    } else {
                        $approval->update([
                            'status_approved' => \App\Enums\StatusApproval::DIAPPROVE_PLH,
                            'stamp_waktu_approved' => now(),
                        ]);
                    }
                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil!')
                        ->body('Project Report berhasil diapprove.')
                        ->success()
                        ->send();
                    $this->record->refresh();
                }),

            \Filament\Actions\Action::make('reject_project_report')
                ->label('Reject Project Report')
                ->color('danger')
                ->icon('heroicon-o-x-circle')
                ->requiresConfirmation()
                ->visible(function (Model $record) {
                    $user = auth()->user();
                    $approval = $record->approvalProjectReport;
                    if (!$approval) {
                        return false;
                    }
                    if ($user->hasRole('KEPALA_UNIT') && $approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN) {
                        return $user->id_organization == $record->id_organization;
                    }
                    if ($user->hasRole('KEUANGAN') && $approval->status_approved === \App\Enums\StatusApproval::DIAPPROVE_KEPALA_UNIT) {
                        return true;
                    }
                    return false;
                })
                ->action(function (Model $record) {
                    $user = auth()->user();
                    $approval = $record->approvalProjectReport;
                    if (!$approval) {
                        return;
                    }
                    if ($user->hasRole('KEPALA_UNIT')) {
                        $approval->update([
                            'status_approved' => \App\Enums\StatusApproval::DIREJECT_KEPALA_UNIT,
                        ]);
                    } else {
                        $approval->update([
                            'status_approved' => \App\Enums\StatusApproval::DIREJECT_PLH,
                        ]);
                    }
                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil!')
                        ->body('Project Report berhasil direject.')
                        ->danger()
                        ->send();
                    $this->record->refresh();
                }),
        ];
    }

    protected function getAllRelationManagers(): array
    {
        return [
            'indikator_outcome' => IndikatorOutcomeRelationManager::class,
            'tanggal_pelaksanaan_kegiatan' => TanggalPelaksanaanKegiatanRelationManager::class,
            'tanggal_pelaksanaan_kegiatan_lpj' => PelaksanaanEventRelationManager::class,
            'anggaran_program_kerja' => AnggaranProgramKerjaRelationManager::class,
            'realisasi_anggaran_report' => RealisasiAnggaranReportRelationManager::class,
            'feedback' => FeedbackRefleksiProgramKerjaRelationManager::class,
        ];
    }
}
