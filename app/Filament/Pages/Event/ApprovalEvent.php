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
            'Submited' => Tab::make()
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
                'Submited' => $query->whereIn('status_approved', StatusApprovalProposal::pendingFinance()),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE),
                'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE),
                default => $query->whereIn('status_approved', StatusApprovalProposal::pendingFinance()),
            };
        }

        return $table
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('rule_bisnis')
                    ->label('Aturan bisnis')
                    ->getStateUsing(function (Model $record) {
                        $orgId = $record->programKerja?->id_organization;
                        $warning = '';
                        if ($orgId) {
                            $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                            $warning = 'Total Real Unit: Rp ' . number_format($check['total'], 0, ',', '.') . ' / Baseline: Rp ' . number_format($check['baseline'], 0, ',', '.');
                            if ($check['exceeds']) {
                                $warning = '⚠️ WARNING: Melebihi Batas 5% Baseline (' . round($check['percentage'], 1) . '%)!' . " \n" . $warning;
                            }
                        }
                        $ruleMessage = EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['message'];
                        return $warning ? $warning . " \n" . $ruleMessage : $ruleMessage;
                    })
                    ->color(function (Model $record) {
                        $orgId = $record->programKerja?->id_organization;
                        if ($orgId) {
                            $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                            if ($check['exceeds']) {
                                return 'danger';
                            }
                        }
                        return EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['color'];
                    })
                    ->icon(function (Model $record) {
                        $orgId = $record->programKerja?->id_organization;
                        if ($orgId) {
                            $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                            if ($check['exceeds']) {
                                return 'heroicon-m-exclamation-triangle';
                            }
                        }
                        return EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['icon'];
                    })
                    ->wrap(),
                TextColumn::make('jadwal_conflict')
                    ->label('Status Jadwal')
                    ->getStateUsing(function (Model $record) {
                        return EventPlanningHelper::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['message'];
                    })
                    ->color(function (Model $record) {
                        return EventPlanningHelper::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['color'];
                    })
                    ->icon(function (Model $record) {
                        return EventPlanningHelper::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['icon'];
                    })
                    ->wrap(),
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->wrap(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->url(function ($record) {
                        return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]);
                    })
                    ->description('Lihat event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('view', ['record' => $record->tanggalPelaksanaanKegiatan->id_program_kerja]);
                    })
                    ->description('Lihat project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggalPelaksanaanKegiatan.tanggal_mulai_kegiatan')
                    ->date('d F Y')
                    ->alignCenter()

                    ->label('Tanggal pelaksanaan')
                    ->sortable(),
                TextColumn::make('total_budget')
                    ->getStateUsing(function (Model $record) {
                        return $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja()->sum('total_budget_line');
                    })
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),

                TextColumn::make('stamp_diapprove_kepala_unit')
                    ->label('Sisa Hari Approval')
                    ->badge()
                    ->alignCenter()
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->status_approved === StatusApprovalProposal::DIREJECT_FINANCE) {
                            return 'Rejected';
                        }

                        if (
                            $record->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE
                        ) {
                            return 'Sudah diapprove';
                        }

                        if (empty($state)) {
                            return '-';
                        }

                        // 1. Ambil & Ekstrak semua tanggal libur (Di-cache 1 jam agar web tidak lemot)
                        $holidayDates = Cache::remember('holiday_dates_array', 3600, function () {
                            $holidays = PenjadwalanHariLibur::all();
                            $dates = [];
                            foreach ($holidays as $holiday) {
                                // CarbonPeriod otomatis menjabarkan rentang start_date sampai end_date
                                $period = CarbonPeriod::create($holiday->start_date, $holiday->end_date);
                                foreach ($period as $date) {
                                    $dates[] = $date->format('Y-m-d');
                                }
                            }
                            return array_unique($dates);
                        });

                        $now = now(); // Saat ini (Sesuai konteks: Minggu, 26 April 2026)

                        // 2. Kalkulasi Deadline (Waktu diajukan + 7 Hari Kerja valid)
                        $deadline = Carbon::parse($state);
                        $daysAdded = 0;

                        while ($daysAdded < 7) {
                            $deadline->addDay();
                            $isHoliday = in_array($deadline->format('Y-m-d'), $holidayDates);

                            // Tambahkan hitungan hanya jika BUKAN weekend DAN BUKAN hari libur
                            if (!$deadline->isWeekend() && !$isHoliday) {
                                $daysAdded++;
                            }
                        }
                        $deadline->endOfDay();

                        // 3. Jika sudah MELEWATI deadline
                        if ($now->isAfter($deadline)) {
                            $terlewat = 0;
                            $current = $deadline->copy()->startOfDay();
                            $end = $now->copy()->startOfDay();

                            // Hitung berapa hari kerja yang sudah terlewat
                            while ($current->isBefore($end)) {
                                $current->addDay();
                                $isHoliday = in_array($current->format('Y-m-d'), $holidayDates);
                                if (!$current->isWeekend() && !$isHoliday) {
                                    $terlewat++;
                                }
                            }

                            $isTodayHoliday = in_array($now->format('Y-m-d'), $holidayDates);
                            if ($terlewat === 0 && ($now->isWeekend() || $isTodayHoliday)) {
                                return 'Menunggu hari kerja (Batas waktu terlewat)';
                            }

                            return 'Terlewat ' . abs($terlewat) . ' hari kerja (Eskalasi Deputy Head)';
                        }

                        // 4. Jika MASIH DALAM masa deadline (Hitung sisa hari)
                        $diff = 0;
                        $current = $now->copy()->startOfDay();
                        $end = $deadline->copy()->startOfDay();

                        while ($current->isBefore($end)) {
                            $current->addDay();
                            $isHoliday = in_array($current->format('Y-m-d'), $holidayDates);
                            if (!$current->isWeekend() && !$isHoliday) {
                                $diff++;
                            }
                        }

                        $isTodayHoliday = in_array($now->format('Y-m-d'), $holidayDates);

                        // Pesan jika dibuka pada weekend atau hari libur nasional
                        if ($now->isWeekend() || $isTodayHoliday) {
                            return 'Libur/Akhir Pekan (Sisa ' . $diff . ' hari kerja)';
                        }

                        if ($diff === 0) {
                            return 'Hari terakhir approval!';
                        }

                        return $diff . ' Hari kerja tersisa';
                    })
                    ->color(function ($state, $record) {
                        if ($record->status_approved === StatusApprovalProposal::DIREJECT_FINANCE) {
                            return 'danger';
                        }

                        if (
                            $record->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE
                        ) {
                            return 'success';
                        }

                        if (empty($state)) {
                            return 'gray';
                        }

                        // Ambil array libur dari Cache (instan, karena sudah di-load di formatStateUsing)
                        $holidayDates = Cache::get('holiday_dates_array', []);

                        $deadline = Carbon::parse($state);
                        $daysAdded = 0;

                        while ($daysAdded < 7) {
                            $deadline->addDay();
                            if (!$deadline->isWeekend() && !in_array($deadline->format('Y-m-d'), $holidayDates)) {
                                $daysAdded++;
                            }
                        }
                        $deadline->endOfDay();
                        $now = now();

                        if ($now->isAfter($deadline)) {
                            return 'danger'; // Lewat deadline -> Merah
                        }

                        // Estimasi peringatan jika deadline mepet (<= 2 hari normal)
                        $diffRaw = $now->diffInDays($deadline, false);
                        if ($diffRaw <= 2) {
                            return 'warning'; // Kuning
                        }

                        return 'info'; // Biru
                    })
                    ->sortable(),
                TextColumn::make('status_approved')
                    ->label('Status approval')
                    ->alignCenter()
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->relationship('programKerja.organization', 'nama_organization'),
                SelectFilter::make('quartal_filter')
                    ->label('Filter Quartal')
                    ->indicator('Quartal')
                    ->options(function () {
                        return QuartalDate::all()->mapWithKeys(function ($q) {
                            $start = Carbon::parse($q->tanggal_mulai)->format('d M');
                            $end = Carbon::parse($q->tanggal_selesai)->format('d M');
                            return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
                        });
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            $quartal = QuartalDate::find($data['value']);

                            if ($quartal) {
                                $start = Carbon::parse($quartal->tanggal_mulai)->format('m-d');
                                $end = Carbon::parse($quartal->tanggal_selesai)->format('m-d');

                                return $query->whereHas('tanggalPelaksanaanKegiatan', function (Builder $q) use ($start, $end) {
                                    // Cek apakah tanggal menyilang tahun (misal: Des ke Jan)
                                    if ($start > $end) {
                                        // Jika menyilang, gunakan OR (Bulan >= Des ATAU Bulan <= Jan)
                                        $q->where(function ($subQ) use ($start, $end) {
                                            $subQ->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') >= ?", [$start])
                                                ->orWhereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') <= ?", [$end]);
                                        });
                                    } else {
                                        // Jika di tahun yang sama, gunakan AND seperti biasa
                                        $q->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') >= ?", [$start])
                                            ->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') <= ?", [$end]);
                                    }
                                });
                            }
                        }

                        return $query;
                    })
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
                            $notifBody = 'Proposal direject oleh Executive Director (PIC & Kepala Unit dinotifikasi).';
                        } elseif ($user->hasRole('YAYASAN')) {
                            $status = StatusApprovalProposal::DIREJECT_YAYASAN;
                            $notifBody = 'Proposal direject oleh Yayasan (PIC, Kepala Unit & Executive Director dinotifikasi).';
                        } else {
                            $notifBody = 'Proposal direject oleh Keuangan (PIC & Kepala Unit dinotifikasi).';
                        }

                        $record->update([
                            'status_approved' => $status,
                        ]);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body($notifBody)
                            ->warning()
                            ->send();
                    }),
            ])
            ->defaultSort('stamp_diapprove_kepala_unit', 'desc');
    }
}
