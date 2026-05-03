<?php

namespace App\Filament\Pages\Finance;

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
use App\Filament\Helpers\EventPlanningHelper;
use Filament\Schemas\Components\Tabs\Tab;

class ApprovalEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = 'Submited';

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentPlus;

    protected string $view = 'filament.pages.finance.approval-event';


    protected static string|UnitEnum|null $navigationGroup = 'Approval Proposal Perencanaan';

    protected static ?string $navigationLabel = 'Event Approval';

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'Event approval';

    protected static ?string $pluralLabel = 'Event approval';

    public static function getNavigationBadge(): ?string
    {
        $count = ApprovalProposal::where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_FINANCE)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total event budget yang diajukan';
    }

    public function getTabs(): array
    {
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

        // Aplikasikan query berdasarkan tab yang sedang di-klik
        match ($this->activeTab) {
            'Submited' => $query->whereiN('status_approved', StatusApprovalProposal::pendingFinance()),
            'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE),
            'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE),
            default => $query,
        };

        return $table
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('rule_bisnis')
                    ->label('Aturan bisnis')
                    ->getStateUsing(function (Model $record) {
                        return EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['message'];
                    })
                    ->color(function (Model $record) {
                        return EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['color'];
                    })
                    ->icon(function (Model $record) {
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
                    ->visible(fn($record) => $record->status_approved?->isPendingFinance())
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
                Action::make('reject_event')
                    ->label('Reject event')
                    ->color('danger')
                    ->button()
                    ->visible(fn($record) => $record->status_approved?->isPendingFinance())
                    ->icon('heroicon-o-x-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Reject event')
                    ->requiresConfirmation()
                    ->modalDescription('Reject event')
                    ->action(function ($record) {
                        $data = [
                            'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
                        ];

                        // Buat data approval
                        $record->update($data);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Event telah di reject')
                            ->warning()
                            ->send();
                    }),
            ])
            ->defaultSort('stamp_diapprove_kepala_unit', 'desc');
    }
}
