<?php

namespace App\Filament\Resources\ApprovalProposals\Tables;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use App\Utils\Event\EventPlanningHelper;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Event\SuperAdminEventProposalRollbackHelper;
use Illuminate\Support\HtmlString;

class ApprovalProposalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with([
                    'programKerja',
                    'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
                    'tanggalPelaksanaanKegiatan.updateAnggaranProgramKerja',
                    'tanggalPelaksanaanKegiatan.employee',
                    'tanggalPelaksanaanKegiatan.programKerja',
                    'tanggalPelaksanaanKegiatan.sasaranPeserta',
                    'tanggalPelaksanaanKegiatan.biWeeklyDates',
                ])
                    ->leftJoin(
                        'tanggal_pelaksanaan_kegiatan', // Nama tabel relasi di database
                        'approval_proposal.id_tanggal_pelaksanaan_kegiatan', // Foreign key di tabel approval_proposal
                        '=',
                        'tanggal_pelaksanaan_kegiatan.id' // Primary key di tabel relasi
                    )
                    ->select('approval_proposal.*');

                return QueryUtils::applyAccessControl($query, 'programKerja');
            })
            ->striped()
            ->description(function () {
                $orgId = auth()->user()->organizationId();
                if (!$orgId) {
                    return null;
                }
                $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                $message = 'Total Real Unit: Rp ' . number_format($check['total'], 0, ',', '.') . ' / Baseline: Rp ' . number_format($check['baseline'], 0, ',', '.') . ' (' . round($check['percentage'], 1) . '%)';

                if ($check['exceeds']) {
                    return new HtmlString(
                        '<div style="color: #e53e3e; font-weight: bold; margin-top: 6px;">' .
                            '⚠️ WARNING: Total Anggaran Unit Melebihi Batas 5% Baseline (' . round($check['percentage'], 1) . '%)!<br>' .
                            $message .
                            '</div>'
                    );
                }

                return new HtmlString(
                    '<div style="color: #4b5563; margin-top: 6px;">' .
                        $message .
                        '</div>'
                );
            })
            ->columns([
                EventPlanningHelper::getRuleBisnisColumn(false),
                \App\Utils\Event\EventScheduleConflictHelper::getConflictTableColumn(),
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
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Frekuensi Pelaksanaan')
                    ->state(fn($record) => DisplayJadwalPelaksanaan::fetch($record->tanggalPelaksanaanKegiatan))
                    ->color(fn($record) => DisplayJadwalPelaksanaan::getColor($record->tanggalPelaksanaanKegiatan))
                    ->tooltip(fn($record) => DisplayJadwalPelaksanaan::getTooltip($record->tanggalPelaksanaanKegiatan))
                    ->bulleted()
                    ->listWithLineBreaks(),
                \App\Utils\Event\EventBudgetDetailsHelper::getBudgetTableColumn(),
                \App\Utils\Event\ApprovalDeadlineHelper::getSlaColumn(
                    'stamp_diajukan_ke_kepala_unit',
                    5,
                    StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                    fn($rec) => $rec->status_approved?->isApprovedOrAdvancedKU()
                ),
            ])
            ->tap(fn(Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'programKerja.nama_program_kerja', 'tanggalPelaksanaanKegiatan.employee.nama'],
            ))
            ->filters([
                \App\Filament\Filters\QuartalSelectFilter::make()
                    ->forRelationship('tanggalPelaksanaanKegiatan', 'tanggal_mulai_kegiatan')
                    ->withoutDefault()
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
                        $record->update($status);

                        // Simpan catatan reject
                        $record->revisiEvent()->create([
                            'keterangan_revisi' => $data['catatan'],
                            'id_user' => auth()->id(),
                            'status_revisi' => 0,
                        ]);

                        // Kirim notifikasi sukses
                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Event telah di reject dengan catatan')
                            ->warning()
                            ->send();
                    }),

                Action::make('lihat_catatan')
                    ->label('Lihat Catatan')
                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                    ->color('warning')
                    ->visible(fn($record) => $record->revisiEvent()->exists())
                    ->modalHeading('Catatan Reject')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->infolist(fn($record) => \App\Filament\Components\Schema\EventRevisionSchema::make($record)),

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
                Action::make('kembalikan_ke_perencanaan_super_admin')
                    ->label('Kembalikan ke Perencanaan (Super Admin)')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->visible(fn($record) => $record->tanggalPelaksanaanKegiatan && SuperAdminEventProposalRollbackHelper::canRollbackToPerencanaan($record->tanggalPelaksanaanKegiatan, auth()->user()))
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
                    ->action(function (array $data, $record) {
                        $result = SuperAdminEventProposalRollbackHelper::rollbackToPerencanaan($record->tanggalPelaksanaanKegiatan, $data['alasan'], auth()->user());
                        if ($result['success']) {
                            Notification::make()
                                ->title('Berhasil Dikembalikan ke Perencanaan')
                                ->body($result['message'])
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Gagal Mengembalikan ke Perencanaan')
                                ->body($result['message'] ?? 'Terjadi kesalahan.')
                                ->danger()
                                ->send();
                        }
                    })
                    ->closeModalByClickingAway(false),
            ])
            ->defaultSort('tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan', 'asc');
    }
}
