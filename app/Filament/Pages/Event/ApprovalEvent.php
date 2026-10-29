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
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Models\ApprovalProposal;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Organization;
use App\Models\PenjadwalanHariLibur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonPeriod;
use App\Models\QuartalDate;
use App\Utils\Event\DisplayJadwalPelaksanaan;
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
            $this->activeTab = 'Submitted';
        }
    }

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentPlus;

    protected string $view = 'filament.pages.event.approval-event';

    protected static string|UnitEnum|null $navigationGroup = 'Approval Proposal Perencanaan';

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
        return 'Total event budget yang diajukan';
    }

    public function getTabs(): array
    {
        $user = auth()->user();

        if ($user?->hasRole('PLH')) {
            return [
                'Eskalasi ED' => Tab::make()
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
                'Eskalasi Yayasan' => Tab::make()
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
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'programKerja.organization'
        ]);

        $user = auth()->user();

        if ($user?->hasRole('PLH')) {
            match ($this->activeTab) {
                'Eskalasi ED' => $query->whereIn('status_approved', StatusApprovalProposal::pendingED()),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE),
                'Rejected' => $query->whereIn('status_approved', [StatusApprovalProposal::DIREJECT_FINANCE, StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR, StatusApprovalProposal::DIREJECT_YAYASAN]),
                default => $query->whereIn('status_approved', StatusApprovalProposal::pendingED()),
            };
        } elseif ($user?->hasRole('YAYASAN')) {
            match ($this->activeTab) {
                'Eskalasi Yayasan' => $query->whereIn('status_approved', StatusApprovalProposal::pendingYayasan()),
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
                        $organization = $record->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization;
                        if (in_array($organization, ['YAYASAN', 'GA'])) {
                            return TanggalPelaksanaanKegiatanResource::getUrl('view-project-manajemen', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]);
                        }
                        return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]);
                    })
                    ->description('Lihat event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->url(function ($record) {
                        $organization = $record->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization;
                        if (in_array($organization, ['YAYASAN', 'GA'])) {
                            return TanggalPelaksanaanKegiatanResource::getUrl('view-project-manajemen', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]);
                        }
                        return ProgramKerjaResource::getUrl('view', ['record' => $record->tanggalPelaksanaanKegiatan->id_program_kerja]);
                    })
                    ->description('Lihat project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC'),
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Frekuensi Pelaksanaan')
                    ->state(fn($record) => DisplayJadwalPelaksanaan::fetch($record->tanggalPelaksanaanKegiatan))
                    ->color(fn($record) => DisplayJadwalPelaksanaan::getColor($record->tanggalPelaksanaanKegiatan))
                    ->tooltip(fn($record) => DisplayJadwalPelaksanaan::getTooltip($record->tanggalPelaksanaanKegiatan))
                    ->bulleted()
                    ->listWithLineBreaks(),
                \App\Utils\Event\EventBudgetDetailsHelper::getBudgetTableColumn(),
                \App\Utils\Event\ApprovalDeadlineHelper::getSlaColumn(
                    'stamp_diapprove_kepala_unit',
                    7,
                    StatusApprovalProposal::DIREJECT_FINANCE,
                    fn($rec) => $rec->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE
                ),
                TextColumn::make('status_approved')
                    ->label('Status approval')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->alignCenter()
            ])
            ->tap(fn(Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'programKerja.nama_program_kerja', 'tanggalPelaksanaanKegiatan.employee.nama'],
                optionalColumns: ['programKerja.nama_program_kerja'],
            ))
            ->filters([
                OrganizationSelectFilter::make()
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if (!empty($value)) {
                            return $query->where(function (Builder $sub) use ($value) {
                                $sub->whereHas('programKerja', function (Builder $q) use ($value) {
                                    $q->where('id_organization', $value);
                                })->orWhereHas('tanggalPelaksanaanKegiatan.programKerja', function (Builder $q) use ($value) {
                                    $q->where('id_organization', $value);
                                });
                            });
                        }

                        return $query;
                    }),
                \App\Filament\Filters\QuartalSelectFilter::make()
                    ->forRelationship('tanggalPelaksanaanKegiatan', 'tanggal_mulai_kegiatan')
                    ->withoutDefault()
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
                            ->title('Berhasil!')
                            ->body('Proposal berhasil diapprove.')
                            ->success()
                            ->send();
                    }),
                Action::make('eskalasi_ke_ed')
                    ->label('Eskalasi ke Executive Director')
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
                            ->title('Berhasil!')
                            ->body('Proposal berhasil dieskalasikan ke Executive Director.')
                            ->warning()
                            ->send();
                    }),
                Action::make('eskalasi_ke_yayasan')
                    ->label('Eskalasi ke Yayasan')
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
                            ->title('Berhasil!')
                            ->body('Proposal berhasil dieskalasikan ke Yayasan.')
                            ->warning()
                            ->send();
                    }),
                Action::make('approve_yayasan')
                    ->label('Approve event')
                    ->color('success')
                    ->button()
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Proposal Event (Yayasan)')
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
                                '<p style="font-weight: 500; margin-bottom: 12px; color: currentColor;">Menyetujui proposal ini akan meningkatkan Baseline Anggaran Unit/Divisi:</p>' .
                                '<table style="width: 100%; border-collapse: collapse; text-align: left; margin-top: 8px; margin-bottom: 8px;">' .
                                '<tbody>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Nama Event:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($event->nama_kegiatan) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Nama PIC:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($event?->employee?->nama) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Nama Project:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($event?->programKerja?->nama_program_kerja) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Unit / Division:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($org?->nama_organization) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Budget Event:</td><td style="padding: 6px 0; font-weight: 600; color: #38a169;">Rp ' . number_format($totalBudget, 0, ',', '.') . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Baseline Saat Ini:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">Rp ' . number_format($baseline, 0, ',', '.') . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Baseline Baru (Setelah Approve):</td><td style="padding: 6px 0; font-weight: 600; color: #3182ce;">Rp ' . number_format($newBaseline, 0, ',', '.') . '</td></tr>' .
                                '</tbody>' .
                                '</table>' .
                                '<p style="font-size: 12px; color: #a0aec0; margin-top: 12px;">Tindakan ini tidak dapat dibatalkan secara otomatis.</p>' .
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
                            ->title('Berhasil!')
                            ->body('Proposal berhasil diapprove oleh Yayasan dan baseline unit dinaikkan.')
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
                    ->modalDescription('Reject event dan berikan catatan')
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Reject')
                            ->required(),
                    ])
                    ->visible(
                        fn($record) => (auth()->user()->hasRole('KEUANGAN') && $record->status_approved?->isPendingFinance()) ||
                            (auth()->user()->hasRole('PLH') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) ||
                            (auth()->user()->hasRole('YAYASAN') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_YAYASAN)
                    )
                    ->action(function (array $data, $record) {
                        $user = auth()->user();
                        $status = StatusApprovalProposal::DIREJECT_FINANCE;
                        $notifBody = '';

                        if ($user->hasRole('PLH')) {
                            $status = StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR;
                            $notifBody = 'Proposal direject oleh Executive Director dengan catatan (PIC & Kepala Unit dinotifikasi).';
                        } elseif ($user->hasRole('YAYASAN')) {
                            $status = StatusApprovalProposal::DIREJECT_YAYASAN;
                            $notifBody = 'Proposal direject oleh Yayasan dengan catatan (PIC, Kepala Unit & Executive Director dinotifikasi).';
                        } else {
                            $notifBody = 'Proposal direject oleh Finance dengan catatan (PIC & Kepala Unit dinotifikasi).';
                        }

                        $record->update([
                            'status_approved' => $status,
                        ]);

                        // Simpan catatan reject
                        $record->revisiEvent()->create([
                            'keterangan_revisi' => $data['catatan'],
                            'id_user' => auth()->id(),
                            'status_revisi' => 0,
                        ]);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body($notifBody)
                            ->warning()
                            ->send();
                    }),

                Action::make('lihat_catatan')
                    ->label('Lihat Catatan')
                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                    ->color('warning')
                    ->button()
                    ->visible(fn($record) => $record->revisiEvent()->exists())
                    ->modalHeading('Catatan Reject')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->infolist(fn($record) => \App\Filament\Components\Schema\EventRevisionSchema::make($record)),
                Action::make('cancel_approval')
                    ->label('Batalkan approval')
                    ->color('danger')
                    ->button()
                    ->icon('heroicon-o-x-circle')
                    ->tooltip('Batalkan Approval')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Approval Proposal')
                    ->modalDescription('Apakah Anda yakin ingin membatalkan status approval proposal ini? Status akan diubah menjadi DIREJECT_FINANCE dan data persiapan akan dibersihkan.')
                    ->visible(
                        fn($record) => auth()->user()->hasRole('SUPER_ADMIN') &&
                            $record->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE
                    )
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Pembatalan Approval')
                            ->placeholder('Masukkan catatan / alasan pembatalan approval proposal...')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (array $data, $record) {
                        $totalBudget = (float) $record->tanggalPelaksanaanKegiatan?->anggaranProgramKerja()->sum('total_budget_line') ?? 0;
                        $org = $record->programKerja?->organization;

                        DB::transaction(function () use ($record, $org, $totalBudget, $data) {
                            // Revert organization budget if it was approved by Yayasan (escalated)
                            if ($record->stamp_waktu_under_review !== null && $org) {
                                $org->anggaran_organization -= $totalBudget;
                                $org->save();
                            }

                            // Update proposal status
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'stamp_waktu_approved' => null,
                            ]);

                            // Simpan catatan ke riwayat revisi event
                            $record->revisiEvent()->create([
                                'keterangan_revisi' => $data['catatan'],
                                'id_user' => auth()->id(),
                                'status_revisi' => 0,
                            ]);

                            // Clean up frequency level planning & preparation data
                            $event = $record->tanggalPelaksanaanKegiatan;
                            if ($event) {
                                foreach ($event->tanggalFrekuensiPelaksanaanProject as $freq) {
                                    // Deleting Preparation Nested Children explicitly
                                    $panitiaPersiapanIds = $freq->panitiaEventPersiapan()->pluck('id');
                                    \App\Models\AktorPanitiaFrekuensiPersiapan::whereIn('id_panitia_frekuensi_persiapan', $panitiaPersiapanIds)->delete();
                                    $freq->panitiaEventPersiapan()->delete();

                                    $sdmPersiapanIds = $freq->daftarSdmPersiapan()->pluck('id');
                                    \App\Models\AktorSdmEventFrekuensiPersiapan::whereIn('id_daftar_sdm_frekuensi_persiapan', $sdmPersiapanIds)->delete();
                                    $freq->daftarSdmPersiapan()->delete();

                                    $kebutuhanPersiapanIds = $freq->kebutuhanEventPersiapan()->pluck('id');
                                    \App\Models\RincianKebutuhanEventFrekuensiPersiapan::whereIn('id_kebutuhan_event_persiapan', $kebutuhanPersiapanIds)->delete();
                                    $freq->kebutuhanEventPersiapan()->delete();

                                    $rundownPersiapanIds = $freq->rundownPersiapan()->pluck('id');
                                    \App\Models\RundownEventFrekuensiPersiapan::whereIn('id_tanggal_rundown_persiapan', $rundownPersiapanIds)->delete();
                                    $freq->rundownPersiapan()->delete();

                                    $freq->daftarMateriPersiapan()->delete();

                                    // Deleting Planning Copies Nested Children/Parents
                                    $freq->panitiaEvent()->delete();
                                    $freq->daftarMateri()->delete();
                                    $freq->daftarSdmNonPanitia()->delete();
                                    $freq->kebutuhanEvent()->delete();
                                    $freq->rundownTanggal()->delete();

                                    // Delete timeline tasks (LinimasaEventFrekuensi)
                                    \App\Models\LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)->delete();

                                    // Reset frequency planning status & info
                                    $freq->update([
                                        'status_perencanaan' => null,
                                        'id_employee' => null,
                                        'lokasi_kegiatan' => null,
                                        'nama_sub_kegiatan' => null,
                                        'status_persiapan' => null,
                                    ]);
                                }
                            }
                        });

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Status approval berhasil dibatalkan dengan catatan revisi, data frekuensi terkait telah dibersihkan, dan status diubah menjadi DIREJECT_FINANCE.')
                            ->warning()
                            ->send();
                    }),
                Action::make('cleansing_data')
                    ->label('Bersihkan data sampah')
                    ->color('warning')
                    ->button()
                    ->icon('heroicon-o-trash')
                    ->tooltip('Membersihkan sisa data perencanaan/persiapan pada event yang di-reject/diajukan ulang')
                    ->requiresConfirmation()
                    ->modalDescription('Apakah Anda yakin ingin membersihkan data sampah frekuensi/persiapan untuk proposal ini?')
                    ->visible(function ($record) {
                        if (!auth()->user()->hasRole('SUPER_ADMIN')) {
                            return false;
                        }
                        if ($record->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                            return false;
                        }
                        $event = $record->tanggalPelaksanaanKegiatan;
                        if (!$event) {
                            return false;
                        }
                        foreach ($event->tanggalFrekuensiPelaksanaanProject as $freq) {
                            if (
                                $freq->status_perencanaan !== null ||
                                $freq->panitiaEventPersiapan()->exists() ||
                                $freq->daftarMateriPersiapan()->exists() ||
                                $freq->kebutuhanEventPersiapan()->exists() ||
                                $freq->rundownPersiapan()->exists() ||
                                $freq->linimasaProgramKerja()->exists()
                            ) {
                                return true;
                            }
                        }
                        return false;
                    })
                    ->action(function ($record) {
                        $event = $record->tanggalPelaksanaanKegiatan;
                        if ($event) {
                            DB::transaction(function () use ($event) {
                                foreach ($event->tanggalFrekuensiPelaksanaanProject as $freq) {
                                    // Deleting Preparation Nested Children explicitly
                                    $panitiaPersiapanIds = $freq->panitiaEventPersiapan()->pluck('id');
                                    \App\Models\AktorPanitiaFrekuensiPersiapan::whereIn('id_panitia_frekuensi_persiapan', $panitiaPersiapanIds)->delete();
                                    $freq->panitiaEventPersiapan()->delete();

                                    $sdmPersiapanIds = $freq->daftarSdmPersiapan()->pluck('id');
                                    \App\Models\AktorSdmEventFrekuensiPersiapan::whereIn('id_daftar_sdm_frekuensi_persiapan', $sdmPersiapanIds)->delete();
                                    $freq->daftarSdmPersiapan()->delete();

                                    $kebutuhanPersiapanIds = $freq->kebutuhanEventPersiapan()->pluck('id');
                                    \App\Models\RincianKebutuhanEventFrekuensiPersiapan::whereIn('id_kebutuhan_event_persiapan', $kebutuhanPersiapanIds)->delete();
                                    $freq->kebutuhanEventPersiapan()->delete();

                                    $rundownPersiapanIds = $freq->rundownPersiapan()->pluck('id');
                                    \App\Models\RundownEventFrekuensiPersiapan::whereIn('id_tanggal_rundown_persiapan', $rundownPersiapanIds)->delete();
                                    $freq->rundownPersiapan()->delete();

                                    $freq->daftarMateriPersiapan()->delete();

                                    // Deleting Planning Copies Nested Children/Parents
                                    $freq->panitiaEvent()->delete();
                                    $freq->daftarMateri()->delete();
                                    $freq->daftarSdmNonPanitia()->delete();
                                    $freq->kebutuhanEvent()->delete();
                                    $freq->rundownTanggal()->delete();

                                    // Delete timeline tasks (LinimasaEventFrekuensi)
                                    \App\Models\LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)->delete();

                                    // Reset frequency planning status & info
                                    $freq->update([
                                        'status_perencanaan' => null,
                                        'id_employee' => null,
                                        'lokasi_kegiatan' => null,
                                        'nama_sub_kegiatan' => null,
                                        'status_persiapan' => null,
                                    ]);
                                }
                            });

                            Notification::make()
                                ->title('Berhasil!')
                                ->body('Data sampah frekuensi berhasil dibersihkan.')
                                ->success()
                                ->send();
                        }
                    }),
            ])
            ->defaultSort('stamp_diapprove_kepala_unit', 'asc');
    }
}
