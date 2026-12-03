<?php

namespace App\Filament\Pages\Event;

use App\Enums\ReviewNoteType;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\ApprovalLpj as ApprovalLpjModel;
use App\Services\ReviewNotes\ReviewNoteService;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Event\SuperAdminLpjStatusHelper;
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
use Filament\Tables\Table;
use App\Filament\Filters\BulanSelectFilter;
use App\Filament\Filters\OrganizationSelectFilter;
use App\Filament\Filters\QuartalSelectFilter;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ApprovalLpj extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = '';

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public function mount()
    {
        $user = auth()->user();
        if ($user?->hasRole('KEUANGAN')) {
            $this->activeTab = 'Submitted to Finance';
        } elseif ($user?->hasRole('PLH')) {
            $this->activeTab = 'Eskalasi ED';
        } else {
            $this->activeTab = 'Submitted';
        }
    }

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    /**
     * Hak tambah catatan = hak approve/reject pada status berjalan.
     * Fail-closed: user/record null atau status tak sesuai -> false.
     */
    private function canModerateLpj($user, $record): bool
    {
        if (! $user || ! $record) {
            return false;
        }

        if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApprovalProposal::DIAJUKAN) {
            return true;
        }

        if ($user->hasRole('KEUANGAN') && $record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
            return true;
        }

        if ($user->hasRole('PLH') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
            return true;
        }

        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected string $view = 'filament.pages.event.approval-lpj';

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'LPJ Approval';

    protected static ?int $navigationSort = 4;

    protected static ?string $pluralModelLabel = 'LPJ approval';

    protected static ?string $pluralLabel = 'LPJ approval';

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        $query = ApprovalLpjModel::query();
        if ($user->hasRole('KEUANGAN')) {
            $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
        } elseif ($user->hasRole('PLH')) {
            $query->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR);
        } elseif ($user->hasRole('KEPALA_UNIT')) {
            $query->where('status_approved', StatusApprovalProposal::DIAJUKAN)
                ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                    $q->whereIn('id_organization', $user->organizationIds());
                });
        } else {
            return null;
        }

        $count = $query->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total LPJ Event yang diajukan';
    }

    public function getTabs(): array
    {
        $user = auth()->user();

        if ($user->hasRole('KEUANGAN')) {
            return [
                'Submitted to Finance' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)->count()),
                'Eskalasi ED' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)->count()),
                'Approved' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-check')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)->count()),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE)->count()),
            ];
        }

        if ($user->hasRole('PLH')) {
            return [
                'Eskalasi ED' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)->count()),
                'Approved' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-check')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)->count()),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR)->count()),
            ];
        }

        // Default: Kepala Unit
        $orgIds = $user?->organizationIds() ?? ($user?->id_organization ? [$user->id_organization] : []);
        $applyOrgFilter = function ($q) use ($user, $orgIds) {
            if ($user && !$user->hasAnyRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN'])) {
                $q->whereIn('id_organization', $orgIds);
            }
        };

        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(
                    ApprovalLpjModel::query()
                        ->where('status_approved', StatusApprovalProposal::DIAJUKAN)
                        ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', $applyOrgFilter)
                        ->count()
                ),
            'Submitted to Finance' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(
                    ApprovalLpjModel::query()
                        ->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                        ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', $applyOrgFilter)
                        ->count()
                ),
            'Eskalasi ED' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(
                    ApprovalLpjModel::query()
                        ->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
                        ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', $applyOrgFilter)
                        ->count()
                ),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(
                    ApprovalLpjModel::query()
                        ->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)
                        ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', $applyOrgFilter)
                        ->count()
                ),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(
                    ApprovalLpjModel::query()
                        ->whereIn('status_approved', StatusApprovalProposal::rejected())
                        ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', $applyOrgFilter)
                        ->count()
                ),
        ];
    }

    public function table(Table $table): Table
    {
        $query = ApprovalLpjModel::with([
            'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalFrekuensi.employee',
            'tanggalFrekuensi.tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
        ]);

        $user = auth()->user();

        if ($user?->hasRole('KEUANGAN')) {
            match ($this->activeTab) {
                'Submitted to Finance' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
                'Eskalasi ED' => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR),
                'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE),
                default => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
            };
        } elseif ($user?->hasRole('PLH')) {
            match ($this->activeTab) {
                'Eskalasi ED' => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR),
                'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR),
                default => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR),
            };
        } else {
            // Kepala Unit
            $orgIds = $user?->organizationIds() ?? ($user?->id_organization ? [$user->id_organization] : []);
            if ($user && !$user->hasAnyRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN'])) {
                $query->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->whereIn('id_organization', $orgIds));
            }

            match ($this->activeTab) {
                'Submitted' => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN),
                'Submitted to Finance' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
                'Eskalasi ED' => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR),
                'Rejected' => $query->whereIn('status_approved', StatusApprovalProposal::rejected()),
                default => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN),
            };
        }

        return $table
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->wrap(),
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->url(function ($record) {
                        return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id_tgl_frekuensi]);
                    })
                    ->description('Buka LPJ')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensi.employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggalFrekuensi.tanggal_mulai')
                    ->state(function (Model $record) {
                        $frequency = $record->tanggalFrekuensi;

                        return $frequency ? DisplayJadwalPelaksanaan::getDetailSchedule($frequency)['start'] : null;
                    })
                    ->date('d F Y')
                    ->alignCenter()
                    ->label('Tanggal pelaksanaan')
                    ->sortable(),
                \App\Utils\Event\EventBudgetDetailsHelper::getPreparationBudgetTableColumn(),
                \App\Utils\Event\EventBudgetDetailsHelper::getLpjTableColumn(),
                TextColumn::make('status_approved')
                    ->label('Status approval')
                    ->description(fn(Model $record) => $record->status_approved?->isRejected() && !empty($record->catatan) ? "Catatan: {$record->catatan}" : null)
                    ->alignCenter(),
                TextColumn::make('sisa_hari_approval')
                    ->label('Sisa Hari Approval')
                    ->badge()
                    ->alignCenter()
                    ->state(function (Model $record) {
                        if ($record->status_approved?->isRejected()) {
                            return 'Rejected';
                        }
                        if ($record->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
                            return 'Sudah diapprove';
                        }

                        if ($record->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            $state = $record->tanggalFrekuensi?->lpj_submitted_at;
                            if (!$state) return '-';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysText(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                                fn($rec) => $rec->status_approved !== StatusApprovalProposal::DIAJUKAN
                            );
                        } elseif ($record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            $state = $record->stamp_waktu_under_review;
                            if (!$state) return '-';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysText(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_FINANCE,
                                fn($rec) => $rec->status_approved !== StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT
                            );
                        } elseif ($record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            $state = $record->stamp_waktu_approved;
                            if (!$state) return '-';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysText(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                                fn($rec) => $rec->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR
                            );
                        }

                        return '-';
                    })
                    ->color(function (Model $record) {
                        if ($record->status_approved?->isRejected()) {
                            return 'danger';
                        }
                        if ($record->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
                            return 'success';
                        }

                        if ($record->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            $state = $record->tanggalFrekuensi?->lpj_submitted_at;
                            if (!$state) return 'gray';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysColor(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                                fn($rec) => $rec->status_approved !== StatusApprovalProposal::DIAJUKAN
                            );
                        } elseif ($record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            $state = $record->stamp_waktu_under_review;
                            if (!$state) return 'gray';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysColor(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_FINANCE,
                                fn($rec) => $rec->status_approved !== StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT
                            );
                        } elseif ($record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            $state = $record->stamp_waktu_approved;
                            if (!$state) return 'gray';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysColor(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                                fn($rec) => $rec->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR
                            );
                        }
                        return 'gray';
                    })
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan', 'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja', 'tanggalFrekuensi.employee.nama'],
                optionalColumns: ['tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja', 'tanggalFrekuensi.employee.nama'],
            ))
            ->filters([
                OrganizationSelectFilter::make()
                    ->forRelationship('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', 'id_organization'),
                QuartalSelectFilter::make()
                    ->forRelationship('tanggalFrekuensi', 'tanggal_mulai')
                    ->withoutDefault(),
                BulanSelectFilter::make()
                    ->forEventSchedule('tanggalFrekuensi', 'tanggal_mulai'),
            ])
            ->recordActions([
                Action::make('approve_lpj')
                    ->label('Approve LPJ')
                    ->color('success')
                    ->button()
                    ->modalWidth('3xl')
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(function ($record) use ($user) {
                        if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            return true;
                        }
                        if ($user->hasRole('KEUANGAN') && $record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            return true;
                        }
                        if ($user->hasRole('PLH') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            return true;
                        }
                        return false;
                    })
                    ->schema(function ($record) use ($user) {
                        if ($user->hasRole('KEUANGAN') && $record->tanggalFrekuensi) {
                            return \App\Filament\Components\Schema\SisaCashInSchema::make($record->tanggalFrekuensi);
                        }

                        return [];
                    })
                    ->action(function ($record, array $data) use ($user) {
                        if ($user->hasRole('KEPALA_UNIT')) {
                            $hasBudget = $record->tanggalFrekuensi
                                ? (\App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($record->tanggalFrekuensi) > 0)
                                : false;

                            if ($hasBudget) {
                                $record->update([
                                    'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                                    'stamp_waktu_under_review' => now(),
                                    'catatan' => null,
                                ]);
                            } else {
                                $record->update([
                                    'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                                    'stamp_waktu_under_review' => now(),
                                    'stamp_waktu_approved' => now(),
                                    'stamp_waktu_executive_director' => now(),
                                    'catatan' => null,
                                ]);
                            }
                        } elseif ($user->hasRole('KEUANGAN')) {
                            // KEUANGAN approve -> eskalasi ke PLH (Executive Director).
                            // CashIn sisa budget / Defisit & sisa pencairan diproses di sini oleh Keuangan.
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                                'stamp_waktu_approved' => now(),
                            ]);

                            if ($record->tanggalFrekuensi) {
                                \App\Utils\Budget\LpjBudgetHelper::processSisaCashInOnApprove($record->tanggalFrekuensi, $data);
                                \App\Utils\Budget\LpjBudgetHelper::processDefisitOnApprove($record->tanggalFrekuensi, $data);
                            }
                        } elseif ($user->hasRole('PLH')) {
                            // PLH approve -> terminal.
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                                'stamp_waktu_executive_director' => now(),
                            ]);
                        }

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('LPJ berhasil diapprove.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject_lpj')
                    ->label('Reject LPJ')
                    ->color('danger')
                    ->button()
                    ->icon('heroicon-o-x-circle')
                    ->requiresConfirmation()
                    ->visible(function ($record) use ($user) {
                        if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            return true;
                        }
                        if ($user->hasRole('KEUANGAN') && $record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            return true;
                        }
                        if ($user->hasRole('PLH') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            return true;
                        }
                        return false;
                    })
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Penolakan')
                            ->placeholder('Masukkan catatan penolakan LPJ...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function ($record, array $data) use ($user) {
                        $catatan = $data['catatan'] ?? null;

                        if ($user->hasRole('KEPALA_UNIT')) {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                                'catatan' => $catatan,
                            ]);
                        } elseif ($user->hasRole('KEUANGAN')) {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'catatan' => $catatan,
                            ]);
                            if ($record->tanggalFrekuensi) {
                                \App\Utils\Budget\LpjBudgetHelper::rollbackSisaCashInOnReject($record->tanggalFrekuensi);
                                \App\Utils\Budget\LpjBudgetHelper::rollbackDefisitOnReject($record->tanggalFrekuensi);
                            }
                        } elseif ($user->hasRole('PLH')) {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                                'catatan' => $catatan,
                            ]);
                            if ($record->tanggalFrekuensi) {
                                \App\Utils\Budget\LpjBudgetHelper::rollbackSisaCashInOnReject($record->tanggalFrekuensi);
                                \App\Utils\Budget\LpjBudgetHelper::rollbackDefisitOnReject($record->tanggalFrekuensi);
                            }
                        }

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('LPJ berhasil direject.')
                            ->danger()
                            ->send();
                    }),
                Action::make('tambah_catatan_lpj')
                    ->label('Lihat / Tambah Catatan')
                    ->color('info')
                    ->button()
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->modalHeading('Catatan LPJ')
                    ->modalDescription('Riwayat di bawah. Catatan baru tidak mengubah status LPJ; catatan diteruskan ke PIC melalui Pusat Notifikasi.')
                    ->modalWidth('2xl')
                    ->visible(fn ($record) => $this->canModerateLpj(auth()->user(), $record))
                    ->modalContent(fn ($record) => view('filament.components.unified-review-thread', [
                        'notes' => app(\App\Services\Lpj\LpjCatatanResolver::class)->history($record),
                    ]))
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan')
                            ->placeholder('Tulis catatan untuk PIC/pelaksana event...')
                            ->rows(4)
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function ($record, array $data) {
                        $user = auth()->user();
                        $catatan = trim((string) ($data['catatan'] ?? ''));

                        if ($catatan === '' || ! $this->canModerateLpj($user, $record)) {
                            Notification::make()
                                ->title('Gagal menyimpan catatan')
                                ->body('Anda tidak berhak menambahkan catatan pada LPJ ini.')
                                ->danger()
                                ->send();
                            return;
                        }

                        app(ReviewNoteService::class)->createNote(
                            notable: $record,
                            note: $catatan,
                            type: ReviewNoteType::GENERAL_NOTE,
                            section: 'lpj',
                        );

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Catatan LPJ tersimpan dan diteruskan ke Pusat Notifikasi.')
                            ->success()
                            ->send();
                    }),
                Action::make('ubah_status_lpj_super_admin')
                    ->label('Ubah Status (Super Admin)')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('warning')
                    ->button()
                    ->visible(fn() => SuperAdminLpjStatusHelper::canManageStatus())
                    ->modalHeading('Ubah Status LPJ Event (Super Admin)')
                    ->modalDescription('Fitur khusus Super Admin untuk mengubah status persetujuan LPJ, mengembalikan ke draft/pending, atau melakukan reject dengan catatan revisi.')
                    ->modalWidth('2xl')
                    ->schema([
                        \Filament\Forms\Components\Select::make('target_status')
                            ->label('Pilih Status Target LPJ')
                            ->options(SuperAdminLpjStatusHelper::getStatusOptions())
                            ->default(fn($record) => SuperAdminLpjStatusHelper::getCurrentStatusValue($record->tanggalFrekuensi))
                            ->required()
                            ->live(),
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Perubahan / Alasan Reject')
                            ->placeholder('Masukkan catatan (wajib diisi jika status reject)...')
                            ->default(fn($record) => $record->catatan)
                            ->rows(3)
                            ->required(fn(Get $get) => SuperAdminLpjStatusHelper::isRejectStatus($get('target_status')))
                            ->helperText('Catatan wajib diisi jika status yang dipilih adalah Reject.'),
                    ])
                    ->action(function (array $data, $record) {
                        $frekuensi = $record->tanggalFrekuensi;
                        if (! $frekuensi) {
                            Notification::make()
                                ->title('Gagal Mengubah Status')
                                ->body('Data frekuensi pelaksanaan kegiatan tidak ditemukan.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $result = SuperAdminLpjStatusHelper::updateStatus(
                            $frekuensi,
                            $data['target_status'],
                            $data['catatan'] ?? null,
                            auth()->user()
                        );

                        if ($result['success']) {
                            Notification::make()
                                ->title('Berhasil!')
                                ->body($result['message'])
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Gagal Mengubah Status')
                                ->body($result['message'])
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
