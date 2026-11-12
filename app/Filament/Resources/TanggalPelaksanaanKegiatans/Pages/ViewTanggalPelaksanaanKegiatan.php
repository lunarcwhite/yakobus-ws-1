<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Utils\Event\EventPlanningHelper;
use App\Utils\Event\QuartalEventNotificationHelper;
use App\Utils\Event\ApprovalDeadlineHelper;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\BiWeeklyDates;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\LinimasaProgramKerjaRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\TanggalFrekuensiPelaksanaanProjectRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Formater\EmployeeSelectWithUnitFilter;
use App\Utils\Event\SuperAdminEventProposalRollbackHelper;
use App\Enums\FasePerencanaan;

class ViewTanggalPelaksanaanKegiatan extends ViewRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;
    public ?string $activeRelationManager = null;

    public function mount(int|string $record): void
    {
        // 1. Jalankan mount bawaan untuk mengisi $this->record
        parent::mount($record);

        // 2. Notifikasi pergantian kuartal jika perencanaan event memerlukan perhatian
        QuartalEventNotificationHelper::sendToastNotification($this->record);

        // 3. Jalankan logika penentuan tab aktif
        $this->aktifRelation();
    }

    protected $listeners = [
        'linimasaUpdated' => 'refreshData',
    ];

    public function refreshData()
    {
        $this->record->refresh();
        $this->record->load('linimasaProgramKerja');
    }

    public function aktifRelation(): void
    {
        $isManajemen = (bool) ($this->record->programKerja?->isManajemenProject() || (auth()->check() && auth()->user()->hasRole('MANAJEMEN')));
        if ($isManajemen) {
            $this->activeRelationManager = 'budget';
            return;
        }

        // 1. Cek apakah relasi linimasaProgramKerja KOSONG
        if (!$this->record->linimasaProgramKerja()->exists()) {
            $this->activeRelationManager = 'linimasa';

            // 2. Cek apakah ada linimasa dengan kegiatan & status tertentu pada record INI
        } elseif (
            $this->record->linimasaProgramKerja()
            ->where('kegiatan', 'Sinkronisasi budget event')
            ->where('status', 0)
            ->whereNull('aktual_selesai')
            ->exists()
        ) {
            $this->activeRelationManager = 'budget'; // Arahkan ke tab pertama

            // 3. Jika ada data relasi, TAPI tidak memenuhi kriteria di atas
        } else {
            $this->activeRelationManager = null; // Default Filament
        }
    }

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idEvent = $record->id;

        return $record;
    }

    protected function getAllRelationManagers(): array
    {
        $isManajemen = (bool) ($this->record->programKerja?->isManajemenProject() || (auth()->check() && auth()->user()->hasRole('MANAJEMEN')));

        if ($isManajemen) {
            return [
                'budget' => AnggaranProgramKerjaRelationManager::class,
                'perencanaanBerulang' => TanggalFrekuensiPelaksanaanProjectRelationManager::class,
            ];
        }

        return [
            'budget' => AnggaranProgramKerjaRelationManager::class,
            'linimasa' => LinimasaProgramKerjaRelationManager::class,
            'perencanaanBerulang' => TanggalFrekuensiPelaksanaanProjectRelationManager::class
        ];
    }

    private function getSubmitModalDescription(TanggalPelaksanaanKegiatan $record, string $baseText = ''): HtmlString
    {
        $conflict = EventPlanningHelper::checkScheduleConflict($record);
        $orgId = $record->programKerja?->id_organization;

        $warnings = [];

        if ($conflict) {
            $warnings[] = "<strong>Konflik Jadwal Terdeteksi!</strong><br>Silakan tinjau detail di bawah sebelum melanjutkan.";
        }

        if ($orgId) {
            $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
            if ($check['exceeds']) {
                $warnings[] = '<span style="color: #e53e3e; font-weight: bold;">' .
                    '⚠️ WARNING: Melebihi Batas 5% Baseline (' . round($check['percentage'], 1) . '%)!<br>' .
                    'Total Real Unit: Rp ' . number_format($check['total'], 0, ',', '.') .
                    ' / Baseline: Rp ' . number_format($check['baseline'], 0, ',', '.') .
                    '</span>';
            }
        }

        if (!empty($warnings)) {
            return new HtmlString(implode('<br><br>', $warnings) . "<br><br><strong>{$baseText}</strong>");
        }

        return new HtmlString($baseText);
    }


    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            \App\Filament\Actions\PageHeaderActionGroup::make('Persetujuan', [
                Action::make('submit_event_kepala_unit')
                    ->button()
                    ->label('Approve dan Ajukan event')
                    ->color('info')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole('KEPALA_UNIT') &&
                            $record->approvalProposal?->status_approved === StatusApprovalProposal::DIAJUKAN;
                    })
                    ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Approve dan ajukan event ke Finance & Operation')
                    ->requiresConfirmation()
                    ->modalWidth('3xl')
                    ->modalDescription(fn($record) => $this->getSubmitModalDescription($record))
                    ->schema(function ($record) {
                        $conflicts = \App\Utils\Event\EventScheduleConflictHelper::getRawConflicts($record);

                        $hasConflict = false;
                        foreach ($conflicts as $cat => $items) {
                            if (!empty($items)) {
                                $hasConflict = true;
                                break;
                            }
                        }

                        if (!$hasConflict) {
                            return [];
                        }

                        return [
                            Select::make('filter_kategori')
                                ->label('Filter Kategori Konflik')
                                ->options([
                                    'all' => 'Semua Kategori',
                                    'event' => 'Event',
                                    'activity' => 'Aktivitas',
                                    'school_hours' => 'Jam Sekolah',
                                    'holiday' => 'Hari Libur',
                                    'foundation' => 'Hari Yayasan',
                                ])
                                ->default('all')
                                ->live(),
                            TextEntry::make('conflict_detail')
                                ->hiddenLabel()
                                ->state(function (Get $get) use ($conflicts) {
                                    return new HtmlString(
                                        \App\Utils\Event\EventScheduleConflictHelper::buildHtmlMessageFiltered(
                                            $conflicts,
                                            $get('filter_kategori') ?? 'all'
                                        )
                                    );
                                }),
                        ];
                    })
                    ->action(function ($record) {
                        $status = StatusApprovalProposal::DIAJUKAN_KE_FINANCE;
                        if (!$record->anggaranProgramKerja()->exists()) {
                            $status = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
                            EventPlanningHelper::copyDataToFirstFrekuensi($record);
                        }
                        $data = [
                            'status_approved' => $status,
                            'stamp_diapprove_kepala_unit' => now()
                        ];

                        // Buat data approval
                        $record->approvalProposal()->update($data);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Proposal berhasil diajukan ke Finance & Operation.')
                            ->success()
                            ->send();
                        $record->refresh();
                    }),
                Action::make('reject_event')
                    ->label('Reject event')
                    ->color('danger')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole('KEPALA_UNIT') &&
                            $record->approvalProposal?->status_approved === StatusApprovalProposal::DIAJUKAN;
                    })
                    ->icon('heroicon-o-x-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Reject event')
                    ->requiresConfirmation()
                    ->modalDescription('Reject event dan berikan catatan')
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Reject')
                            ->required(),
                    ])
                    ->action(function (array $data, $record) {
                        $status = [
                            'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                        ];

                        // Buat data approval
                        if ($record->approvalProposal) {
                            $record->approvalProposal->update($status);

                            // Simpan catatan reject
                            $record->approvalProposal->revisiEvent()->create([
                                'keterangan_revisi' => $data['catatan'],
                                'id_user' => auth()->id(),
                                'status_revisi' => 0,
                            ]);
                        }

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Event telah di reject dengan catatan')
                            ->warning()
                            ->send();
                        $record->refresh();
                    }),

                Action::make('submit_event_unit')
                    ->label('Approve dan Ajukan event (Eskalasi)')
                    ->color('info')
                    ->button()
                    ->requiresConfirmation()
                    ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Approve dan ajukan event ke Finance & Operation')
                    ->modalWidth('3xl')
                    ->modalDescription(fn($record) => $this->getSubmitModalDescription($record))
                    ->schema(function ($record) {
                        $conflicts = \App\Utils\Event\EventScheduleConflictHelper::getRawConflicts($record);

                        $hasConflict = false;
                        foreach ($conflicts as $cat => $items) {
                            if (!empty($items)) {
                                $hasConflict = true;
                                break;
                            }
                        }

                        if (!$hasConflict) {
                            return [];
                        }

                        return [
                            Select::make('filter_kategori')
                                ->label('Filter Kategori Konflik')
                                ->options([
                                    'all' => 'Semua Kategori',
                                    'event' => 'Event',
                                    'activity' => 'Aktivitas',
                                    'school_hours' => 'Jam Sekolah',
                                    'holiday' => 'Hari Libur',
                                    'foundation' => 'Hari Yayasan',
                                ])
                                ->default('all')
                                ->live(),
                            TextEntry::make('conflict_detail')
                                ->hiddenLabel()
                                ->state(function (Get $get) use ($conflicts) {
                                    return new HtmlString(
                                        \App\Utils\Event\EventScheduleConflictHelper::buildHtmlMessageFiltered(
                                            $conflicts,
                                            $get('filter_kategori') ?? 'all'
                                        )
                                    );
                                }),
                        ];
                    })
                    ->visible(function ($record) {
                        // 1. Cek Role: Hanya user dengan role 'UNIT' (Deputy Head) yang bisa melihat
                        if (!auth()->user()?->hasRole('UNIT')) {
                            return false;
                        }

                        // 2. Cek Status: Hanya muncul jika proposal ada dan statusnya masih DIAJUKAN
                        // (Mencegah tombol muncul di proposal yang sudah direject atau diapprove atau jika belum ada proposal)
                        if ($record->approvalProposal?->status_approved !== StatusApprovalProposal::DIAJUKAN) {
                            return false;
                        }

                        // 3. Cek SLA 5 Hari Kerja: Tombol HANYA muncul jika sudah terlewat batas waktu
                        $stampDiajukan = $record->approvalProposal?->stamp_diajukan_ke_kepala_unit;
                        if (empty($stampDiajukan)) {
                            return false; // Jaga-jaga jika stamp kosong
                        }

                        $holidayDates = ApprovalDeadlineHelper::getHolidayDates();
                        $deadline = ApprovalDeadlineHelper::calculateDeadline($stampDiajukan, 5, $holidayDates);

                        // Mengembalikan nilai true (muncul) HANYA jika waktu sekarang melewati deadline
                        return now()->isAfter($deadline);
                    })
                    ->action(function ($record) {
                        $status = StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT;
                        if (!$record->anggaranProgramKerja()->exists()) {
                            $status = StatusApprovalProposal::DIAPPROVE_UNIT;
                            EventPlanningHelper::copyDataToFirstFrekuensi($record);
                        }
                        $data = [
                            'status_approved' => $status,
                            'stamp_diapprove_kepala_unit' => now(),
                            'stamp_waktu_under_review' => now(),
                        ];

                        // Buat data approval
                        $record->approvalProposal()->update($data);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Eskalasi Berhasil!')
                            ->body('Proposal telah diambil alih dan berhasil diajukan ke Finance & Operation.')
                            ->success()
                            ->send();
                        $record->refresh();
                    }),
                Action::make('ApproveKeuangan')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['KEUANGAN'])
                            && $record->approvalProposal?->status_approved?->isPendingFinance()
                            && !\App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($record->programKerja?->id_organization)['exceeds'];
                    })
                    ->button()
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Approve event budget')
                    ->action(function ($record) {
                        $record->approvalProposal()->update([
                            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                            'stamp_waktu_approved' => now(),
                        ]);

                        // Salin data ke frekuensi pertama setelah di approve finance
                        EventPlanningHelper::copyDataToFirstFrekuensi($record);

                        Notification::make()
                            ->title('Event berhasil diapprove')
                            ->success()
                            ->send();
                        $record->refresh();
                    })
                    ->closeModalByClickingAway(false),
                Action::make('RejectED')
                    ->label('Reject event')
                    ->color('danger')
                    ->button()
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['PLH'])
                            && $record->approvalProposal?->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR;
                    })
                    ->icon('heroicon-o-information-circle')
                    ->tooltip('Reject event')
                    ->requiresConfirmation()
                    ->modalDescription('Reject event')
                    ->action(function ($record) {
                        $record->approvalProposal()->update([
                            'status_approved' => StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                        ]);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Proposal direject oleh Executive Director (PIC & Kepala Unit dinotifikasi).')
                            ->warning()
                            ->send();
                        $record->refresh();
                    }),
                Action::make('ApproveYayasan')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['YAYASAN'])
                            && $record->approvalProposal?->status_approved === StatusApprovalProposal::DIAJUKAN_KE_YAYASAN;
                    })
                    ->button()
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Proposal Event (Yayasan)')
                    ->modalDescription(function ($record) {
                        $totalBudget = (float) $record->anggaranProgramKerja()->sum('total_budget_line');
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
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Nama Event:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($record?->nama_kegiatan) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Nama PIC:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($record?->employee->nama) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Nama Project:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($record?->programKerja?->nama_program_kerja) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Unit / Division:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">' . e($org?->nama_organization) . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Budget Event:</td><td style="padding: 6px 0; font-weight: 600; color: #38a169;">Rp ' . number_format($totalBudget, 0, ',', '.') . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Baseline Saat Ini:</td><td style="padding: 6px 0; font-weight: 600; color: currentColor;">Rp ' . number_format($baseline, 0, ',', '.') . '</td></tr>' .
                                '<tr style="border-bottom: 1px solid rgba(128,128,128,0.2);"><td style="padding: 6px 0; color: #718096;">Baseline Baru (Setelah Approve):</td><td style="padding: 6px 0; font-weight: 600; color: #3182ce;">Rp ' . number_format($newBaseline, 0, ',', '.') . '</td></tr>'
                        );
                    })
                    ->action(function ($record) {
                        $totalBudget = (float) $record->anggaranProgramKerja()->sum('total_budget_line');
                        $org = $record->programKerja?->organization;

                        \Illuminate\Support\Facades\DB::transaction(function () use ($record, $org, $totalBudget) {
                            if ($org) {
                                $org->triggered_by_event = $record;
                                $org->anggaran_organization += $totalBudget;
                                $org->save();
                            }

                            $record->approvalProposal()->update([
                                'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                'stamp_waktu_approved' => now(),
                            ]);

                            EventPlanningHelper::copyDataToFirstFrekuensi($record);
                        });

                        Notification::make()
                            ->title('Event berhasil diapprove')
                            ->body('Proposal berhasil diapprove oleh Yayasan dan baseline unit dinaikkan.')
                            ->success()
                            ->send();
                        $record->refresh();
                    })
                    ->closeModalByClickingAway(false),
                Action::make('RejectYayasan')
                    ->label('Reject event')
                    ->color('danger')
                    ->button()
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['YAYASAN'])
                            && $record->approvalProposal?->status_approved === StatusApprovalProposal::DIAJUKAN_KE_YAYASAN;
                    })
                    ->icon('heroicon-o-information-circle')
                    ->tooltip('Reject event')
                    ->requiresConfirmation()
                    ->modalDescription('Reject event')
                    ->action(function ($record) {
                        $record->approvalProposal()->update([
                            'status_approved' => StatusApprovalProposal::DIREJECT_YAYASAN,
                        ]);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Proposal direject oleh Yayasan (PIC, Kepala Unit & Executive Director dinotifikasi).')
                            ->warning()
                            ->send();
                        $record->refresh();
                    }),
                Action::make('reject_event_keuangan')
                    ->label('Reject event')
                    ->color('danger')
                    ->button()
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['KEUANGAN'])
                            && $record->approvalProposal?->status_approved?->isPendingFinance();
                    })
                    ->icon('heroicon-o-information-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Reject event')
                    ->requiresConfirmation()
                    ->modalDescription('Reject event')
                    ->action(function ($record) {
                        $data = [
                            'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
                        ];

                        // Buat data approval
                        $record->approvalProposal()->update($data);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Event telah di reject')
                            ->warning()
                            ->send();
                        $record->refresh();
                    }),
            ]),

            Action::make('tambah_catatan')
                ->label('Tambah Catatan')
                ->icon('heroicon-o-document-text')
                ->color('warning')
                ->button()
                ->visible(function ($record) {
                    return $record->approvalProposal && auth()->user()?->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'PLH', 'YAYASAN']);
                })
                ->schema([
                    \Filament\Forms\Components\Textarea::make('catatan')
                        ->label('Catatan')
                        ->required(),
                ])
                ->action(function (array $data, $record) {
                    if ($record->approvalProposal) {
                        $record->approvalProposal->revisiEvent()->create([
                            'keterangan_revisi' => $data['catatan'],
                            'id_user' => auth()->id(),
                            'status_revisi' => 0,
                        ]);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Catatan berhasil ditambahkan.')
                            ->success()
                            ->send();
                        $record->refresh();
                    }
                }),
            \App\Filament\Actions\PageHeaderActionGroup::make('Eskalasi', [
                Action::make('EskalasiKeED')
                    ->label('Eskalasi ke Executive Director')
                    ->icon('heroicon-o-arrow-up-circle')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['KEUANGAN'])
                            && $record->approvalProposal?->status_approved?->isPendingFinance()
                            && \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($record->programKerja?->id_organization)['exceeds'];
                    })
                    ->button()
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->approvalProposal()->update([
                            'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                            'stamp_waktu_under_review' => now(),
                        ]);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Proposal berhasil dieskalasikan ke Executive Director.')
                            ->warning()
                            ->send();
                        $record->refresh();
                    }),
                Action::make('EskalasiKeYayasan')
                    ->label('Eskalasi ke Yayasan')
                    ->icon('heroicon-o-arrow-up-circle')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['PLH'])
                            && $record->approvalProposal?->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR;
                    })
                    ->button()
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->approvalProposal()->update([
                            'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_YAYASAN,
                            'stamp_waktu_under_review' => now(),
                        ]);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Proposal berhasil dieskalasikan ke Yayasan.')
                            ->warning()
                            ->send();
                        $record->refresh();
                    }),
            ]),
            Action::make('kembalikan_ke_perencanaan_super_admin')
                ->label('Kembalikan ke Perencanaan (Super Admin)')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->button()
                ->visible(fn(TanggalPelaksanaanKegiatan $record) => SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($record, auth()->user()))
                ->modalHeading('Kembalikan Event ke Fase Perencanaan')
                ->modalDescription('Tindakan khusus Super Admin. Mengembalikan event yang sudah disetujui (Persiapan) kembali ke fase Perencanaan agar PIC dapat menambahkan atau merevisi pos anggaran. Proposal akan berstatus revisi dan dapat diajukan kembali.')
                ->modalWidth('2xl')
                ->schema([
                    \Filament\Forms\Components\Textarea::make('alasan')
                        ->label('Alasan / Catatan Pengembalian ke Perencanaan')
                        ->placeholder('Contoh: Penambahan pos anggaran baru untuk kegiatan yang sebelumnya tanpa anggaran...')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data, TanggalPelaksanaanKegiatan $record) {
                    $result = SuperAdminEventProposalRollbackHelper::rollbackToPerencanaan($record, $data['alasan'], auth()->user());
                    if ($result['success']) {
                        Notification::make()
                            ->title('Berhasil Dikembalikan ke Perencanaan')
                            ->body($result['message'])
                            ->success()
                            ->send();
                        $record->refresh();
                    } else {
                        Notification::make()
                            ->title('Gagal Mengembalikan ke Perencanaan')
                            ->body($result['message'] ?? 'Terjadi kesalahan.')
                            ->danger()
                            ->send();
                    }
                })
                ->closeModalByClickingAway(false),
            Action::make('lihat_project')
                ->label('Lihat project')
                ->color('gray')
                ->url(function () {
                    return ProgramKerjaResource::getUrl('view', ['record' => $this->getRecord()->id_program_kerja, "id_event" => $this->getRecord()->id]);
                }),

            Action::make('disubmit')
                ->label(function ($record) {
                    // Ambil nilai status dari relasi
                    $status = $record->approvalProposal?->status_approved;

                    // Jika status_approved sudah otomatis di-cast menjadi Enum di Model
                    if ($status instanceof StatusApprovalProposal) {
                        return $status->getLabel();
                    }

                    // Jika berupa integer, kita parse menggunakan tryFrom()
                    return StatusApprovalProposal::tryFrom($status)?->getLabel() ?? 'Belum Diajukan';
                })
                ->color(function ($record) {
                    $status = $record->approvalProposal?->status_approved;

                    if ($status instanceof StatusApprovalProposal) {
                        return $status->getColor();
                    }

                    return StatusApprovalProposal::tryFrom($status)?->getColor() ?? 'gray';
                })
                ->visible(function ($record) {
                    return $record->approvalProposal()->exists();
                })
                ->disabled(),
            \App\Filament\Actions\PageHeaderActionGroup::make('Pengajuan', [

                Action::make('submit_event')
                    ->label('Submit proposal event')
                    ->color('info')

                    ->visible(fn($record) => !$record->approvalProposal()->exists())
                    ->requiresConfirmation()
                    ->tooltip(function ($record) {
                        $reason = $record->getSubmitBlockReason();
                        return $reason ?? 'Klik untuk submit proposal';
                    })
                    ->modalWidth('3xl')
                    ->modalDescription(fn($record) => $this->getSubmitModalDescription($record))
                    ->schema(function ($record) {
                        $conflicts = \App\Utils\Event\EventScheduleConflictHelper::getRawConflicts($record);

                        $hasConflict = false;
                        foreach ($conflicts as $cat => $items) {
                            if (!empty($items)) {
                                $hasConflict = true;
                                break;
                            }
                        }

                        if (!$hasConflict) {
                            return [];
                        }

                        return [
                            Select::make('filter_kategori')
                                ->label('Filter Kategori Konflik')
                                ->options([
                                    'all' => 'Semua Kategori',
                                    'event' => 'Event',
                                    'activity' => 'Aktivitas',
                                    'school_hours' => 'Jam Sekolah',
                                    'holiday' => 'Hari Libur',
                                    'foundation' => 'Hari Yayasan',
                                ])
                                ->default('all')
                                ->live(),
                            TextEntry::make('conflict_detail')
                                ->hiddenLabel()
                                ->state(function (Get $get) use ($conflicts) {
                                    return new HtmlString(
                                        \App\Utils\Event\EventScheduleConflictHelper::buildHtmlMessageFiltered(
                                            $conflicts,
                                            $get('filter_kategori') ?? 'all'
                                        )
                                    );
                                }),
                        ];
                    })
                    ->disabled(fn($record) => $record->getSubmitBlockReason() !== null)
                    ->action(function ($record) {
                        if ($record->approvalProposal()->exists()) {
                            Notification::make()
                                ->title('Gagal Submit')
                                ->body('Proposal ini sudah disubmit sebelumnya.')
                                ->warning()
                                ->send();
                            return;
                        }

                        $record->approvalProposal()->create([
                            'id_program_kerja' => $record->id_program_kerja,
                            'stamp_diajukan_ke_kepala_unit' => now(),
                            'status_approved' => StatusApprovalProposal::DIAJUKAN,
                        ]);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Proposal berhasil disubmit.')
                            ->success()
                            ->send();
                        EventPlanningHelper::copyPesertaToDateFrekuensi($record);
                        $record->refresh();
                    })
                    ->after(function () {
                        $this->dispatch('proposalCreated');
                    }),
                Action::make('resubmit_event')
                    ->label('Ajukan kembali proposal event')
                    ->color('info')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole('PIC')
                            && $record->approvalProposal?->status_approved?->isRejected();
                    })
                    ->requiresConfirmation()
                    ->tooltip(function ($record) {
                        $reason = $record->getSubmitBlockReason();
                        return $reason ?? 'Klik untuk submit kembali proposal';
                    })
                    ->disabled(fn($record) => $record->getSubmitBlockReason() !== null)
                    ->modalWidth('3xl')
                    ->modalDescription(fn($record) => $this->getSubmitModalDescription($record))
                    ->schema(function ($record) {
                        $conflicts = \App\Utils\Event\EventScheduleConflictHelper::getRawConflicts($record);

                        $hasConflict = false;
                        foreach ($conflicts as $cat => $items) {
                            if (!empty($items)) {
                                $hasConflict = true;
                                break;
                            }
                        }

                        if (!$hasConflict) {
                            return [];
                        }

                        return [
                            Select::make('filter_kategori')
                                ->label('Filter Kategori Konflik')
                                ->options([
                                    'all' => 'Semua Kategori',
                                    'event' => 'Event',
                                    'activity' => 'Aktivitas',
                                    'school_hours' => 'Jam Sekolah',
                                    'holiday' => 'Hari Libur',
                                    'foundation' => 'Hari Yayasan',
                                ])
                                ->default('all')
                                ->live(),
                            TextEntry::make('conflict_detail')
                                ->hiddenLabel()
                                ->state(function (Get $get) use ($conflicts) {
                                    return new HtmlString(
                                        \App\Utils\Event\EventScheduleConflictHelper::buildHtmlMessageFiltered(
                                            $conflicts,
                                            $get('filter_kategori') ?? 'all'
                                        )
                                    );
                                }),
                        ];
                    })
                    ->action(function ($record) {

                        $record->approvalProposal()->update(
                            [
                                'id_program_kerja' => $record->id_program_kerja,
                                'stamp_diajukan_ke_kepala_unit' => now(),
                                'status_approved' => StatusApprovalProposal::DIAJUKAN,
                            ]
                        );

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Proposal berhasil disubmit kembali.')
                            ->success()
                            ->send();
                        EventPlanningHelper::copyPesertaToDateFrekuensi($record);
                        $record->refresh();
                    })
                    ->after(function () {
                        $this->dispatch('proposalCreated');
                    }),
            ]),
        ];
    }

    private function getStatusUrlAndIcon(int $count): array
    {
        $isDataFound = $count > 0;

        // Status
        $data = $isDataFound ? 'Terdata' : 'Belum terdata';
        $icon = $isDataFound ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle';
        $statColor = $isDataFound ? 'info' : 'primary';

        return [
            'data' => $data,
            'icon' => $icon,
            'color' => $statColor,
            'is_found' => $isDataFound, // Tambahan flag agar mudah mengecek di infolist
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Perencanaan Event';
    }

    public function getContentTabIcon(): ?string
    {
        return 'heroicon-m-document-text';
    }

    public function getTabBadge()
    {
        return 0;
    }

    public function infolist(Schema $schema): Schema
    {
        $currentRecord = $this->getRecord();
        $idTanggalPelaksanaanKegiatan = $currentRecord->id;
        $idProject = $currentRecord->id_program_kerja;

        // 2. Hitung jumlah relasi secara efisien dalam 1 query via loadCount
        $currentRecord->loadCount([
            'linimasaProgramKerja',
            'panitiaEvent',
            'karakterSpiritualEvent',
            'tujuanEvent',
            'daftarMateri',
            'daftarSdmNonPanitia',
            'kebutuhanEvent',
            'rundownTanggal',
        ]);

        $countLinimasa = $currentRecord->linimasa_program_kerja_count;
        $countPanitia = $currentRecord->panitia_event_count;
        $countTujuanKarakter = $currentRecord->karakter_spiritual_event_count;
        $countTujuan = $currentRecord->tujuan_event_count;
        $countMateri = $currentRecord->daftar_materi_count;
        $countDaftarSdm = $currentRecord->daftar_sdm_non_panitia_count;
        $countKebutuhan = $currentRecord->kebutuhan_event_count;
        $countRundown = $currentRecord->rundown_tanggal_count;

        // 3. Dapatkan Status & URL
        $statusLinimasa = $this->getStatusUrlAndIcon($countLinimasa);
        $statusPanitia = $this->getStatusUrlAndIcon($countPanitia);
        $statusTujuan = $this->getStatusUrlAndIcon($countTujuan);
        $statusMateri = $this->getStatusUrlAndIcon($countMateri);
        $statusSdm = $this->getStatusUrlAndIcon($countDaftarSdm);
        $statusKebutuhan = $this->getStatusUrlAndIcon($countKebutuhan);
        $statusRundown = $this->getStatusUrlAndIcon($countRundown);

        $components = [TextEntry::make('is_event_tambahan')->label('Asal event')
            ->state(fn ($record) => $record->is_event_tambahan ? 'Event Tambahan' : 'Event Project')
            ->badge()->color('info')->visible(fn ($record) => (bool) $record->is_event_tambahan)];
        $components[] = QuartalEventNotificationHelper::makeInfolistBanner($currentRecord);

        if ($currentRecord->approvalProposal) {
            $components = array_merge($components, \App\Filament\Components\Schema\EventRevisionSchema::make($currentRecord->approvalProposal));
        }

        $components[] = Tabs::make('Tabs')
                    ->contained(false)
                    ->activeTab(function ($record) {
                        $targetTab = request()->query('tab');
                        if (!$targetTab) {
                            return 1;
                        }

                        $tabs = [
                            'Event' => true,
                            'Tujuan Event' => $record->linimasaProgramKerja()->where('kegiatan', 'Membuat tujuan event')->exists(),
                            'Daftar Panitia' => $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->exists(),
                            'Daftar Materi' => $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar materi event')->exists(),
                            'Daftar SDM Non Panitia' => $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar SDM non panitia')->exists(),
                            'Daftar Kebutuhan' => $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar kebutuhan')->exists(),
                            'Rundown event' => $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar rundown')->exists(),
                            'Jadwal Beririsan' => true,
                        ];

                        $visibleTabs = [];
                        foreach ($tabs as $name => $isVisible) {
                            if ($isVisible) {
                                $visibleTabs[] = $name;
                            }
                        }

                        $index = array_search($targetTab, $visibleTabs);

                        return $index !== false ? $index + 1 : 1;
                    })
                    ->tabs([
                        Tab::make('Event')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::EVENT))
                            ->badgeColor('info')
                            ->badgeTooltip(function () {
                                return "Ada catatan";
                            })
                            ->schema([
                                EmptyState::make('linimasa_state')
                                    ->heading($statusLinimasa['data'])
                                    ->description($statusLinimasa['is_found'] ? 'Linimasa event belum dibuat.' : 'Mulai dengan sinkronisasi linimasa event.')
                                    ->icon($statusLinimasa['icon'])
                                    ->hidden(function ($record) {
                                        return $record->linimasaProgramKerja()->exists();
                                    })
                                    ->footer([
                                        Action::make('sync')
                                            ->label('Tarik data linimasa event')
                                            ->icon('heroicon-o-arrow-path')
                                            ->color('info')
                                            ->modalHeading('Tarik Data Linimasa Event Project?')
                                            ->schema([
                                                EmployeeSelectWithUnitFilter::make(
                                                    employeeFieldName: 'id_employee',
                                                    employeeLabel: 'PIC Linimasa Default',
                                                    employeeRequired: true
                                                ),
                                                Toggle::make('make_pic_event')
                                                    ->label('Jadikan PIC Event & Isi PIC di Linimasa Event')
                                                    ->default(true),
                                            ])
                                            ->action(function (array $data, $record) {
                                                $this->syncLinimasa($data['id_employee'], $data['make_pic_event']);
                                                $record->refresh();
                                            }),
                                    ]),
                                Tabs::make('Tabs')
                                    ->visible(function ($record) {
                                        return $record->linimasaProgramKerja()->count() > 0;
                                    })
                                    ->tabs([
                                        Tab::make('Perencanaan')
                                            ->label(function ($record) {
                                                $isDesainEmpty = empty($record->tanggalPelaksanaanKegiatanDesain);

                                                return $isDesainEmpty ? 'Desain' : 'Perencanaan';
                                            })
                                            ->schema([
                                                Section::make('Event')
                                                    ->heading(function ($record) {
                                                        $budget = '';
                                                        $adaBudget = $record->anggaranProgramKerja()->exists();
                                                        if ($adaBudget) {
                                                            $budget = " - Budget: " . FormatAngkaJadiMataUang::rupiah($record->anggaranProgramKerja()->sum('total_budget_line'));
                                                        }
                                                        return $record->nama_kegiatan . $budget;
                                                    })
                                                    ->description(function ($record) {
                                                        $orgId = $record->programKerja?->id_organization;
                                                        if (!$orgId) {
                                                            return null;
                                                        }
                                                        $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                                                        if ($check['exceeds']) {
                                                            return new HtmlString(
                                                                '<span style="color: #e53e3e; font-weight: bold;">' .
                                                                    '⚠️ WARNING: Melebihi Batas 5% Baseline (' . round($check['percentage'], 1) . '%)! ' .
                                                                    'Total Real Unit: Rp ' . number_format($check['total'], 0, ',', '.') .
                                                                    ' / Baseline: Rp ' . number_format($check['baseline'], 0, ',', '.') .
                                                                    '</span>'
                                                            );
                                                        }
                                                        return null;
                                                    })
                                                    // ->collapsed()
                                                    ->collapsible()
                                                    ->headerActions([
                                                        Action::make('edit_event')
                                                            ->icon('heroicon-m-pencil-square')
                                                            ->visible(fn(TanggalPelaksanaanKegiatan $record) => EventPlanningHelper::canEdit($record))
                                                            ->label('Edit event')
                                                            ->button()

                                                            ->url(function () {
                                                                return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
                                                            }),

                                                        // Action::make('submit_event')
                                                        //     ->hidden(function () {
                                                        //         return auth()->user()->hasRole(['KEUANGAN']);
                                                        //     })
                                                        //     ->color('info')
                                                        //     ->label('Submit event')
                                                        //     ->button()
                                                        //     ->hidden(function () {
                                                        //         return auth()->user()->hasRole(['KEUANGAN']);
                                                        //     })
                                                        //     ->action(function () use ($idProject, $idTanggalPelaksanaanKegiatan) {
                                                        //         return redirect()->route('submit.perencanaan', ['idProject' => $idProject, 'idEvent' => $idTanggalPelaksanaanKegiatan]);
                                                        //     }),

                                                        EventPlanningHelper::catatanAction('add_notes_event', FasePerencanaan::EVENT, 'Catatan event'),
                                                    ])
                                                    ->schema([
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('id')
                                                                    ->hidden(),
                                                                TextEntry::make('nama_kegiatan')
                                                                    ->belowContent(function ($record) {
                                                                        return $record->nama_sub_kegiatan ?? null;
                                                                    })
                                                                    ->label('Event'),
                                                                TextEntry::make('employee.nama')
                                                                    ->placeholder('Belum diset')
                                                                    ->label('PIC Event'),
                                                                TextEntry::make('lokasi_kegiatan')
                                                                    ->placeholder('Tidak di set')
                                                                    ->label('Lokasi event'),
                                                                TextEntry::make('frekuensi')
                                                                    ->label('Frekuensi pelaksanaan event')
                                                                    ->belowContent(function ($state, Get $get) {
                                                                        $idEvent = $get('id');
                                                                        if ($state == 4) {
                                                                            $biWeeklyDate = BiWeeklyDates::where('id_tgl_event', $idEvent)->first();
                                                                            if ($biWeeklyDate) {
                                                                                return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                                                            }
                                                                        }

                                                                        return null;
                                                                    }),
                                                            ])->columns(2),
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('pelaksanaan_termasuk_hari_weekend')
                                                                    ->hiddenLabel()
                                                                    ->formatStateUsing(
                                                                        fn() => 'Pelaksanaan event termasuk di hari weekend'
                                                                    )
                                                                    ->visible(
                                                                        function ($state) {
                                                                            if ($state === 1) {
                                                                                return true;
                                                                            } else {
                                                                                return false;
                                                                            }
                                                                        }
                                                                    )
                                                                    ->color('info')
                                                                    ->icon('heroicon-o-check-circle'),
                                                            ])->columns(2),
                                                        Group::make()
                                                            ->hidden(function (TanggalPelaksanaanKegiatan $record) {
                                                                return StatusFrekuensi::isMultiTanggalValue($record->frekuensi);
                                                            })
                                                            ->schema([
                                                                TextEntry::make('tanggal_mulai_kegiatan')
                                                                    ->label('Event start date')
                                                                    ->date('d F Y'),
                                                                TextEntry::make('tanggal_selesai_kegiatan')
                                                                    ->label('Event end date')
                                                                    ->date('d F Y'),
                                                                TextEntry::make('jam_mulai')
                                                                    ->label('Jam mulai event'),
                                                                TextEntry::make('jam_selesai')
                                                                    ->label('Jam selesai event'),
                                                            ])->columns(2),
                                                        Group::make()
                                                            ->visible(function (TanggalPelaksanaanKegiatan $record) {
                                                                return StatusFrekuensi::isMultiTanggalValue($record->frekuensi);
                                                            })
                                                            ->schema([
                                                                RepeatableEntry::make('tanggalFrekuensiPelaksanaanProject')
                                                                    ->label('Tanggal pelaksaan')
                                                                    // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                                                    ->table([
                                                                        TableColumn::make('Event start date'),
                                                                        TableColumn::make('Event end date'),
                                                                        TableColumn::make('Jam mulai'),
                                                                        TableColumn::make('Jam selesai'),
                                                                    ])
                                                                    ->schema([
                                                                        TextEntry::make('tanggal_mulai')
                                                                            ->label('Event start date')
                                                                            ->date('d M Y'),

                                                                        TextEntry::make('tanggal_selesai')
                                                                            ->label('Event end date')
                                                                            ->date('d M Y'),

                                                                        TextEntry::make('jam_mulai')
                                                                            ->label('Jam mulai'),

                                                                        TextEntry::make('jam_selesai')
                                                                            ->label('Jam selesai'),
                                                                    ]),
                                                            ])->columnSpanFull(),
                                                        RepeatableEntry::make('kegiatanOutputKunci')
                                                            ->hiddenLabel()
                                                            ->table([
                                                                TableColumn::make('Output kunci'),
                                                            ])
                                                            ->schema([
                                                                TextEntry::make('output_kunci_label')->label('Output kunci'),
                                                            ]),
                                                        RepeatableEntry::make('sasaranPeserta')
                                                            ->hiddenLabel()
                                                            ->table([
                                                                TableColumn::make('Peserta event'),
                                                                TableColumn::make('Jumlah peserta'),
                                                            ])
                                                            ->schema([
                                                                TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                                                                TextEntry::make('jumlah_peserta')->label('Jumlah peserta'),
                                                            ])
                                                            ->placeholder('Event tidak memiliki peserta'),
                                                    ]),
                                            ]),
                                        Tab::make('Desain_Asli')
                                            ->label('Design')
                                            ->visible(function ($record) {
                                                return !empty($record->tanggalPelaksanaanKegiatanDesain);
                                            })
                                            ->schema([
                                                Section::make('Event')
                                                    ->heading(function ($record) {
                                                        // Ambil heading dari tabel desain
                                                        return $record->tanggalPelaksanaanKegiatanDesain?->nama_kegiatan;
                                                    })
                                                    ->collapsible()
                                                    // ->collapsed()
                                                    ->schema([
                                                        Group::make()
                                                            ->schema([
                                                                // Gunakan dot notation: nama_relasi.nama_kolom
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.id')
                                                                    ->hidden(),
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.nama_kegiatan')
                                                                    ->label('Event'),
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.frekuensi')
                                                                    ->label('Frekuensi pelaksanaan event')
                                                                    ->belowContent(function ($state, $record) {
                                                                        // Pengecekan frekuensi untuk data desain
                                                                        // Asumsi state berupa enum atau angka
                                                                        $val = is_object($state) ? $state : $state;

                                                                        if ($val == 4) {
                                                                            // Query biweekly dates khusus milik desain
                                                                            $biWeeklyDate = $record->tanggalPelaksanaanKegiatanDesain->biWeeklyDates()->first();

                                                                            if ($biWeeklyDate) {
                                                                                return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                                                            }
                                                                        }

                                                                        return null;
                                                                    }),
                                                            ])->columns(2),
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.pelaksanaan_termasuk_hari_weekend')
                                                                    ->hiddenLabel()
                                                                    ->formatStateUsing(
                                                                        fn() => 'Pelaksanaan event termasuk di hari weekend'
                                                                    )
                                                                    ->visible(function ($state) {
                                                                        return $state === 1;
                                                                    })
                                                                    ->color('info')
                                                                    ->icon('heroicon-o-check-circle'),
                                                            ])->columns(2),
                                                        Group::make()->schema([
                                                            TextEntry::make('tanggalPelaksanaanKegiatanDesain.tanggal_mulai_kegiatan')
                                                                ->label('Event start date')
                                                                ->date('d F Y'),
                                                            TextEntry::make('tanggalPelaksanaanKegiatanDesain.tanggal_selesai_kegiatan')
                                                                ->label('Event end date')
                                                                ->date('d F Y'),
                                                        ])->columns(2),
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.jam_mulai')
                                                                    ->label('Jam mulai event'),
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.jam_selesai')
                                                                    ->label('Jam selesai event'),
                                                            ])->columns(2),

                                                        RepeatableEntry::make('tanggalPelaksanaanKegiatanDesain.sasaranPeserta')
                                                            ->hiddenLabel()
                                                            ->table([
                                                                TableColumn::make('Peserta event'),
                                                                TableColumn::make('Jumlah peserta'),
                                                            ])
                                                            ->schema([
                                                                TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                                                                TextEntry::make('jumlah_peserta')->label('Jumlah peserta'),
                                                            ])
                                                            ->placeholder('Event tidak memiliki peserta'),
                                                    ]),
                                            ]),
                                    ]),
                            ]),

                        Tab::make('Tujuan event')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::TUJUAN_EVENT))
                            ->badgeColor('info')
                            ->badgeTooltip(function () {
                                return "Ada catatan";
                            })

                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat tujuan event')->count() > 0;
                            })
                            ->icon($statusTujuan['is_found'] || $countTujuanKarakter > 0 ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('tujuan_state')
                                    ->heading($statusTujuan['data'])
                                    ->description($statusTujuan['is_found'] || $countTujuanKarakter > 0 ? 'Tujuan event sudah dibuat.' : 'Mulai dengan menambahkan data tujuan event.')
                                    ->icon($statusTujuan['icon'])
                                    ->visible(fn() => !$statusTujuan['is_found'])
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction('actionTujuan', $statusTujuan, route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editTujuan', [
                                            'record' => $idTanggalPelaksanaanKegiatan,
                                        ])),
                                    ]),
                                Section::make('Tujuan event')
                                    ->collapsible()
                                    // ->collapsed()
                                    ->visible(fn() => $statusTujuan['is_found'])
                                    ->headerActions([
                                        Action::make('edit_tujuan')
                                            ->hidden(auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))
                                            ->visible(fn(TanggalPelaksanaanKegiatan $record) => EventPlanningHelper::canEdit($record))
                                            ->label('Edit tujuan event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editTujuan', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                        EventPlanningHelper::catatanAction('add_notes_tujuan', FasePerencanaan::TUJUAN_EVENT, 'Catatan tujuan event'),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('programKerja.outcome')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Outcome'),
                                            ])
                                            ->schema([
                                                TextEntry::make('outcome')->label('Outcome project'),
                                            ])
                                            ->placeholder('Project tidak memiliki outcome'),
                                        RepeatableEntry::make('tujuanEvent')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Target')
                                                    ->width('50px'),
                                                TableColumn::make('Tujuan event'),
                                            ])
                                            ->schema([
                                                TextEntry::make('target')
                                                    ->placeholder('-'),
                                                TextEntry::make('tujuan_event')
                                                    ->hiddenLabel(),
                                            ]),
                                        RepeatableEntry::make('karakterSpiritualEvent')
                                            ->hiddenLabel()
                                            ->visible(function ($record) {
                                                return $record->karakterSpiritualEvent()->exists();
                                            })
                                            ->table([
                                                TableColumn::make('Karakter yang dituju'),
                                            ])
                                            ->schema([
                                                TextEntry::make('tujuanKarakterSpiritual.tujuan')
                                                    ->hiddenLabel(),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Daftar Panitia')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_PANITIA))
                            ->badgeColor('info')
                            ->badgeTooltip(function () {
                                return "Ada catatan";
                            })
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->count() > 0;
                            })
                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('panitia_state')
                                    ->heading($statusPanitia['data'])
                                    ->description($statusPanitia['is_found'] ? 'Data kepanitiaan sudah dikonfigurasi.' : 'Mulai dengan menambahkan data panitia baru.')
                                    ->icon($statusPanitia['icon'])
                                    ->visible(fn() => !$statusPanitia['is_found'])
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction('actionPanitia', $statusPanitia, route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editPanitia', [
                                            'record' => $idTanggalPelaksanaanKegiatan,
                                        ])),
                                    ]),
                                Section::make('Informasi Panitia')
                                    ->collapsible()
                                    // ->collapsed()
                                    ->visible(fn() => $statusPanitia['is_found'])
                                    ->description('Daftar kepanitiaan berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_panitia')
                                            ->hidden(auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))
                                            ->visible(fn(TanggalPelaksanaanKegiatan $record) => EventPlanningHelper::canEdit($record))
                                            ->label('Edit Kepanitiaan')
                                            ->icon('heroicon-m-pencil-square')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editPanitia', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                        EventPlanningHelper::catatanAction('add_notes_panitia', FasePerencanaan::DAFTAR_PANITIA, 'Catatan panitia event'),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('panitiaEvent') // Sesuai key array di state()
                                            ->hiddenLabel()
                                            ->contained(true)
                                            ->schema([
                                                TextEntry::make('peranPanitia.peran_panitia') // Sesuai key array
                                                    ->label('Peran')
                                                    ->weight('bold')
                                                    ->icon('heroicon-m-identification'),

                                                Grid::make(2)->schema([
                                                    // Level 3: Aktor
                                                    RepeatableEntry::make('aktorPanitiaProgramKerja')
                                                        ->label('Anggota Tim')
                                                        ->schema([
                                                            TextEntry::make('employee.nama')
                                                                ->hiddenLabel()
                                                                ->icon('heroicon-m-user'),
                                                        ])->grid(1)->columnSpan(1),

                                                    // Level 3: Tugas
                                                    Section::make('Tugas')
                                                        ->collapsible()
                                                        ->schema([
                                                            TextEntry::make('tugas')
                                                                ->hiddenLabel()
                                                                ->multiLineFormat(),
                                                        ]),
                                                ]),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Daftar Materi')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_MATERI))
                            ->badgeColor('info')
                            ->badgeTooltip(function () {
                                return "Ada catatan";
                            })
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar materi event')->count() > 0;
                            })
                            ->icon($statusMateri['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('materi_state')
                                    ->heading($statusMateri['data'])
                                    ->description($statusMateri['is_found'] ? 'Data materi sudah tersedia.' : 'Belum ada materi untuk event ini.')
                                    ->icon($statusMateri['icon'])
                                    ->visible(fn() => !$statusMateri['is_found'])
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction('actionMateri', $statusMateri, route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarMateri', [
                                            'record' => $idTanggalPelaksanaanKegiatan,
                                        ])),
                                    ]),
                                Section::make('Informasi materi event')
                                    ->visible(fn() => $statusMateri['is_found'])
                                    ->collapsible()
                                    // ->collapsed()
                                    ->description('Daftar materi event.')
                                    ->headerActions([
                                        Action::make('edit_materi')
                                            ->hidden(auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))

                                            ->visible(fn(TanggalPelaksanaanKegiatan $record) => EventPlanningHelper::canEdit($record))
                                            ->label('Edit Materi')
                                            ->icon('heroicon-m-pencil-square')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarMateri', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                        EventPlanningHelper::catatanAction('add_notes_materi', FasePerencanaan::DAFTAR_MATERI, 'Catatan materi event'),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('daftarMateri')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Materi'),
                                                TableColumn::make('Deskripsi'),
                                            ])
                                            ->schema([
                                                TextEntry::make('materi'),
                                                TextEntry::make('deskripsi')
                                                    ->multiLineFormat(),
                                                // RepeatableEntry::make('tujuanMateri')
                                                //     ->table([
                                                //         TableColumn::make('Tujuan'),
                                                //         TableColumn::make('Keterangan tambahan'),
                                                //     ])
                                                //     ->schema([
                                                //         TextEntry::make('tujuan'),
                                                //         TextEntry::make('karakter')
                                                //     ]),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Daftar SDM Non Panitia')
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar SDM non panitia')->count() > 0;
                            })
                            ->icon($statusSdm['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_SDM))
                            ->badgeColor('info')
                            ->badgeTooltip(function () {
                                return "Ada catatan";
                            })
                            ->schema([
                                EmptyState::make('sdm_state')
                                    ->heading($statusSdm['data'])
                                    ->description($statusSdm['is_found'] ? 'Data sdm non panitia sudah dikonfigurasi.' : 'Mulai dengan menambahkan data sdm non panitia.')
                                    ->icon($statusSdm['icon'])
                                    ->visible(fn() => !$statusSdm['is_found'])
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction('actionSdm', $statusSdm, route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editSdmNonPanitia', [
                                            'record' => $idTanggalPelaksanaanKegiatan,
                                        ])),
                                    ]),
                                Section::make('Informasi SDM Non Panitia')
                                    ->collapsible()
                                    // ->collapsed()
                                    ->visible(fn() => $statusSdm['is_found'])
                                    ->description('Daftar sdm non panitia berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_sdm')
                                            ->hidden(auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))

                                            ->visible(fn(TanggalPelaksanaanKegiatan $record) => EventPlanningHelper::canEdit($record))
                                            ->label('Edit SDM')
                                            ->icon('heroicon-m-pencil-square')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editSdmNonPanitia', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                        EventPlanningHelper::catatanAction('add_notes_sdm', FasePerencanaan::DAFTAR_SDM, 'Catatan daftar sdm bukan panitia event'),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('daftarSdmNonPanitia') // Sesuai key array di state()
                                            ->hiddenLabel()
                                            ->contained(true)
                                            ->schema([
                                                TextEntry::make('peran') // Sesuai key array
                                                    ->label('Peran')
                                                    ->weight('bold')
                                                    ->icon('heroicon-m-identification'),

                                                Grid::make(2)->schema([
                                                    // Level 3: Aktor
                                                    RepeatableEntry::make('aktorSdmBukanPanitia')
                                                        ->label('Nama')
                                                        ->schema([
                                                            TextEntry::make('nama')
                                                                ->hiddenLabel()
                                                                ->icon('heroicon-m-user'),
                                                        ])->grid(1)->columnSpan(1),

                                                    // Level 3: Tugas
                                                    Section::make('Tugas')
                                                        ->collapsible()
                                                        ->schema([
                                                            TextEntry::make('tugas')
                                                                ->hiddenLabel()
                                                                ->multiLineFormat(),
                                                        ]),
                                                ]),
                                            ]),
                                    ]),
                            ]),

                        Tab::make('Daftar Kebutuhan')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_KEBUTUHAN))
                            ->badgeColor('info')
                            ->badgeTooltip(function () {
                                return "Ada catatan";
                            })
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar kebutuhan')->count() > 0;
                            })
                            ->icon($statusKebutuhan['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('kebutuhan_state')
                                    ->heading($statusKebutuhan['data'])
                                    ->description($statusKebutuhan['is_found'] ? 'Data kebutuhan event sudah dikonfigurasi.' : 'Mulai dengan menambahkan data kebutuhan event.')
                                    ->icon($statusKebutuhan['icon'])
                                    ->visible(fn() => !$statusKebutuhan['is_found'])
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction('actionKebutuhan', $statusKebutuhan, route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarKebutuhan', [
                                            'record' => $idTanggalPelaksanaanKegiatan,
                                        ])),
                                    ]),

                                Section::make('Informasi Kebutuhan Event')
                                    ->visible(fn() => $statusKebutuhan['is_found'])
                                    ->description('Rincian daftar kebutuhan yang diperlukan untuk event ini.')
                                    ->collapsible()
                                    // ->collapsed()
                                    ->headerActions([
                                        Action::make('edit_kebutuhan')
                                            ->hidden(auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))
                                            ->visible(fn(TanggalPelaksanaanKegiatan $record) => EventPlanningHelper::canEdit($record))
                                            ->label('Edit kebutuhan event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarKebutuhan', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                        EventPlanningHelper::catatanAction('add_notes_kebutuhan', FasePerencanaan::DAFTAR_KEBUTUHAN, 'Catatan kebutuhan event'),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('kebutuhanEvent')
                                            ->hiddenLabel()
                                            ->schema([
                                                Grid::make(2)
                                                    ->schema([
                                                        TextEntry::make('penyedia_kebutuhan')
                                                            ->label('Nama Penyedia')
                                                            ->placeholder('Contoh: PT ABC / Sarpras'),
                                                        TextEntry::make('tanggal_mulai_dibutuhkan')
                                                            ->label('Tanggal Dibutuhkan')
                                                            ->date('d M Y')
                                                    ]),

                                                RepeatableEntry::make('rincianKebutuhanEvent')
                                                    ->hiddenLabel()
                                                    ->table([
                                                        TableColumn::make('Jumlah'),
                                                        TableColumn::make('Kebutuhan'),
                                                        TableColumn::make('Durasi dibutuhkan (Hari)')
                                                    ])
                                                    ->schema([
                                                        TextEntry::make('jumlah')
                                                            ->numeric()
                                                            ->default(1)
                                                            ->label('Jumlah'),

                                                        TextEntry::make('item_kebutuhan')
                                                            ->label('Kebutuhan')
                                                            ->multiLineFormat()
                                                            ->placeholder('Contoh: ATK / Konsumsi'),
                                                        TextEntry::make('durasi')
                                                            ->numeric()
                                                            ->label('Durasi dibutuhkan (Hari)'),
                                                    ]),
                                            ])
                                            ->columnSpanFull(),
                                    ])
                            ]),
                        Tab::make('Rundown event')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_RUNDOWN))
                            ->badgeColor('info')
                            ->badgeTooltip(function () {
                                return "Ada catatan";
                            })
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar rundown')->count() > 0;
                            })
                            ->icon($statusRundown['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('rundown_state')
                                    ->heading($statusRundown['data'])
                                    ->description($statusRundown['is_found'] ? 'Data rundown sudah dikonfigurasi.' : 'Mulai dengan menambahkan rundown.')
                                    ->icon($statusRundown['icon'])
                                    ->visible(fn() => !$statusRundown['is_found'])
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction('actionRundown', $statusRundown, route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editRundown', [
                                            'record' => $idTanggalPelaksanaanKegiatan,
                                        ])),
                                    ]),
                                Section::make('Informasi Event Rundown')
                                    ->visible(fn() => $statusRundown['is_found'])
                                    ->collapsible()
                                    // ->collapsed()
                                    ->contained()
                                    ->description('Event rundown.')
                                    ->headerActions([
                                        Action::make('edit_rundown')
                                            ->visible(fn(TanggalPelaksanaanKegiatan $record) => EventPlanningHelper::canEdit($record))
                                            ->label('Edit Rundown')
                                            ->icon('heroicon-m-pencil-square')
                                            ->hidden(auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editRundown', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                        EventPlanningHelper::catatanAction('add_notes_rundown', FasePerencanaan::DAFTAR_RUNDOWN, 'Catatan rundown event'),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('rundownTanggal')
                                            ->schema([
                                                Group::make()
                                                    ->schema([
                                                        TextEntry::make('tanggal')
                                                            ->label('Tanggal')
                                                            ->date('d M Y'),
                                                        TextEntry::make('keterangan')
                                                            ->label('Keterangan')
                                                            ->multiLineFormat()
                                                            ->placeholder('Opsional'),
                                                    ])
                                                    ->columns(2),
                                                RepeatableEntry::make('rundownEvent')
                                                    ->table([
                                                        TableColumn::make('Mulai'),
                                                        TableColumn::make('Selesai'),
                                                        TableColumn::make('Aktivitas'),
                                                        TableColumn::make('Materi'),
                                                        TableColumn::make('PIC'),
                                                        TableColumn::make('Lokasi'),

                                                    ])
                                                    ->schema([
                                                        TextEntry::make('jam_mulai')
                                                            ->label('Mulai'),

                                                        TextEntry::make('jam_selesai')
                                                            ->label('Selesai'),
                                                        TextEntry::make('aktivitas')
                                                            ->label('Aktivitas')
                                                            ->multiLineFormat()
                                                            ->placeholder('Contoh: Pembukaan acara'),
                                                        TextEntry::make('daftarMateri.materi')
                                                            ->label('Materi'),
                                                        TextEntry::make('PIC')
                                                            ->label('PIC')
                                                            ->placeholder('Pilih atau isi manual'),

                                                        TextEntry::make('lokasi')
                                                            ->label('Lokasi')
                                                            ->placeholder('Contoh: Aula utama'),
                                                    ]),

                                            ])
                                            ->columnSpanFull()
                                    ])
                            ]),
                        EventPlanningHelper::jadwalBentrokTab(),
                    ])
                    ->columnSpanFull()
                    ->vertical();

        return $schema->components($components);
    }

    protected function syncLinimasa(int $employeeId, bool $makePicEvent = false)
    {
        app(\App\Services\SyncLinimasa::class)->execute($this->getRecord(), $employeeId, $makePicEvent);
    }
}
