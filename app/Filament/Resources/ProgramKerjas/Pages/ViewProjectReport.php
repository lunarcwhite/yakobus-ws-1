<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Actions\PageHeaderActionGroup;

use App\Filament\Actions\ReassignPicProjectAction;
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
use App\Models\ProgramKerja;
use App\Utils\Budget\LpjBudgetHelper;
use Filament\Infolists\Components\TextEntry;

class ViewProjectReport extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Catatan Penolakan Report')
                    ->schema([
                        TextEntry::make('catatan_penolakan')
                            ->hiddenLabel()
                            ->state(function (Model $record) {
                                $approval = $record->approvalProjectReport;
                                return $approval?->catatan ?? 'Tidak ada catatan penolakan spesifik.';
                            })
                            ->color('danger'),
                    ])
                    ->visible(function (Model $record) {
                        $approval = $record->approvalProjectReport;
                        return $approval && in_array($approval->status_approved, [
                            \App\Enums\StatusApproval::DIREJECT_KEPALA_UNIT,
                            \App\Enums\StatusApproval::DIREJECT_PLH,
                        ]);
                    })
                    ->columnSpanFull()
                    ->collapsible(false),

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
            \Filament\Actions\Action::make('status_approval_indicator')
                ->label(function (Model $record) {
                    $approval = $record->approvalProjectReport;
                    if (!$approval || !$approval->status_report) {
                        return 'Status: Draft (Belum Submit)';
                    }
                    return 'Status: ' . ($approval->status_approved?->getLabel() ?? 'Submitted');
                })
                ->color(function (Model $record) {
                    $approval = $record->approvalProjectReport;
                    if (!$approval || !$approval->status_report) {
                        return 'gray';
                    }
                    return match ($approval->status_approved) {
                        \App\Enums\StatusApproval::DIAJUKAN, \App\Enums\StatusApproval::DIAJUKAN_KE_PLH => 'info',
                        \App\Enums\StatusApproval::DIAPPROVE_KEPALA_UNIT, \App\Enums\StatusApproval::DIAPPROVE_PLH => 'success',
                        \App\Enums\StatusApproval::DIREJECT_KEPALA_UNIT, \App\Enums\StatusApproval::DIREJECT_PLH => 'danger',
                        default => 'warning',
                    };
                })
                ->icon('heroicon-o-information-circle')
                ->disabled(),

            ReassignPicProjectAction::make(),

            PageHeaderActionGroup::make('Ekspor / Cetak', [
                \Filament\Actions\Action::make('cetak_project_report')
                    ->label('Cetak Project Report')
                    ->color('info')
                    ->icon('heroicon-o-printer')
                    ->url(fn(Model $record) => route('cetak.project-report', $record->id))
                    ->openUrlInNewTab(),

                \Filament\Actions\Action::make('export_csv_project_report')
                    ->label('Export CSV Report')
                    ->color('success')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn(Model $record) => route('export.project-report.csv', $record->id))
                    ->openUrlInNewTab()
                    ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN')),

            ]),
            \Filament\Actions\Action::make('submit_project_report')
                ->label(fn(Model $record) => ($record->approvalProjectReport && in_array($record->approvalProjectReport->status_approved, [\App\Enums\StatusApproval::DIREJECT_KEPALA_UNIT, \App\Enums\StatusApproval::DIREJECT_PLH])) ? 'Submit Ulang Project Report' : 'Submit Project Report')
                ->color('success')
                ->icon('heroicon-o-paper-airplane')
                ->visible(fn(Model $record) => $this->canActorSubmitProjectReport($record) && $this->projectReportSubmitStatusAllows($record))
                ->disabled(fn(Model $record) => ! $this->projectReportLpjGate($record)['complete'])
                ->tooltip(fn(Model $record) => $this->projectReportGateMessage($this->projectReportLpjGate($record)))
                ->requiresConfirmation()
                ->action(function (Model $record) {
                    if (! $this->canActorSubmitProjectReport($record) || ! $this->projectReportSubmitStatusAllows($record)) {
                        \Filament\Notifications\Notification::make()
                            ->title('Gagal Submit Project Report')
                            ->body('Anda tidak berhak submit Project Report ini.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $gate = $this->projectReportLpjGate($record);
                    if (! $gate['complete']) {
                        \Filament\Notifications\Notification::make()
                            ->title('Gagal Submit Project Report')
                            ->body($this->projectReportGateMessage($gate))
                            ->danger()
                            ->send();

                        return;
                    }

                    $isManajemen = $record->isManajemenProject() || auth()->user()?->hasRole('MANAJEMEN');
                    $targetStatus = $isManajemen
                        ? \App\Enums\StatusApproval::DIAJUKAN_KE_PLH
                        : \App\Enums\StatusApproval::DIAJUKAN;

                    \App\Models\ApprovalProjectReport::updateOrCreate(
                        ['id_program_kerja' => $record->id],
                        [
                            'status_report' => 1,
                            'status_approved' => $targetStatus,
                            'stamp_waktu_diajukan' => now(),
                            'stamp_waktu_under_review' => $isManajemen ? now() : null,
                            'stamp_waktu_diajukan_ke_plh' => $isManajemen ? now() : null,
                        ]
                    );
                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil!')
                        ->body($isManajemen ? 'Project Report berhasil disubmit ke Executive Director (PLH).' : 'Project Report berhasil disubmit ke Kepala Unit.')
                        ->success()
                        ->send();
                    $this->record->refresh();
                }),
            \App\Filament\Actions\PageHeaderActionGroup::make('Persetujuan', [

                \Filament\Actions\Action::make('approve_project_report')
                    ->label('Approve Project Report')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(function (Model $record) {
                        $user = auth()->user();
                        if (!$user) {
                            return false;
                        }
                        $approval = $record->approvalProjectReport;
                        if (!$approval || !$approval->status_report) {
                            return false;
                        }
                        if ($approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN) {
                            return $user->hasRole('SUPER_ADMIN') || ($user->hasRole('KEPALA_UNIT') && in_array($record->id_organization, $user->organizationIds()));
                        }
                        if ($approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN_KE_PLH) {
                            return $user->hasAnyRole(['PLH', 'SUPER_ADMIN']);
                        }
                        return false;
                    })
                    ->action(function (Model $record) {
                        $user = auth()->user();
                        $approval = $record->approvalProjectReport;
                        if (!$approval) {
                            return;
                        }
                        $now = now();
                        if ($approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN) {
                            $approval->update([
                                'status_approved' => \App\Enums\StatusApproval::DIAJUKAN_KE_PLH,
                                'status_under_review' => 1,
                                'stamp_waktu_under_review' => $now,
                                'stamp_waktu_diapprove_kepala_unit' => $now,
                                'stamp_waktu_diajukan_ke_plh' => $now,
                            ]);
                            \Filament\Notifications\Notification::make()
                                ->title('Berhasil!')
                                ->body('Project Report disetujui Kepala Unit dan diajukan ke Executive Director (PLH).')
                                ->success()
                                ->send();
                        } elseif ($approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN_KE_PLH) {
                            $approval->update([
                                'status_approved' => \App\Enums\StatusApproval::DIAPPROVE_PLH,
                                'stamp_waktu_approved' => $now,
                                'stamp_waktu_diapprove_plh' => $now,
                            ]);
                            \Filament\Notifications\Notification::make()
                                ->title('Berhasil!')
                                ->body('Project Report disetujui oleh Executive Director (PLH).')
                                ->success()
                                ->send();
                        }
                        $this->record->refresh();
                    }),

                \Filament\Actions\Action::make('reject_project_report')
                    ->label('Reject Project Report')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->requiresConfirmation()
                    ->visible(function (Model $record) {
                        $user = auth()->user();
                        if (!$user) {
                            return false;
                        }
                        $approval = $record->approvalProjectReport;
                        if (!$approval || !$approval->status_report) {
                            return false;
                        }
                        if ($approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN) {
                            return $user->hasRole('SUPER_ADMIN') || ($user->hasRole('KEPALA_UNIT') && in_array($record->id_organization, $user->organizationIds()));
                        }
                        if ($approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN_KE_PLH) {
                            return $user->hasAnyRole(['PLH', 'SUPER_ADMIN']);
                        }
                        return false;
                    })
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Penolakan')
                            ->placeholder('Masukkan alasan / catatan penolakan Project Report...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function (Model $record, array $data) {
                        $user = auth()->user();
                        $approval = $record->approvalProjectReport;
                        if (!$approval) {
                            return;
                        }
                        $catatan = $data['catatan'] ?? null;
                        $now = now();
                        if ($approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN) {
                            $approval->update([
                                'status_approved' => \App\Enums\StatusApproval::DIREJECT_KEPALA_UNIT,
                                'stamp_waktu_rejected_kepala_unit' => $now,
                                'catatan' => $catatan,
                            ]);
                            \Filament\Notifications\Notification::make()
                                ->title('Ditolak!')
                                ->body('Project Report ditolak oleh Kepala Unit.')
                                ->danger()
                                ->send();
                        } elseif ($approval->status_approved === \App\Enums\StatusApproval::DIAJUKAN_KE_PLH) {
                            $approval->update([
                                'status_approved' => \App\Enums\StatusApproval::DIREJECT_PLH,
                                'stamp_waktu_rejected_plh' => $now,
                                'catatan' => $catatan,
                            ]);
                            \Filament\Notifications\Notification::make()
                                ->title('Ditolak!')
                                ->body('Project Report ditolak oleh Executive Director (PLH).')
                                ->danger()
                                ->send();
                        }
                        $this->record->refresh();
                    }),
            ]),

            \Filament\Actions\Action::make('batalkan_submit_project_report')
                ->label('Batalkan Submit Project Report')
                ->color('danger')
                ->icon('heroicon-o-x-circle')
                ->visible(function (Model $record) {
                    $user = auth()->user();
                    if (!$user || !$user->hasRole('SUPER_ADMIN')) {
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
        ];
    }

    private function canActorSubmitProjectReport(ProgramKerja $record): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        $picActors = \App\Utils\Formater\ProgramKerjaPicPicker::getPicAktor($record);
        $isManajemen = $user->hasRole('MANAJEMEN') && in_array($record->id_organization, $user->organizationIds());

        return $user->hasAnyRole(['PIC', 'PIC_EVENT', 'UNIT', 'MANAJEMEN', 'SUPER_ADMIN'])
            || $picActors->contains(fn ($aktor) => $aktor->employee?->user_id == $user->id)
            || $isManajemen;
    }

    private function projectReportSubmitStatusAllows(ProgramKerja $record): bool
    {
        $approval = $record->approvalProjectReport;
        if (! $approval || ! $approval->status_report) {
            return true;
        }

        return in_array($approval->status_approved, [
            \App\Enums\StatusApproval::PENDING,
            \App\Enums\StatusApproval::DIREJECT_KEPALA_UNIT,
            \App\Enums\StatusApproval::DIREJECT_PLH,
        ]);
    }

    private function projectReportLpjGate(ProgramKerja $record): array
    {
        return LpjBudgetHelper::evaluateProgramKerjaLpjCompletion($record);
    }

    private function projectReportGateMessage(array $gate): ?string
    {
        if ($gate['complete']) {
            return null;
        }

        if ($gate['total'] === 0) {
            return 'Belum dapat disubmit: Program Kerja belum mempunyai event dengan LPJ.';
        }

        $pending = $gate['total'] - $gate['approved'];

        return "Belum dapat disubmit: {$pending} dari {$gate['total']} LPJ belum disetujui penuh (Executive Director).";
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
