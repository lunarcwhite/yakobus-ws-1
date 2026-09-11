<?php

namespace App\Filament\Pages\Honor;

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\PengajuanHonor;
use App\Models\Organization;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use App\Filament\Filters\BulanSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Support\Facades\Storage;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\CheckboxColumn;
use UnitEnum;
use Illuminate\Support\Facades\Http;
use App\Models\HonorEkskur;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorPendalamanMateri;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiAkademikHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiNonAkademikHonorImporter;
use App\Services\PendalamanMateri\PendalamanMateriHonorImporter;
use App\Utils\Honor\RekapHonorMatcher;
use Illuminate\Support\Facades\DB;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;

class ApprovalHonorKeuangan extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = 'Pending';

    protected string $view = 'filament.pages.honor.approval-honor-keuangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'Approval Honor';

    protected static ?string $title = 'Approval Honor';

    protected static ?int $navigationSort = 1;

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    public static function getNavigationBadge(): ?string
    {
        return PengajuanHonor::query()
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
            ->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN', 'PLH']) ?? false;
    }

    public function getTabs(): array
    {
        return [
            'Pending' => Tab::make()
                ->icon('heroicon-m-clock')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                        ->count()
                ),
            'Approved' => Tab::make()
                ->icon('heroicon-m-check-circle')
                ->badgeColor('success')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)
                        ->whereNotNull('rekap_honor_per_orang_id')
                        ->count()
                ),
            'Belum Ter-Rekap' => Tab::make()
                ->icon('heroicon-m-exclamation-triangle')
                ->badgeColor('warning')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)
                        ->whereNull('rekap_honor_per_orang_id')
                        ->count()
                ),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-x-circle')
                ->badgeColor('danger')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE)
                        ->count()
                ),
        ];
    }

    public function table(Table $table): Table
    {
        $query = PengajuanHonor::query()->with(['honorable']);

        match ($this->activeTab) {
            'Pending' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
            'Approved' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNotNull('rekap_honor_per_orang_id'),
            'Belum Ter-Rekap' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNull('rekap_honor_per_orang_id'),
            'Rejected' => $query->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE),
            default => null,
        };

        return $table
            ->query($query)
            ->striped()
            ->groups([
                Group::make('nama_employee')
                    ->label('Nama Pegawai / Pelatih')
                    ->collapsible(),
                Group::make('kegiatan')
                    ->label('Kegiatan / Sesi Ekskul')
                    ->collapsible(),
                Group::make('tanggal')
                    ->label('Tanggal Pertemuan')
                    ->collapsible(),
                Group::make('unit')
                    ->label('Unit Organisasi')
                    ->collapsible(),
                Group::make('source')
                    ->label('Tipe / Sumber Data')
                    ->getTitleFromRecordUsing(fn(PengajuanHonor $record) => match ($record->source) {
                        'Ekskur' => 'Ekskul',
                        'Bina Prestasi Akademik' => 'Binpres Akademik',
                        'Bina Prestasi Non-Akademik' => 'Binpres Non-Akademik',
                        'Pendalaman Materi' => 'Pendalaman Materi',
                        'Non-Ekskur' => 'Non-Ekskur / Event',
                        default => $record->source ?? '-',
                    })
                    ->collapsible(),
            ])
            ->defaultGroup('nama_employee')
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => Bulan::fromInt((int)$state))
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Unit')
                    ->sortable()
                    ->badge()
                    ->color('info'),
                TextColumn::make('nama_employee')
                    ->label('Nama Pegawai')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan / Ekskul')
                    ->searchable()
                    ->sortable()
                    ->description(function ($record) {
                        $parts = [];

                        $monitoringId = $record->honorable?->monitoring_id ?? null;
                        if ($monitoringId && ($record->honorable instanceof HonorEkskur || $record->honorable instanceof HonorBinaPrestasiAkademik || $record->honorable instanceof HonorBinaPrestasiNonAkademik || $record->honorable instanceof HonorPendalamanMateri)) {
                            $honorableClass = get_class($record->honorable);
                            $siblingCount = PengajuanHonor::query()
                                ->where('honorable_type', $honorableClass)
                                ->whereHasMorph('honorable', [$honorableClass], function ($q) use ($monitoringId) {
                                    $q->where('monitoring_id', $monitoringId);
                                })
                                ->distinct('nama_employee')
                                ->count('nama_employee');

                            if ($siblingCount > 1) {
                                $parts[] = "👥 Sesi Bersama ({$siblingCount} Pelatih)";
                            }
                        }

                        if ($record->source === 'Ekskur' && $record->honorable) {
                            $status = $record->honorable->api_approval_status;
                            if ($status === 'resubmitted') {
                                $parts[] = '🔄 Pengajuan Ulang';
                            }
                        }

                        return !empty($parts) ? implode(' | ', $parts) : null;
                    })
                    ->tooltip(function ($record) {
                        $monitoringId = $record->honorable?->monitoring_id ?? null;
                        if ($monitoringId && ($record->honorable instanceof HonorEkskur || $record->honorable instanceof HonorBinaPrestasiAkademik || $record->honorable instanceof HonorBinaPrestasiNonAkademik || $record->honorable instanceof HonorPendalamanMateri)) {
                            $honorableClass = get_class($record->honorable);
                            $siblings = PengajuanHonor::query()
                                ->where('honorable_type', $honorableClass)
                                ->whereHasMorph('honorable', [$honorableClass], function ($q) use ($monitoringId) {
                                    $q->where('monitoring_id', $monitoringId);
                                })
                                ->pluck('nama_employee')
                                ->filter()
                                ->unique()
                                ->values();

                            if ($siblings->count() > 1) {
                                return 'Pelatih di sesi ini: ' . $siblings->join(', ');
                            }
                        }
                        return null;
                    })
                    ->color(function ($record) {
                        if ($record->source === 'Ekskur' && $record->honorable?->api_approval_status === 'resubmitted') {
                            return 'warning';
                        }
                        return null;
                    }),
                TextColumn::make('source')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            'Ekskur' => 'Ekskul',
                            'Bina Prestasi Akademik' => 'Binpres Akademik',
                            'Bina Prestasi Non-Akademik' => 'Binpres Non-Akademik',
                            'Pendalaman Materi' => 'Pendalaman Materi',
                            'Non-Ekskur' => 'Non-Ekskur / Event',
                            default => $state,
                        };
                    })
                    ->color(function ($state) {
                        return match ($state) {
                            'Ekskur' => 'warning',
                            'Bina Prestasi Akademik' => 'success',
                            'Bina Prestasi Non-Akademik' => 'info',
                            'Pendalaman Materi' => 'info',
                            'Non-Ekskur' => 'primary',
                            default => 'primary',
                        };
                    })
                    ->sortable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->alignCenter()
                    ->color('info')
                    ->formatStateUsing(function ($state, PengajuanHonor $record) {
                        if ($state && preg_match('/^(.*?)\s*\(\d{1,2}:\d{2}/', $state, $matches)) {
                            return trim($matches[1]);
                        }
                        return $state;
                    })
                    ->description(fn(PengajuanHonor $record) => $record->waktu_pertemuan)
                    ->tooltip(fn(PengajuanHonor $record) => $record->waktu_pertemuan ? "Waktu: {$record->waktu_pertemuan}" : null)
                    ->sortable(),
                TextColumn::make('fee')
                    ->label('Honor')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
                CheckboxColumn::make('transport')
                    ->disabled(fn() => ! (auth()->user()?->hasRole('KEUANGAN') ?? false))
                    ->label('Transport')
                    ->alignCenter(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->label('Disubmit')
                    ->dateTime('d M Y, H:i')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('approved_ku_at')
                    ->label('Diapprove KU')
                    ->dateTime('d M Y, H:i')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('approved_at')
                    ->label('Diapprove Finance')
                    ->dateTime('d M Y, H:i')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('catatan')
                    ->label('Alasan Penolakan')
                    ->color('danger')
                    ->wrap()
                    ->visible(fn() => $this->activeTab === 'Rejected')
                    ->placeholder('-'),
                TextColumn::make('bukti')
                    ->label('Bukti Kehadiran / Absensi')
                    ->getStateUsing(fn($record) => ($record->source === 'Non-Ekskur' ? $record->honorable?->bukti : $record->honorable?->link_absensi) ? 'Lihat Kehadiran / Absensi' : '-')
                    ->color('primary')
                    ->url(function ($record) {
                        if ($record->source === 'Non-Ekskur') {
                            $bukti = $record->honorable?->bukti;
                            return $bukti ? Storage::url($bukti) : null;
                        } else {
                            $link = $record->honorable?->link_absensi;
                            if (empty($link)) {
                                return null;
                            }
                            if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://')) {
                                return $link;
                            }
                            $baseUrl = rtrim(config('app.ws2_url'), '/');
                            if (str_ends_with($baseUrl, '/api')) {
                                $baseUrl = substr($baseUrl, 0, -4);
                            }
                            return $baseUrl . '/' . ltrim($link, '/');
                        }
                    })
                    ->openUrlInNewTab(),
            ])
            ->filters([
                BulanSelectFilter::make(),
                SelectFilter::make('unit')
                    ->label('Unit')
                    ->options(function () {
                        return Organization::query()
                            ->yangDitampilkan()
                            ->distinct()
                            ->pluck('nama_organization', 'nama_organization')
                            ->toArray();
                    }),
                SelectFilter::make('source')
                    ->label('Tipe / Sumber')
                    ->options([
                        'Non-Ekskur' => 'Non-Ekskur / Event',
                        'Ekskur' => 'Ekskul',
                        'Bina Prestasi Akademik' => 'Binpres Akademik',
                        'Bina Prestasi Non-Akademik' => 'Binpres Non-Akademik',
                        'Pendalaman Materi' => 'Pendalaman Materi',
                    ]),
                SelectFilter::make('transport')
                    ->label('Status Transport')
                    ->options([
                        '1' => 'Dengan Transport (+Rp 60.000)',
                        '0' => 'Tanpa Transport',
                    ])
                    ->query(function ($query, array $data) {
                        if (($data['value'] ?? null) === '1') {
                            return $query->where('transport', true);
                        }
                        if (($data['value'] ?? null) === '0') {
                            return $query->where('transport', false);
                        }
                        return $query;
                    }),
            ])
            ->recordActions([
                Action::make('view_detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn(PengajuanHonor $record) => "Detail Pengajuan Honor - {$record->nama_employee}")
                    ->modalDescription(fn(PengajuanHonor $record) => "Unit: {$record->unit} | Bulan: " . Bulan::fromInt((int)$record->bulan))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(function (PengajuanHonor $record) {
                        $monitoringId = $record->honorable?->monitoring_id ?? null;
                        $siblings = collect([$record]);
                        if ($monitoringId && ($record->honorable instanceof HonorEkskur || $record->honorable instanceof HonorBinaPrestasiAkademik || $record->honorable instanceof HonorBinaPrestasiNonAkademik || $record->honorable instanceof HonorPendalamanMateri)) {
                            $honorableClass = get_class($record->honorable);
                            $siblings = PengajuanHonor::query()
                                ->where('honorable_type', $honorableClass)
                                ->whereHasMorph('honorable', [$honorableClass], function ($q) use ($monitoringId) {
                                    $q->where('monitoring_id', $monitoringId);
                                })
                                ->get();
                        }

                        return view('filament.pages.honor.modal-detail-honor', [
                            'record' => $record,
                            'siblings' => $siblings,
                        ]);
                    }),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Laporan Honor')
                    ->modalDescription(function (PengajuanHonor $record) {
                        $monitoringId = $record->honorable?->monitoring_id ?? null;
                        if ($monitoringId && ($record->honorable instanceof HonorEkskur || $record->honorable instanceof HonorBinaPrestasiAkademik || $record->honorable instanceof HonorBinaPrestasiNonAkademik || $record->honorable instanceof HonorPendalamanMateri)) {
                            $siblings = PengajuanHonor::query()
                                ->where('honorable_type', get_class($record->honorable))
                                ->whereHasMorph('honorable', [get_class($record->honorable)], function ($q) use ($monitoringId) {
                                    $q->where('monitoring_id', $monitoringId);
                                })
                                ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                                ->pluck('nama_employee')
                                ->filter()
                                ->unique()
                                ->values();

                            if ($siblings->count() > 1) {
                                return "Sesi pertemuan ini dihadiri oleh {$siblings->count()} pelatih (" . $siblings->join(', ') . "). Persetujuan berlaku untuk seluruh pelatih pada sesi ini karena bukti presensi merupakan satu kesatuan.";
                            }
                        }

                        return 'Apakah Anda yakin ingin menyetujui pengajuan honor ini?';
                    })
                    ->visible(fn($record) => $this->activeTab === 'Pending')
                    ->visible(fn() => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true)
                    ->action(function (PengajuanHonor $record) {
                        $isWs2 = ($record->honorable instanceof HonorEkskur || $record->honorable instanceof HonorBinaPrestasiAkademik || $record->honorable instanceof HonorBinaPrestasiNonAkademik || $record->honorable instanceof HonorPendalamanMateri);
                        $monitoringId = $isWs2 ? ($record->honorable?->monitoring_id ?? null) : null;

                        if ($monitoringId) {
                            $honorableClass = get_class($record->honorable);
                            $siblingPengajuans = PengajuanHonor::query()
                                ->where('honorable_type', $honorableClass)
                                ->whereHasMorph('honorable', [$honorableClass], function ($q) use ($monitoringId) {
                                    $q->where('monitoring_id', $monitoringId);
                                })
                                ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                                ->with('honorable')
                                ->get();

                            if ($siblingPengajuans->isEmpty()) {
                                $siblingPengajuans = collect([$record]);
                            }

                            $statusBefore = $record->honorable->api_approval_status ?? 'pending';
                            $this->syncToWs2($monitoringId, 'approve_finance', statusBefore: $statusBefore, honorable: $record->honorable);

                            foreach ($siblingPengajuans as $sibling) {
                                $sibling->honorable?->update(['api_approval_status' => 'approve_finance', 'catatan_reject_api' => null]);
                                $sibling->update([
                                    'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                    'approved_at' => now(),
                                    'rejected_at' => null,
                                ]);

                                $rekap = RekapHonorMatcher::findOrCreateForPengajuan($sibling);
                                if ($rekap) {
                                    $sibling->update([
                                        'rekap_honor_per_orang_id' => $rekap->id,
                                    ]);
                                }
                            }

                            $coachCount = $siblingPengajuans->count();
                            $msg = $coachCount > 1
                                ? "Laporan Honor untuk sesi pertemuan ini ({$coachCount} pelatih) berhasil diapprove"
                                : 'Laporan Honor Berhasil Diapprove';

                            Notification::make()
                                ->title($msg)
                                ->success()
                                ->send();
                        } else {
                            $record->update([
                                'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                'approved_at' => now(),
                                'rejected_at' => null,
                            ]);

                            $rekap = RekapHonorMatcher::findOrCreateForPengajuan($record);
                            if ($rekap) {
                                $record->update([
                                    'rekap_honor_per_orang_id' => $rekap->id,
                                ]);
                            }

                            Notification::make()
                                ->title('Laporan Honor Berhasil Diapprove')
                                ->success()
                                ->send();
                        }
                    }),
                Action::make('hubungkan_rekap')
                    ->label('Hubungkan ke Rekap')
                    ->icon('heroicon-o-link')
                    ->color('warning')
                    ->visible(fn() => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true)
                    ->visible(fn($record) => $this->activeTab === 'Belum Ter-Rekap')
                    ->schema([
                        Select::make('rekap_honor_per_orang_id')
                            ->label('Pilih Rekap Honor')
                            ->options(function () {
                                return \App\Models\RekapHonorPerOrang::query()
                                    ->with(['organization', 'pengajuanHonor'])
                                    ->get()
                                    ->mapWithKeys(function ($rekap) {
                                        $bulanLabel = $rekap->bulan instanceof Bulan ? $rekap->bulan->getLabel() : Bulan::fromInt((int)$rekap->bulan);
                                        $label = $bulanLabel . ' - ' . $rekap->nama . ' (' . $rekap->unit_list . ')';
                                        return [$rekap->id => $label];
                                    })
                                    ->toArray();
                            })
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (PengajuanHonor $record, array $data) {
                        $record->update([
                            'rekap_honor_per_orang_id' => $data['rekap_honor_per_orang_id'],
                        ]);

                        Notification::make()
                            ->title('Berhasil dihubungkan ke Rekap')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Laporan Honor')
                    ->modalDescription(function (PengajuanHonor $record) {
                        $monitoringId = $record->honorable?->monitoring_id ?? null;
                        if ($monitoringId && ($record->honorable instanceof HonorEkskur || $record->honorable instanceof HonorBinaPrestasiAkademik || $record->honorable instanceof HonorBinaPrestasiNonAkademik || $record->honorable instanceof HonorPendalamanMateri)) {
                            $siblings = PengajuanHonor::query()
                                ->where('honorable_type', get_class($record->honorable))
                                ->whereHasMorph('honorable', [get_class($record->honorable)], function ($q) use ($monitoringId) {
                                    $q->where('monitoring_id', $monitoringId);
                                })
                                ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                                ->pluck('nama_employee')
                                ->filter()
                                ->unique()
                                ->values();

                            if ($siblings->count() > 1) {
                                return "Sesi pertemuan ini dihadiri oleh {$siblings->count()} pelatih (" . $siblings->join(', ') . "). Penolakan berlaku untuk seluruh pelatih pada sesi ini karena bukti presensi merupakan satu kesatuan.";
                            }
                        }

                        return 'Apakah Anda yakin ingin menolak pengajuan honor ini?';
                    })
                    ->visible(fn() => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true)
                    ->visible(fn($record) => $this->activeTab === 'Pending')
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->placeholder('Tuliskan alasan penolakan...'),
                    ])
                    ->action(function (PengajuanHonor $record, array $data = []) {
                        $catatan = $data['catatan'] ?? null;
                        if ($record->source === 'Non-Ekskur') {
                            $record->update([
                                'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'rejected_at' => now(),
                                'approved_at' => null,
                                'approved_ku_at' => null,
                                'catatan' => $catatan,
                            ]);

                            $record->honorable?->catatanRincianHonor()->create([
                                'catatan' => $catatan,
                                'created_by' => auth()->id(),
                            ]);
                        } else {
                            $isWs2 = ($record->honorable instanceof HonorEkskur || $record->honorable instanceof HonorBinaPrestasiAkademik || $record->honorable instanceof HonorBinaPrestasiNonAkademik || $record->honorable instanceof HonorPendalamanMateri);
                            $monitoringId = $isWs2 ? ($record->honorable?->monitoring_id ?? null) : null;

                            if ($monitoringId) {
                                $honorableClass = get_class($record->honorable);
                                $siblingPengajuans = PengajuanHonor::query()
                                    ->where('honorable_type', $honorableClass)
                                    ->whereHasMorph('honorable', [$honorableClass], function ($q) use ($monitoringId) {
                                        $q->where('monitoring_id', $monitoringId);
                                    })
                                    ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                                    ->with('honorable')
                                    ->get();

                                if ($siblingPengajuans->isEmpty()) {
                                    $siblingPengajuans = collect([$record]);
                                }

                                $statusBefore = $record->honorable->api_approval_status ?? 'pending';
                                $this->syncToWs2($monitoringId, 'reject_finance', $catatan, $statusBefore, honorable: $record->honorable);

                                foreach ($siblingPengajuans as $sibling) {
                                    $sibling->honorable?->update(['api_approval_status' => 'reject_finance', 'catatan_reject_api' => $catatan]);
                                    $sibling->update([
                                        'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                                        'rejected_at' => now(),
                                        'approved_at' => null,
                                        'approved_ku_at' => null,
                                        'catatan' => $catatan,
                                    ]);
                                }
                            } else {
                                $record->update([
                                    'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                                    'rejected_at' => now(),
                                    'approved_at' => null,
                                    'approved_ku_at' => null,
                                    'catatan' => $catatan,
                                ]);
                            }
                        }

                        Notification::make()
                            ->title('Laporan Honor Telah Direject')
                            ->danger()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve_selected')
                        ->label('Approve Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Approve Pengajuan Honor Terpilih')
                        ->modalDescription('Apakah Anda yakin ingin menyetujui seluruh pengajuan honor terpilih?')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $syncedWs2 = [];

                            $records->each(function (PengajuanHonor $record) use (&$syncedWs2) {
                                if ($record->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                                    $isWs2 = (($record->source === 'Ekskur' && $record->honorable instanceof HonorEkskur) || $record->honorable instanceof HonorBinaPrestasiAkademik || $record->honorable instanceof HonorBinaPrestasiNonAkademik || $record->honorable instanceof HonorPendalamanMateri);
                                    $monitoringId = $isWs2 ? ($record->honorable?->monitoring_id ?? null) : null;

                                    if ($monitoringId) {
                                        $honorableClass = get_class($record->honorable);
                                        $syncKey = $honorableClass . '_' . $monitoringId;
                                        if (!isset($syncedWs2[$syncKey])) {
                                            $statusBefore = $record->honorable->api_approval_status ?? 'pending';
                                            $this->syncToWs2($monitoringId, 'approve_finance', statusBefore: $statusBefore, honorable: $record->honorable);
                                            $syncedWs2[$syncKey] = true;

                                            // Cascade approve all pending siblings in this session
                                            $siblingPengajuans = PengajuanHonor::query()
                                                ->where('honorable_type', $honorableClass)
                                                ->whereHasMorph('honorable', [$honorableClass], function ($q) use ($monitoringId) {
                                                    $q->where('monitoring_id', $monitoringId);
                                                })
                                                ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                                                ->with('honorable')
                                                ->get();

                                            foreach ($siblingPengajuans as $sibling) {
                                                $sibling->honorable?->update(['api_approval_status' => 'approve_finance', 'catatan_reject_api' => null]);
                                                $sibling->update([
                                                    'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                                    'approved_at' => now(),
                                                    'rejected_at' => null,
                                                ]);

                                                $rekap = RekapHonorMatcher::findOrCreateForPengajuan($sibling);
                                                if ($rekap) {
                                                    $sibling->update([
                                                        'rekap_honor_per_orang_id' => $rekap->id,
                                                    ]);
                                                }
                                            }
                                        }
                                    } else {
                                        $record->update([
                                            'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                            'approved_at' => now(),
                                            'rejected_at' => null,
                                        ]);

                                        $rekap = RekapHonorMatcher::findOrCreateForPengajuan($record);
                                        if ($rekap) {
                                            $record->update([
                                                'rekap_honor_per_orang_id' => $rekap->id,
                                            ]);
                                        }
                                    }
                                }
                            });

                            Notification::make()
                                ->title('Laporan Honor Terpilih Berhasil Diapprove')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ])
                    ->visible(fn() => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true)
                    ->visible(fn() => $this->activeTab === 'Pending'),
            ])
            ->defaultSort('bulan', 'asc');
    }

    private function syncToWs2(string $monitoringId, string $status, ?string $catatanReject = null, string $statusBefore = 'pending', ?object $honorable = null): void
    {
        if ($honorable instanceof HonorPendalamanMateri) {
            $path = '/ws1/laporan-kehadiran/approve-pm';
        } elseif ($honorable instanceof HonorBinaPrestasiNonAkademik) {
            $path = '/ws1/laporan-kehadiran/approve-bpn';
        } elseif ($honorable instanceof HonorBinaPrestasiAkademik) {
            $path = '/ws1/laporan-kehadiran/approve-bp';
        } else {
            $path = '/ws1/laporan-kehadiran/approve';
        }
        $apiUrl = rtrim(config('app.ws2_url'), '/') . $path;

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->post($apiUrl, array_filter([
                    'monitoring_id' => $monitoringId,
                    'status_before' => $statusBefore,
                    'status' => $status,
                    'catatan_reject' => $catatanReject,
                ], fn($v) => !is_null($v) && $v !== ''));

            if (!$response->successful()) {
                throw new \Exception('API WS-2 mengembalikan status error: ' . $response->status() . ' - ' . $response->body());
            }
        } catch (\Exception $e) {
            throw new \Exception('Gagal menyelaraskan status dengan WS-2: ' . $e->getMessage());
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tarik_data_honor_ws2')
                ->label('Sync Honor WS-2')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Sync Honor Ekskur, Bina Prestasi, dan Pendalaman Materi')
                ->modalDescription('Mengambil seluruh data pending dari WS-2 tanpa filter periode.')
                ->visible(auth()->user()->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                ->action(fn() => $this->importHonorWs2()),
            Action::make('tarik_data_ekskur')
                ->label('Tarik Data Ekskur WS-2')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                // Disembunyikan dari header; tetap dipertahankan untuk tombol resubmitted di banner.
                ->visible(fn() => false)
                ->modalHeading('Tarik Data Kehadiran Pelatih Ekskur')
                // ->visible(auth()->user()->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                ->modalDescription('Proses ini akan mengambil data pengajuan honor pelatih ekskur langsung dari sistem WS-2 untuk diproses pembayarannya di Keuangan.')
                ->schema([
                    TextEntry::make('info_tarik')
                        ->hiddenLabel()
                        ->state(new \Illuminate\Support\HtmlString('<div class="p-3 text-xs bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300 rounded-lg border border-amber-200 dark:border-amber-900 leading-relaxed">
                            <strong>📌 Ketentuan Sistem Penarikan Data:</strong><br>
                             1. <strong>Bulan Laporan Otomatis:</strong> Bulan dan tahun laporan ditentukan secara dinamis berdasarkan tanggal persetujuan Kepala Unit (cutoff tanggal 13).<br>
                             2. <strong>Keamanan Data:</strong> Data honor yang sebelumnya sudah Approved (Approved Finance) atau Rejected (Rejected) di Keuangan tidak akan ditimpa atau dihapus saat penarikan ulang.<br>
                             3. <strong>Pengajuan Ulang:</strong> Data yang sebelumnya Rejected oleh Finance lalu diajukan kembali di WS-2 akan otomatis di-update dan dikembalikan ke tab "Pending".
                        </div>')),
                    Toggle::make('hanya_resubmitted')
                        ->label('Hanya Pengajuan Ulang (Resubmitted)')
                        ->default(false),
                ])
                ->action(function (array $data) {
                    $this->importEkskurData($data);
                }),
        ];
    }

    protected function getAcademicYearOptions(): array
    {
        try {
            $apiUrl = rtrim(config('app.ws2_url'), '/') . '/academic-years';
            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->get($apiUrl);

            if ($response->successful()) {
                $data = $response->json('data') ?? [];

                return collect($data)
                    ->mapWithKeys(fn($item) => [$item['id'] => $item['tahun_pelajaran'] ?? $item['name'] ?? $item['id']])
                    ->toArray();
            }
        } catch (\Exception) {
        }

        return [];
    }

    protected function getTahunOptions(): array
    {
        $currentYear = (int) now()->year;
        $options = [];

        for ($y = $currentYear - 2; $y <= $currentYear + 1; $y++) {
            $options[$y] = (string) $y;
        }

        return $options;
    }

    private function importEkskurData(array $data): void
    {
        @set_time_limit(180);
        @ini_set('max_execution_time', '180');

        try {
            $syncedCount = EkskurHonorImporter::import($data);

            cache()->forget('ws2_has_resubmitted_data');

            Notification::make()
                ->title('Berhasil disinkronisasi')
                ->body("Berhasil menarik {$syncedCount} pertemuan honor ekskur ke database.")
                ->success()
                ->send();

            $this->resetTable();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Terjadi kesalahan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    private function importHonorWs2(): void
    {
        @set_time_limit(180);
        @ini_set('max_execution_time', '180');

        try {
            $ws2Url = rtrim(config('app.ws2_url'), '/');
            $apiKey = config('app.ws2_api_key');

            $responses = Http::pool(fn (\Illuminate\Http\Client\Pool $pool) => [
                $pool->as('ekskur')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                    ->get($ws2Url . '/laporan-kehadiran-pelatih'),
                $pool->as('akademik')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                    ->get($ws2Url . '/laporan-kehadiran-pelatih-bp'),
                $pool->as('bpn')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                    ->get($ws2Url . '/laporan-kehadiran-pelatih-bpn'),
                $pool->as('pm')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                    ->get($ws2Url . '/laporan-kehadiran-guru-pm'),
            ]);

            foreach ($responses as $key => $res) {
                if ($res instanceof \Throwable) {
                    throw new \RuntimeException("Koneksi WS-2 ({$key}) gagal: " . $res->getMessage());
                }
                if (! $res->successful()) {
                    throw new \RuntimeException("API WS-2 ({$key}) mengembalikan status: " . $res->status());
                }
            }

            $ekskurRows = $responses['ekskur']->json('data') ?? [];
            $akademikRows = $responses['akademik']->json('data') ?? [];
            $bpnRows = $responses['bpn']->json('data') ?? [];
            $pmRows = $responses['pm']->json('data') ?? [];

            [$ekskur, $akademik, $bpn, $pm] = DB::transaction(function () use ($ekskurRows, $akademikRows, $bpnRows, $pmRows) {
                return [
                    EkskurHonorImporter::import(['rows' => $ekskurRows]),
                    BinaPrestasiAkademikHonorImporter::import([], $akademikRows),
                    BinaPrestasiNonAkademikHonorImporter::import([], $bpnRows),
                    PendalamanMateriHonorImporter::import([], $pmRows),
                ];
            });
            Notification::make()->title('Berhasil disinkronisasi')
                ->body("Ekskur: {$ekskur} pertemuan. Bina Prestasi Akademik: {$akademik} pertemuan. BPN: {$bpn} pertemuan. PM: {$pm} pertemuan.")
                ->success()->send();
            $this->resetTable();
        } catch (\Throwable $e) {
            Notification::make()->title('Sync gagal; perubahan lokal dibatalkan')->body($e->getMessage())->danger()->send();
        }
    }

    public function hasResubmittedData(): bool
    {
        return cache()->remember('ws2_has_resubmitted_data', 600, function () {
            try {
                $now = now();
                $activeDate = Bulan::getActiveDateFor($now);
                $bulan = (int) $activeDate->month;
                $tahun = (int) $activeDate->year;

                $apiUrl = rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih';
                $response = Http::timeout(5)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'X-API-Key' => config('app.ws2_api_key'),
                    ])
                    ->get($apiUrl, [
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                    ]);

                if ($response->successful()) {
                    $laporanData = $response->json('data') ?? [];
                    foreach ($laporanData as $row) {
                        $details = $row['detail_pertemuan'] ?? [];
                        foreach ($details as $detail) {
                            if (($detail['approval_status'] ?? '') === 'resubmitted') {
                                return true;
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
            }
            return false;
        });
    }
}
