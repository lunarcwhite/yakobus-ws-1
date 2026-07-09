<?php

namespace App\Filament\Pages\Event;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Models\ApprovalProposal;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\PenjadwalanHariLibur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonPeriod;
use App\Models\QuartalDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use App\Utils\Event\EventPlanningHelper;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\HtmlString;

class ApprovalEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = '';

    public function mount()
    {
        $user = auth()->user();
        if ($user?->hasRole('PLH')) {
            $this->activeTab = 'Eskalasi ED';
        } elseif ($user?->hasRole('YAYASAN')) {
            $this->activeTab = 'Eskalasi Yayasan';
        } else {
            $this->activeTab = 'Submited';
        }
    }

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentPlus;

    protected string $view = 'filament.pages.event.approval-event';

    protected static string|UnitEnum|null $navigationGroup = 'Planning Proposal Approval';

    protected static ?string $navigationLabel = 'Event Approval';

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'Event approval';

    protected static ?string $pluralLabel = 'Event approval';

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        $query = ApprovalProposal::query();
        if ($user->hasRole('KEUANGAN')) {
            $query->whereIn('status_approved', StatusApprovalProposal::pendingFinance());
        } elseif ($user->hasRole('PLH')) {
            $query->whereIn('status_approved', StatusApprovalProposal::pendingED());
        } elseif ($user->hasRole('YAYASAN')) {
            $query->whereIn('status_approved', StatusApprovalProposal::pendingYayasan());
        } else {
            return null;
        }

        $count = $query->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total event budget submissions';
    }

    public function getTabs(): array
    {
        $user = auth()->user();

        if ($user?->hasRole('PLH')) {
            return [
                'ED Escalation' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(ApprovalProposal::query()->whereIn('status_approved', StatusApprovalProposal::pendingED())->count()),
                'Approved' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-check')
                    ->badge(ApprovalProposal::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE)->count()),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(ApprovalProposal::query()->whereIn('status_approved', [StatusApprovalProposal::DIREJECT_FINANCE, StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR, StatusApprovalProposal::DIREJECT_YAYASAN])->count()),
            ];
        }

        if ($user?->hasRole('YAYASAN')) {
            return [
                'Foundation Escalation' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(ApprovalProposal::query()->whereIn('status_approved', StatusApprovalProposal::pendingYayasan())->count()),
                'Approved' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-check')
                    ->badge(ApprovalProposal::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE)->count()),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(ApprovalProposal::query()->whereIn('status_approved', [StatusApprovalProposal::DIREJECT_FINANCE, StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR, StatusApprovalProposal::DIREJECT_YAYASAN])->count()),
            ];
        }

        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(ApprovalProposal::query()->whereIn('status_approved', StatusApprovalProposal::pendingFinance())->count()),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(ApprovalProposal::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE)->count()),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(ApprovalProposal::query()->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE)->count()),
        ];
    }

    public function table(Table $table): Table
    {
        $query = ApprovalProposal::with([
            'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
            'tanggalPelaksanaanKegiatan.employee',
            'tanggalPelaksanaanKegiatan.programKerja',
            'programKerja.organization'
        ]);

        $user = auth()->user();

        if ($user?->hasRole('PLH')) {
            match ($this->activeTab) {
                'ED Escalation' => $query->whereIn('status_approved', StatusApprovalProposal::pendingED()),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE),
                'Rejected' => $query->whereIn('status_approved', [StatusApprovalProposal::DIREJECT_FINANCE, StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR, StatusApprovalProposal::DIREJECT_YAYASAN]),
                default => $query->whereIn('status_approved', StatusApprovalProposal::pendingED()),
            };
        } elseif ($user?->hasRole('YAYASAN')) {
            match ($this->activeTab) {
                'Foundation Escalation' => $query->whereIn('status_approved', StatusApprovalProposal::pendingYayasan()),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE),
                'Rejected' => $query->whereIn('status_approved', [StatusApprovalProposal::DIREJECT_FINANCE, StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR, StatusApprovalProposal::DIREJECT_YAYASAN]),
                default => $query->whereIn('status_approved', StatusApprovalProposal::pendingYayasan()),
            };
        } else {
            // Keuangan (default)
            match ($this->activeTab) {
                'Submitted' => $query->whereIn('status_approved', StatusApprovalProposal::pendingFinance()),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE),
                'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE),
                default => $query->whereIn('status_approved', StatusApprovalProposal::pendingFinance()),
            };
        }

        return $table
            ->query($query)
            ->striped()
            ->columns([
                EventPlanningHelper::getRuleBisnisColumn(true),
                \App\Utils\Event\EventScheduleConflictHelper::getConflictTableColumn(),
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->wrap(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->url(function ($record) {
                        return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]);
                    })
                    ->description('View event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('view', ['record' => $record->tanggalPelaksanaanKegiatan->id_program_kerja]);
                    })
                    ->description('View project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggalPelaksanaanKegiatan.tanggal_mulai_kegiatan')
                    ->date('d M Y')
                    ->alignCenter()
                    ->label('Implementation date')
                    ->sortable(),
                \App\Utils\Event\EventBudgetDetailsHelper::getBudgetTableColumn(),
                \App\Utils\Event\ApprovalDeadlineHelper::getSlaColumn(
                    'stamp_diapprove_kepala_unit',
                    7,
                    StatusApprovalProposal::DIREJECT_FINANCE,
                    fn($rec) => $rec->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE
                ),
                TextColumn::make('status_approved')
                    ->label('Approval status')
                    ->alignCenter()
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->relationship('programKerja.organization', 'nama_organization'),
                EventPlanningHelper::getQuartalFilter()
            ])
            ->recordActions([
                Action::make('submit_event')
                    ->label('Approve event')
                    ->color('info')
                    ->button()
                    ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                    ->requiresConfirmation()
                    ->tooltip('Approve event')
                    ->modalDescription('Approve event')
                    ->visible(fn($record) => auth()->user()->hasRole('KEUANGAN') && $record->status_approved?->isPendingFinance() && !\App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($record->programKerja?->id_organization)['exceeds'])
                    ->action(function ($record) {
                        $data = [
                            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                            'stamp_waktu_approved' => now()
                        ];

                        // Buat data approval
                        $record->update($data);

                        // Salin data ke frekuensi pertama setelah di approve finance
                        EventPlanningHelper::copyDataToFirstFrekuensi($record->tanggalPelaksanaanKegiatan);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Success!')
                            ->body('Proposal successfully approved.')
                            ->success()
                            ->send();
                    }),
                Action::make('eskalasi_ke_ed')
                    ->label('Escalate to Executive Director (ED)')
                    ->color('warning')
                    ->button()
                    ->icon('heroicon-o-arrow-up-circle')
                    ->requiresConfirmation()
                    ->visible(fn($record) => auth()->user()->hasRole('KEUANGAN') && $record->status_approved?->isPendingFinance() && \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($record->programKerja?->id_organization)['exceeds'])
                    ->action(function ($record) {
                        $record->update([
                            'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                            'stamp_waktu_under_review' => now(),
                        ]);

                        Notification::make()
                            ->title('Success!')
                            ->body('Proposal successfully escalated to Executive Director (ED).')
                            ->warning()
                            ->send();
                    }),
                Action::make('eskalasi_ke_yayasan')
                    ->label('Escalate to Foundation')
                    ->color('warning')
                    ->button()
                    ->icon('heroicon-o-arrow-up-circle')
                    ->requiresConfirmation()
                    ->visible(fn($record) => auth()->user()->hasRole('PLH') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
                    ->action(function ($record) {
                        $record->update([
                            'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_YAYASAN,
                            'stamp_waktu_under_review' => now(),
                        ]);

                        Notification::make()
                            ->title('Success!')
                            ->body('Proposal successfully escalated to Foundation.')
                            ->warning()
                            ->send();
                    }),
                Action::make('approve_yayasan')
                    ->label('Approve event')
                    ->color('success')
                    ->button()
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Event Proposal (Foundation)')
                    ->modalDescription(function ($record) {
                        $event = $record->tanggalPelaksanaanKegiatan;
                        $totalBudget = (float) $event?->anggaranProgramKerja()->sum('total_budget_line');
                        $org = $record->programKerja?->organization;
                        $baseline = $org ? (float) $org->anggaran_organization : 0.0;
                        if ($baseline <= 0 && $org) {
                            $baseline = \App\Utils\Budget\UnitBudgetCalculationHelper::getDesignTotalBudget($org->id);
                        }
                        $newBaseline = $baseline + $totalBudget;
                        return new HtmlString(
                            '<div style="font-family: inherit; font-size: 14px; line-height: 1.5; text-align: left;">' .
                                '<p style="font-weight: 500; margin-bottom: 12px; color: currentColor;">Approving this proposal will increase the Unit/Division Budget Baseline:</p>' .
                                '<table style="width: 100%; border-collapse: collapse; text-align: left; margin-top: 8px; margin-bottom: 8px;">' .
                                '<tbody>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Event Name:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($event->nama_kegiatan) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">PIC Name:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($event?->employee?->nama) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Project Name:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($event?->programKerja?->nama_program_kerja) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Unit / Division:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($org?->nama_organization) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Event Budget:</td><td style="padding: 6px 0; font-weight: 600; color: #38a169;">Rp ' . number_format($totalBudget, 0, ',', '.') . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Current Baseline:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">Rp ' . number_format($baseline, 0, ',', '.') . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">New Baseline (After Approval):</td><td style="padding: 6px 0; font-weight: 600; color: #3182ce;">Rp ' . number_format($newBaseline, 0, ',', '.') . '</td></tr>' .
                                '</tbody>' .
                                '</table>' .
                                '<p style="font-size: 12px; color: #a0aec0; margin-top: 12px;">This action cannot be undone automatically.</p>' .
                                '</div>'
                        );
                    })
                    ->visible(fn($record) => auth()->user()->hasRole('YAYASAN') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_YAYASAN)
                    ->action(function ($record) {
                        $totalBudget = (float) $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja()->sum('total_budget_line');
                        $org = $record->programKerja?->organization;

                        DB::transaction(function () use ($record, $org, $totalBudget) {
                            if ($org) {
                                $org->anggaran_organization += $totalBudget;
                                $org->save();
                            }

                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                'stamp_waktu_approved' => now(),
                            ]);

                            EventPlanningHelper::copyDataToFirstFrekuensi($record->tanggalPelaksanaanKegiatan);
                        });

                        Notification::make()
                            ->title('Success!')
                            ->body('Proposal successfully approved by Foundation and unit baseline increased.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject_event')
                    ->label('Reject event')
                    ->color('danger')
                    ->button()
                    ->icon('heroicon-o-x-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Reject event')
                    ->requiresConfirmation()
                    ->modalDescription('Reject event')
                    ->visible(
                        fn($record) => (auth()->user()->hasRole('KEUANGAN') && $record->status_approved?->isPendingFinance()) ||
                            (auth()->user()->hasRole('PLH') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) ||
                            (auth()->user()->hasRole('YAYASAN') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_YAYASAN)
                    )
                    ->action(function ($record) {
                        $user = auth()->user();
                        $status = StatusApprovalProposal::DIREJECT_FINANCE;
                        $notifBody = '';

                        if ($user->hasRole('PLH')) {
                            $status = StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR;
                            $notifBody = 'Proposal rejected by Executive Director (ED) (PIC & Unit Head notified).';
                        } elseif ($user->hasRole('YAYASAN')) {
                            $status = StatusApprovalProposal::DIREJECT_YAYASAN;
                            $notifBody = 'Proposal rejected by Foundation (PIC, Unit Head & Executive Director (ED) notified).';
                        } else {
                            $notifBody = 'Proposal rejected by Finance (PIC & Unit Head notified).';
                        }

                        $record->update([
                            'status_approved' => $status,
                        ]);

                        Notification::make()
                            ->title('Success!')
                            ->body($notifBody)
                            ->warning()
                            ->send();
                    }),
            ])
            ->defaultSort('stamp_diapprove_kepala_unit', 'desc');
    }
}
