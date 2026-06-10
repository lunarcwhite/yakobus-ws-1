<?php

namespace App\Filament\Resources\ApprovalProposals\Tables;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use App\Models\PenjadwalanHariLibur;
use App\Models\QuartalDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonPeriod;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use App\Utils\Event\EventPlanningHelper;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;

class ApprovalProposalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with([
                    'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
                    'tanggalPelaksanaanKegiatan.employee',
                    'tanggalPelaksanaanKegiatan.programKerja'
                ])
                    ->whereHas('programKerja', function ($query) {
                        $query->where('id_organization', auth()->user()->id_organization);
                    })
                    ->leftJoin(
                        'tanggal_pelaksanaan_kegiatan', // Nama tabel relasi di database
                        'approval_proposal.id_tanggal_pelaksanaan_kegiatan', // Foreign key di tabel approval_proposal
                        '=',
                        'tanggal_pelaksanaan_kegiatan.id' // Primary key di tabel relasi
                    )
                    ->select('approval_proposal.*');
            })
            ->striped()
            ->columns([
                TextColumn::make('rule_bisnis')
                    ->label('Aturan bisnis')
                    ->getStateUsing(function (Model $record) {
                        $orgId = $record->programKerja?->id_organization;
                        $warning = '';
                        if ($orgId) {
                            $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                            if ($check['exceeds']) {
                                $warning = '⚠️ WARNING: Total Anggaran Unit Melebihi Batas 5% Baseline (' . round($check['percentage'], 1) . '%)!';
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

                TextColumn::make('stamp_diajukan_ke_kepala_unit')
                    ->label('Sisa Hari Approval')
                    ->badge()
                    ->alignCenter()
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->status_approved === StatusApprovalProposal::DIREJECT_KEPALA_UNIT) {
                            return 'Rejected';
                        }

                        if (
                            $record->status_approved?->isApprovedOrAdvancedKU()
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

                        // 2. Kalkulasi Deadline (Waktu diajukan + 5 Hari Kerja valid)
                        $deadline = Carbon::parse($state);
                        $daysAdded = 0;

                        while ($daysAdded < 5) {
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
                        if ($record->status_approved === StatusApprovalProposal::DIREJECT_KEPALA_UNIT) {
                            return 'danger';
                        }

                        if (
                            $record->status_approved?->isApprovedOrAdvancedKU()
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

                        while ($daysAdded < 5) {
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
            ])
            ->filters([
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
            ->recordUrl(null)
            ->recordActions([
                Action::make('submit_event')
                    ->label('Approve dan Ajukan event')
                    ->color('info')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole('KEPALA_UNIT') && $record->status_approved == StatusApprovalProposal::DIAJUKAN;
                    })
                    ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Approve dan ajukan event ke Finance & Operation')
                    ->requiresConfirmation()
                    ->modalDescription('Approve dan ajukan event ke Finance & Operation')
                    ->modalWidth('3xl')
                    ->modalDescription(function ($record) {
                        $conflict = EventPlanningHelper::checkScheduleConflict($record->tanggalPelaksanaanKegiatan);
                        $base = 'Approve dan ajukan event ke Finance & Operation.';
                        if ($conflict) {
                            return new HtmlString("<strong>Konflik Jadwal Terdeteksi!</strong><br>Silakan tinjau detail di bawah sebelum melanjutkan.<br><br><strong>{$base}</strong>");
                        }
                        return $base;
                    })
                    ->schema(function ($record) {
                        $conflicts = \App\Utils\Event\EventScheduleConflictHelper::getRawConflicts($record->tanggalPelaksanaanKegiatan);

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
                        if (!$record->tanggalPelaksanaanKegiatan->anggaranProgramKerja()->exists()) {
                            EventPlanningHelper::copyDataToFirstFrekuensi($record->tanggalPelaksanaanKegiatan);
                            $status = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
                        }
                        $data = [
                            'status_approved' => $status,
                            'stamp_diapprove_kepala_unit' => now()
                        ];

                        // Buat data approval
                        $record->update($data);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Proposal berhasil diajukan ke Finance & Operation.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject_event')
                    ->label('Reject event')
                    ->color('danger')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole('KEPALA_UNIT') && $record->status_approved == StatusApprovalProposal::DIAJUKAN;
                    })
                    ->icon('heroicon-o-x-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Reject event')
                    ->requiresConfirmation()
                    ->modalDescription('Reject event')
                    ->action(function ($record) {
                        $data = [
                            'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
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

                Action::make('submit_event_unit')
                    ->label('Approve dan Ajukan event (Eskalasi)')
                    ->color('info')
                    ->requiresConfirmation()
                    ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                    ->tooltip('Approve dan ajukan event ke Finance & Operation')
                    ->modalDescription('Apakah Anda yakin ingin mengambil alih approval dan mengajukan event ini ke Finance & Operation?')
                    ->visible(function ($record) {
                        // 1. Cek Role: Hanya user dengan role 'UNIT' (Deputy Head) yang bisa melihat
                        if (!auth()->user()->hasRole('UNIT')) {
                            return false;
                        }

                        // 2. Cek Status: Hanya muncul jika statusnya masih DIAJUKAN
                        // (Mencegah tombol muncul di proposal yang sudah direject atau diapprove)
                        if ($record->status_approved !== StatusApprovalProposal::DIAJUKAN) {
                            return false;
                        }

                        // 3. Cek SLA 5 Hari Kerja: Tombol HANYA muncul jika sudah terlewat batas waktu
                        if (empty($record->stamp_diajukan_ke_kepala_unit)) {
                            return false; // Jaga-jaga jika stamp kosong
                        }

                        // Ambil data libur dari cache (yang sudah di-set di method table column sebelumnya)
                        $holidayDates = Cache::get('holiday_dates_array', []);

                        $deadline = Carbon::parse($record->stamp_diajukan_ke_kepala_unit);
                        $daysAdded = 0;

                        while ($daysAdded < 5) {
                            $deadline->addDay();
                            if (!$deadline->isWeekend() && !in_array($deadline->format('Y-m-d'), $holidayDates)) {
                                $daysAdded++;
                            }
                        }
                        $deadline->endOfDay();

                        // Mengembalikan nilai true (muncul) HANYA jika waktu sekarang melewati deadline
                        return now()->isAfter($deadline);
                    })
                    ->action(function ($record) {
                        $status = StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT;
                        if (!$record->tanggalPelaksanaanKegiatan()->anggaranProgramKerja()->exists()) {
                            $status = StatusApprovalProposal::DIAPPROVE_UNIT;
                        }
                        $data = [
                            'status_approved' => $status,
                            'stamp_diapprove_kepala_unit' => now(),
                            'stamp_waktu_under_review' => now(),
                        ];

                        // Buat data approval
                        $record->update($data);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Eskalasi Berhasil!')
                            ->body('Proposal telah diambil alih dan berhasil diajukan ke Finance & Operation.')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan', 'asc');
    }
}
