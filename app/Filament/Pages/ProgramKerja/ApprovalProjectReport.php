<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Enums\StatusApproval;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ApprovalProjectReport as ApprovalProjectReportModel;
use App\Utils\Database\QueryUtils;
use App\Utils\Formater\ProgramKerjaPicPicker;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ApprovalProjectReport extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = '';

    public function mount()
    {
        $user = auth()->user();
        if ($user?->hasRole('PLH')) {
            $this->activeTab = 'Submitted to ED';
        } else {
            $this->activeTab = 'Submitted';
        }
    }

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected string $view = 'filament.pages.program-kerja.approval-project-report';

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'Approval Project Report';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Approval Project Report';

    protected static ?string $pluralModelLabel = 'Approval Project Report';

    protected static ?string $pluralLabel = 'Approval Project Report';

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $baseQuery = QueryUtils::applyAccessControl(
            ApprovalProjectReportModel::query()->where('status_report', 1),
            'programKerja'
        );

        if ($user->hasRole('KEPALA_UNIT') && ! $user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $baseQuery->where('status_approved', StatusApproval::DIAJUKAN);
        } elseif ($user->hasRole('PLH') && ! $user->hasRole('SUPER_ADMIN')) {
            $baseQuery->where('status_approved', StatusApproval::DIAJUKAN_KE_PLH);
        } elseif ($user->hasRole('SUPER_ADMIN')) {
            $baseQuery->whereIn('status_approved', [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH]);
        } else {
            return null;
        }

        $count = $baseQuery->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total Project Report yang diajukan';
    }

    public function getTabs(): array
    {
        $user = auth()->user();

        if ($user?->hasRole('PLH') && ! $user?->hasRole('SUPER_ADMIN')) {
            return [
                'Submitted to ED' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(
                        QueryUtils::applyAccessControl(ApprovalProjectReportModel::query(), 'programKerja')
                            ->where('status_report', 1)
                            ->where('status_approved', StatusApproval::DIAJUKAN_KE_PLH)
                            ->count()
                    ),
                'Approved' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-check')
                    ->badge(
                        QueryUtils::applyAccessControl(ApprovalProjectReportModel::query(), 'programKerja')
                            ->where('status_report', 1)
                            ->where('status_approved', StatusApproval::DIAPPROVE_PLH)
                            ->count()
                    ),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(
                        QueryUtils::applyAccessControl(ApprovalProjectReportModel::query(), 'programKerja')
                            ->where('status_report', 1)
                            ->where('status_approved', StatusApproval::DIREJECT_PLH)
                            ->count()
                    ),
            ];
        }

        if ($user?->hasRole('SUPER_ADMIN')) {
            return [
                'Submitted' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(
                        ApprovalProjectReportModel::query()
                            ->where('status_report', 1)
                            ->whereIn('status_approved', [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH])
                            ->count()
                    ),
                'Approved' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-check')
                    ->badge(
                        ApprovalProjectReportModel::query()
                            ->where('status_report', 1)
                            ->where('status_approved', StatusApproval::DIAPPROVE_PLH)
                            ->count()
                    ),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(
                        ApprovalProjectReportModel::query()
                            ->where('status_report', 1)
                            ->whereIn('status_approved', [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH])
                            ->count()
                    ),
            ];
        }

        // Default: KEPALA_UNIT
        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(
                    QueryUtils::applyAccessControl(ApprovalProjectReportModel::query(), 'programKerja')
                        ->where('status_report', 1)
                        ->where('status_approved', StatusApproval::DIAJUKAN)
                        ->count()
                ),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(
                    QueryUtils::applyAccessControl(ApprovalProjectReportModel::query(), 'programKerja')
                        ->where('status_report', 1)
                        ->whereIn('status_approved', [StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAPPROVE_PLH])
                        ->count()
                ),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(
                    QueryUtils::applyAccessControl(ApprovalProjectReportModel::query(), 'programKerja')
                        ->where('status_report', 1)
                        ->where('status_approved', StatusApproval::DIREJECT_KEPALA_UNIT)
                        ->count()
                ),
        ];
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();

        $query = QueryUtils::applyAccessControl(
            ApprovalProjectReportModel::query()
                ->where('status_report', 1)
                ->with(['programKerja.organization', 'programKerja.bidang']),
            'programKerja'
        );

        if ($user?->hasRole('PLH') && ! $user?->hasRole('SUPER_ADMIN')) {
            match ($this->activeTab) {
                'Submitted to ED' => $query->where('status_approved', StatusApproval::DIAJUKAN_KE_PLH),
                'Approved' => $query->where('status_approved', StatusApproval::DIAPPROVE_PLH),
                'Rejected' => $query->where('status_approved', StatusApproval::DIREJECT_PLH),
                default => $query->where('status_approved', StatusApproval::DIAJUKAN_KE_PLH),
            };
        } elseif ($user?->hasRole('SUPER_ADMIN')) {
            match ($this->activeTab) {
                'Submitted' => $query->whereIn('status_approved', [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH]),
                'Approved' => $query->where('status_approved', StatusApproval::DIAPPROVE_PLH),
                'Rejected' => $query->whereIn('status_approved', [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH]),
                default => $query->whereIn('status_approved', [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH]),
            };
        } else {
            // Kepala Unit / roles handled by QueryUtils
            match ($this->activeTab) {
                'Submitted' => $query->where('status_approved', StatusApproval::DIAJUKAN),
                'Approved' => $query->whereIn('status_approved', [StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAPPROVE_PLH]),
                'Rejected' => $query->where('status_approved', StatusApproval::DIREJECT_KEPALA_UNIT),
                default => $query->where('status_approved', StatusApproval::DIAJUKAN),
            };
        }

        return $table
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->wrap()
                    ->sortable(),

                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->url(fn (Model $record) => ProgramKerjaResource::getUrl('view-project-report', ['record' => $record->id_program_kerja])),

                TextColumn::make('pic')
                    ->label('PIC')
                    ->getStateUsing(fn (Model $record) => $record->programKerja ? (ProgramKerjaPicPicker::get($record->programKerja) ?? '-') : '-'),

                TextColumn::make('programKerja.tanggal_mulai_rentang_program')
                    ->label('Tanggal Mulai')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('programKerja.tanggal_selesai_rentang_program')
                    ->label('Tanggal Selesai')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('status_approved')
                    ->label('Status Approval')
                    ->badge()
                    ->description(fn (Model $record) => $record->catatan ? "Catatan: {$record->catatan}" : null)
                    ->alignCenter(),

                TextColumn::make('stamp_waktu_diajukan')
                    ->label('Waktu Diajukan')
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['programKerja.organization.nama_organization', 'programKerja.nama_program_kerja', 'pic'],
            ))
            ->recordActions([
                Action::make('lihat_report')
                    ->label('Lihat Report')
                    ->color('info')
                    ->button()
                    ->icon('heroicon-o-eye')
                    ->url(fn (Model $record) => ProgramKerjaResource::getUrl('view-project-report', ['record' => $record->id_program_kerja])),

                Action::make('approve_report')
                    ->label('Approve')
                    ->color('success')
                    ->button()
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(function (Model $record) use ($user) {
                        if ($user->hasRole('SUPER_ADMIN')) {
                            return in_array($record->status_approved, [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH]);
                        }
                        if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApproval::DIAJUKAN) {
                            return in_array($record->programKerja?->id_organization, $user->organizationIds());
                        }
                        if ($user->hasRole('PLH') && $record->status_approved === StatusApproval::DIAJUKAN_KE_PLH) {
                            return true;
                        }
                        return false;
                    })
                    ->action(function (Model $record) use ($user) {
                        $now = now();
                        if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApproval::DIAJUKAN) {
                            $record->update([
                                'status_approved' => StatusApproval::DIAJUKAN_KE_PLH,
                                'status_under_review' => 1,
                                'stamp_waktu_under_review' => $now,
                                'stamp_waktu_diapprove_kepala_unit' => $now,
                                'stamp_waktu_diajukan_ke_plh' => $now,
                            ]);
                            Notification::make()->title('Berhasil!')->body('Project Report disetujui Kepala Unit dan diajukan ke Executive Director (PLH).')->success()->send();
                        } elseif (($user->hasRole('PLH') || $user->hasRole('SUPER_ADMIN')) && $record->status_approved === StatusApproval::DIAJUKAN_KE_PLH) {
                            $record->update([
                                'status_approved' => StatusApproval::DIAPPROVE_PLH,
                                'stamp_waktu_approved' => $now,
                                'stamp_waktu_diapprove_plh' => $now,
                            ]);
                            Notification::make()->title('Berhasil!')->body('Project Report disetujui oleh Executive Director (PLH).')->success()->send();
                        } elseif ($user->hasRole('SUPER_ADMIN') && $record->status_approved === StatusApproval::DIAJUKAN) {
                            $record->update([
                                'status_approved' => StatusApproval::DIAJUKAN_KE_PLH,
                                'status_under_review' => 1,
                                'stamp_waktu_under_review' => $now,
                                'stamp_waktu_diapprove_kepala_unit' => $now,
                                'stamp_waktu_diajukan_ke_plh' => $now,
                            ]);
                            Notification::make()->title('Berhasil!')->body('Project Report disetujui dan diajukan ke Executive Director (PLH).')->success()->send();
                        }
                    }),

                Action::make('reject_report')
                    ->label('Reject')
                    ->color('danger')
                    ->button()
                    ->icon('heroicon-o-x-circle')
                    ->requiresConfirmation()
                    ->visible(function (Model $record) use ($user) {
                        if ($user->hasRole('SUPER_ADMIN')) {
                            return in_array($record->status_approved, [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH]);
                        }
                        if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApproval::DIAJUKAN) {
                            return in_array($record->programKerja?->id_organization, $user->organizationIds());
                        }
                        if ($user->hasRole('PLH') && $record->status_approved === StatusApproval::DIAJUKAN_KE_PLH) {
                            return true;
                        }
                        return false;
                    })
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Penolakan')
                            ->placeholder('Masukkan catatan / alasan penolakan Project Report...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function (Model $record, array $data) {
                        $catatan = $data['catatan'] ?? null;
                        $now = now();
                        if ($record->status_approved === StatusApproval::DIAJUKAN) {
                            $record->update([
                                'status_approved' => StatusApproval::DIREJECT_KEPALA_UNIT,
                                'stamp_waktu_rejected_kepala_unit' => $now,
                                'catatan' => $catatan,
                            ]);
                            Notification::make()->title('Ditolak!')->body('Project Report ditolak oleh Kepala Unit.')->danger()->send();
                        } elseif ($record->status_approved === StatusApproval::DIAJUKAN_KE_PLH) {
                            $record->update([
                                'status_approved' => StatusApproval::DIREJECT_PLH,
                                'stamp_waktu_rejected_plh' => $now,
                                'catatan' => $catatan,
                            ]);
                            Notification::make()->title('Ditolak!')->body('Project Report ditolak oleh Executive Director (PLH).')->danger()->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_approve')
                        ->label('Approve Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records) use ($user) {
                            $now = now();
                            $count = 0;
                            foreach ($records as $record) {
                                if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApproval::DIAJUKAN) {
                                    $record->update([
                                        'status_approved' => StatusApproval::DIAJUKAN_KE_PLH,
                                        'status_under_review' => 1,
                                        'stamp_waktu_under_review' => $now,
                                        'stamp_waktu_diapprove_kepala_unit' => $now,
                                        'stamp_waktu_diajukan_ke_plh' => $now,
                                    ]);
                                    $count++;
                                } elseif (($user->hasRole('PLH') || $user->hasRole('SUPER_ADMIN')) && $record->status_approved === StatusApproval::DIAJUKAN_KE_PLH) {
                                    $record->update([
                                        'status_approved' => StatusApproval::DIAPPROVE_PLH,
                                        'stamp_waktu_approved' => $now,
                                        'stamp_waktu_diapprove_plh' => $now,
                                    ]);
                                    $count++;
                                }
                            }
                            Notification::make()->title("{$count} Project Report berhasil diapprove.")->success()->send();
                        }),
                ]),
            ]);
    }
}
