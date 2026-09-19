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
use Filament\Tables\Columns\TextInputColumn;
use Filament\Forms\Components\TextInput;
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
use App\Models\RekapHonorPerOrang;
use App\Utils\Cache\CacheStd;
use App\Utils\Budget\SisaBudgetHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Jobs\SyncHonorWs2Job;
use App\Jobs\FixDataWs2Job;
use App\Services\Honor\Ws2HonorFixDataService;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;

class ApprovalHonorKeuangan extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = 'Pending';

    public bool $isSyncing = false;

    public ?bool $hasResubmitted = null;

    protected array $sessionSiblingsCache = [];

    protected string $view = 'filament.pages.honor.approval-honor-keuangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'Approval Honor';

    protected static ?string $title = 'Approval Honor';

    protected static ?int $navigationSort = 1;

    public function mount(): void
    {
        $userId = auth()->id();
        if ($userId) {
            $syncStatus = cache()->get("ws2_sync_status_{$userId}");
            if ($syncStatus && ($syncStatus['status'] ?? '') === 'processing') {
                $this->isSyncing = true;
            }
        }

        $cachedResubmitted = cache()->get('ws2_has_resubmitted_data');
        if ($cachedResubmitted !== null) {
            $this->hasResubmitted = (bool) $cachedResubmitted;
        }
    }

    public function getSessionSiblingNames(PengajuanHonor $record): \Illuminate\Support\Collection
    {
        $honorable = $record->honorable;
        $monitoringId = $honorable?->monitoring_id ?? null;

        if (! $monitoringId || ! ($honorable instanceof HonorEkskur || $honorable instanceof HonorBinaPrestasiAkademik || $honorable instanceof HonorBinaPrestasiNonAkademik || $honorable instanceof HonorPendalamanMateri)) {
            return collect([$record->nama_employee]);
        }

        $honorableClass = get_class($honorable);
        $cacheKey = "{$honorableClass}_{$monitoringId}";

        if (isset($this->sessionSiblingsCache[$cacheKey])) {
            return $this->sessionSiblingsCache[$cacheKey];
        }

        $siblings = PengajuanHonor::query()
            ->where('honorable_type', $honorableClass)
            ->whereHasMorph('honorable', [$honorableClass], function ($q) use ($monitoringId) {
                $q->where('monitoring_id', $monitoringId);
            })
            ->pluck('nama_employee')
            ->filter()
            ->unique()
            ->values();

        return $this->sessionSiblingsCache[$cacheKey] = $siblings;
    }

    public function checkResubmittedStatus(): void
    {
        $this->hasResubmitted = $this->hasResubmittedData();
    }

    public function updatedActiveTab(): void
    {
        if (isset($this->table)) {
            $this->deselectAllTableRecords();
            $this->resetPage();
            $this->flushCachedTableRecords();
        }
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) cache()->remember('badge_approval_honor_keuangan', 60, function () {
            return PengajuanHonor::query()
                ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                ->count() ?: null;
        }) ?: null;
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
        $counts = PengajuanHonor::query()
            ->selectRaw("
                COUNT(CASE WHEN status_approval = ? THEN 1 END) as pending_count,
                COUNT(CASE WHEN status_approval = ? AND rekap_honor_per_orang_id IS NOT NULL THEN 1 END) as approved_count,
                COUNT(CASE WHEN status_approval = ? AND rekap_honor_per_orang_id IS NULL THEN 1 END) as belum_rekap_count,
                COUNT(CASE WHEN status_approval = ? THEN 1 END) as rejected_count
            ", [
                StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
                StatusApprovalProposal::DIAPPROVE_FINANCE->value,
                StatusApprovalProposal::DIAPPROVE_FINANCE->value,
                StatusApprovalProposal::DIREJECT_FINANCE->value,
            ])
            ->first();

        $pendingCount = (int) ($counts->pending_count ?? 0);
        $approvedCount = (int) ($counts->approved_count ?? 0);
        $belumRekapCount = (int) ($counts->belum_rekap_count ?? 0);
        $rejectedCount = (int) ($counts->rejected_count ?? 0);

        return [
            'Pending' => Tab::make()
                ->icon('heroicon-m-clock')
                ->badge($pendingCount),
            'Approved' => Tab::make()
                ->icon('heroicon-m-check-circle')
                ->badgeColor('success')
                ->badge($approvedCount),
            'Belum Ter-Rekap' => Tab::make()
                ->icon('heroicon-m-exclamation-triangle')
                ->badgeColor('warning')
                ->badge($belumRekapCount),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-x-circle')
                ->badgeColor('danger')
                ->badge($rejectedCount),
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

                        $siblings = $this->getSessionSiblingNames($record);
                        if ($siblings->count() > 1) {
                            $parts[] = "👥 Sesi Bersama ({$siblings->count()} Pelatih)";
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
                        $siblings = $this->getSessionSiblingNames($record);
                        if ($siblings->count() > 1) {
                            return 'Pelatih di sesi ini: ' . $siblings->join(', ');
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
                TextInputColumn::make('fee')
                    ->label('Honor')
                    ->moneyInput()
                    ->alignRight()
                    ->disabled(
                        fn(?PengajuanHonor $record = null) =>
                        ! (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? false)
                            || ($record && (float)($record->rekapHonorPerOrang?->dibayarkan ?? ($record->rekap_honor_per_orang_id ? RekapHonorPerOrang::find($record->rekap_honor_per_orang_id)?->dibayarkan : 0)) > 0)
                    )
                    ->sortable(),
                CheckboxColumn::make('transport')
                    ->disabled(
                        fn(?PengajuanHonor $record = null) =>
                        ! (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? false)
                            || ($record && (float)($record->rekapHonorPerOrang?->dibayarkan ?? ($record->rekap_honor_per_orang_id ? RekapHonorPerOrang::find($record->rekap_honor_per_orang_id)?->dibayarkan : 0)) > 0)
                    )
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
                        return cache()->remember('filter_options_unit_honor', 3600, function () {
                            return Organization::query()
                                ->yangDitampilkan()
                                ->distinct()
                                ->pluck('nama_organization', 'nama_organization')
                                ->toArray();
                        });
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
                Action::make('edit_nominal')
                    ->label('Ubah Nominal')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(
                        fn(?PengajuanHonor $record = null) => (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? false)
                            && (! $record || (float)($record->rekapHonorPerOrang?->dibayarkan ?? ($record->rekap_honor_per_orang_id ? RekapHonorPerOrang::find($record->rekap_honor_per_orang_id)?->dibayarkan : 0)) <= 0)
                    )
                    ->modalHeading(fn(?PengajuanHonor $record = null) => $record ? "Ubah Nominal Honor - {$record->nama_employee}" : 'Ubah Nominal Honor')
                    ->modalDescription(fn(?PengajuanHonor $record = null) => $record ? "Kegiatan: {$record->kegiatan} | Unit: {$record->unit}" : null)
                    ->form([
                        TextInput::make('fee')
                            ->label('Nominal Honor')
                            ->moneyInput()
                            ->required()
                            ->numeric(false)
                            ->minValue(0),
                    ])
                    ->fillForm(fn(?PengajuanHonor $record = null) => [
                        'fee' => $record?->fee ?? 0,
                    ])
                    ->action(function (PengajuanHonor $record, array $data) {
                        $cleanFee = (float) str_replace(',', '', (string) ($data['fee'] ?? 0));
                        $record->update([
                            'fee' => $cleanFee,
                        ]);

                        Notification::make()
                            ->title('Nominal Honor Berhasil Diperbarui')
                            ->success()
                            ->send();
                    }),
                Action::make('fix_data_ws2_row')
                    ->label('Tarik Ulang Data')
                    ->tooltip('Tarik ulang dan perbaiki data pertemuan ini langsung dari WS-2 di latar belakang')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Tarik Ulang Data dari WS-2 (Background Job)')
                    ->modalDescription(fn(?PengajuanHonor $record = null) => $record ? "Apakah Anda yakin ingin menarik ulang data pertemuan ({$record->nama_employee} - {$record->kegiatan}) dari WS-2 di latar belakang?" : null)
                    ->visible(
                        fn(?PengajuanHonor $record = null) => (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? false)
                            && !empty($record?->honorable?->monitoring_id)
                            && Ws2HonorFixDataService::resolveCategoryFromModel($record?->honorable) !== null
                    )
                    ->action(function (PengajuanHonor $record) {
                        $category = Ws2HonorFixDataService::resolveCategoryFromModel($record->honorable);
                        $monitoringId = $record->honorable?->monitoring_id;

                        if (! $category || ! $monitoringId) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Data tidak memiliki Monitoring ID atau kategori WS-2 tidak valid.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $this->dispatchFixDataWs2(
                            [$category => [$monitoringId]],
                            "Permintaan pembaruan data untuk {$record->nama_employee} sedang diproses di latar belakang. Halaman akan otomatis memuat data terbaru setelah selesai."
                        );
                    }),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Laporan Honor')
                    ->modalDescription(function (PengajuanHonor $record) {
                        $siblings = $this->getSessionSiblingNames($record);
                        if ($siblings->count() > 1) {
                            return "Sesi pertemuan ini dihadiri oleh {$siblings->count()} pelatih (" . $siblings->join(', ') . "). Persetujuan berlaku untuk seluruh pelatih pada sesi ini karena bukti presensi merupakan satu kesatuan.";
                        }

                        return 'Apakah Anda yakin ingin menyetujui pengajuan honor ini?';
                    })
                    ->visible(fn($record) => $this->activeTab === 'Pending' && (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true))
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
                Action::make('batal_approve')
                    ->label('Batal Approve')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Approval Honor')
                    ->modalDescription(function (PengajuanHonor $record) {
                        $siblings = $this->getSessionSiblingNames($record);
                        if ($siblings->count() > 1) {
                            return "Sesi pertemuan ini dihadiri oleh {$siblings->count()} pelatih (" . $siblings->join(', ') . "). Pembatalan approval akan berlaku untuk seluruh pelatih pada sesi ini dan mengembalikan status ke Pending (Approval Kepala Unit).";
                        }

                        return 'Apakah Anda yakin ingin membatalkan persetujuan honor ini? Data akan dikembalikan ke tab Pending (Approval Kepala Unit) dan dilepas dari Rekapitulasi Honor.';
                    })
                    ->visible(
                        fn(PengajuanHonor $record) =>
                        in_array($this->activeTab, ['Approved', 'Belum Ter-Rekap'], true)
                            && (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true)
                            && ((float)($record->rekapHonorPerOrang?->dibayarkan ?? 0) <= 0)
                    )
                    ->action(function (PengajuanHonor $record) {
                        $affectedRekapIds = [];
                        $syncedWs2 = [];

                        $success = $this->processBatalApproveSingle($record, $affectedRekapIds, $syncedWs2);

                        if (! $success) {
                            Notification::make()
                                ->title('Gagal Membatalkan Approval')
                                ->body('Pengajuan honor tidak dapat dibatalkan karena sudah dicairkan/dibayarkan pada Rekap Honor.')
                                ->danger()
                                ->send();
                            return;
                        }

                        if (!empty($affectedRekapIds)) {
                            $this->cleanupAffectedRekaps($affectedRekapIds);
                        }

                        Notification::make()
                            ->title('Approval Honor Berhasil Dibatalkan')
                            ->body('Data telah dikembalikan ke status Pending (Approval Kepala Unit).')
                            ->success()
                            ->send();
                    }),
                Action::make('hubungkan_rekap')
                    ->label('Hubungkan ke Rekap')
                    ->icon('heroicon-o-link')
                    ->color('warning')
                    ->visible(fn($record) => $this->activeTab === 'Belum Ter-Rekap' && (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true))
                    ->schema([
                        Select::make('rekap_honor_per_orang_id')
                            ->label('Pilih Rekap Honor')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search) {
                                return \App\Models\RekapHonorPerOrang::query()
                                    ->where('nama', 'like', "%{$search}%")
                                    ->limit(30)
                                    ->get()
                                    ->mapWithKeys(function ($rekap) {
                                        $bulanLabel = $rekap->bulan instanceof Bulan ? $rekap->bulan->getLabel() : Bulan::fromInt((int)$rekap->bulan);
                                        $label = $bulanLabel . ' - ' . $rekap->nama . ' (' . $rekap->unit_list . ')';
                                        return [$rekap->id => $label];
                                    })
                                    ->toArray();
                            })
                            ->getOptionLabelUsing(function ($value) {
                                $rekap = \App\Models\RekapHonorPerOrang::find($value);
                                if (! $rekap) {
                                    return null;
                                }
                                $bulanLabel = $rekap->bulan instanceof Bulan ? $rekap->bulan->getLabel() : Bulan::fromInt((int)$rekap->bulan);
                                return $bulanLabel . ' - ' . $rekap->nama . ' (' . $rekap->unit_list . ')';
                            })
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
                        $siblings = $this->getSessionSiblingNames($record);
                        if ($siblings->count() > 1) {
                            return "Sesi pertemuan ini dihadiri oleh {$siblings->count()} pelatih (" . $siblings->join(', ') . "). Penolakan berlaku untuk seluruh pelatih pada sesi ini karena bukti presensi merupakan satu kesatuan.";
                        }

                        return 'Apakah Anda yakin ingin menolak pengajuan honor ini?';
                    })
                    ->visible(fn($record) => $this->activeTab === 'Pending' && (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true))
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
                    ->visible(fn() => $this->activeTab === 'Pending' && (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true)),

                BulkActionGroup::make([
                    BulkAction::make('batal_approve_selected')
                        ->label('Batal Approve Terpilih')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Batalkan Approval Pengajuan Honor Terpilih')
                        ->modalDescription('Apakah Anda yakin ingin membatalkan approval pengajuan honor terpilih? Data yang belum dicairkan akan dikembalikan ke tab Pending (Approval Kepala Unit). Data yang sudah dicairkan akan dilewati.')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $affectedRekapIds = [];
                            $syncedWs2 = [];
                            $processedCount = 0;
                            $skippedCount = 0;

                            $records->each(function (PengajuanHonor $record) use (&$affectedRekapIds, &$syncedWs2, &$processedCount, &$skippedCount) {
                                if ($record->status_approval === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                                    $success = $this->processBatalApproveSingle($record, $affectedRekapIds, $syncedWs2);
                                    if ($success) {
                                        $processedCount++;
                                    } else {
                                        $skippedCount++;
                                    }
                                }
                            });

                            if (!empty($affectedRekapIds)) {
                                $this->cleanupAffectedRekaps($affectedRekapIds);
                            }

                            if ($processedCount > 0) {
                                $msg = "{$processedCount} pengajuan honor berhasil dibatalkan approval-nya dan dikembalikan ke Pending.";
                                if ($skippedCount > 0) {
                                    $msg .= " ({$skippedCount} pengajuan dilewati karena sudah dicairkan).";
                                }
                                Notification::make()
                                    ->title('Pembatalan Approval Selesai')
                                    ->body($msg)
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Tidak Ada Data yang Dibatalkan')
                                    ->body('Semua data terpilih sudah dicairkan pada Rekap Honor sehingga tidak dapat dibatalkan.')
                                    ->warning()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ])
                    ->visible(fn() => in_array($this->activeTab, ['Approved', 'Belum Ter-Rekap'], true) && (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? true)),

                BulkActionGroup::make([
                    BulkAction::make('fix_data_ws2_bulk')
                        ->label('Tarik Ulang Data Terpilih')
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Tarik Ulang Data Terpilih dari WS-2 (Background Job)')
                        ->modalDescription('Seluruh data terpilih yang memiliki Monitoring ID dari WS-2 akan ditarik ulang dan diperbarui di latar belakang.')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $targets = [];

                            foreach ($records as $record) {
                                $category = Ws2HonorFixDataService::resolveCategoryFromModel($record->honorable);
                                $monitoringId = $record->honorable?->monitoring_id;
                                if ($category && $monitoringId) {
                                    $targets[$category][] = $monitoringId;
                                }
                            }

                            if (empty($targets)) {
                                Notification::make()
                                    ->title('Tidak Ada Data WS-2 Terpilih')
                                    ->body('Tidak ada baris terpilih yang berasal dari integrasi WS-2 atau memiliki Monitoring ID.')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            foreach ($targets as $category => $ids) {
                                $targets[$category] = array_values(array_unique($ids));
                            }

                            $totalCount = array_sum(array_map('count', $targets));

                            $this->dispatchFixDataWs2(
                                $targets,
                                "Sebanyak {$totalCount} data pertemuan sedang ditarik ulang dari WS-2 di latar belakang. Halaman akan otomatis memuat data terbaru setelah selesai."
                            );
                        })
                        ->deselectRecordsAfterCompletion(),
                ])
                    ->visible(fn() => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? false),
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

    private function processBatalApproveSingle(PengajuanHonor $record, array &$affectedRekapIds, array &$syncedWs2): bool
    {
        // 1. Cek pembayaran pada rekap pengajuan ini
        if ($record->rekap_honor_per_orang_id) {
            $rekap = $record->rekapHonorPerOrang ?? RekapHonorPerOrang::find($record->rekap_honor_per_orang_id);
            if ($rekap && (float) $rekap->dibayarkan > 0) {
                return false;
            }
        }

        $isWs2 = ($record->honorable instanceof HonorEkskur
            || $record->honorable instanceof HonorBinaPrestasiAkademik
            || $record->honorable instanceof HonorBinaPrestasiNonAkademik
            || $record->honorable instanceof HonorPendalamanMateri);
        $monitoringId = $isWs2 ? ($record->honorable?->monitoring_id ?? null) : null;

        if ($monitoringId) {
            $honorableClass = get_class($record->honorable);
            $siblingPengajuans = PengajuanHonor::query()
                ->where('honorable_type', $honorableClass)
                ->whereHasMorph('honorable', [$honorableClass], function ($q) use ($monitoringId) {
                    $q->where('monitoring_id', $monitoringId);
                })
                ->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)
                ->with(['honorable', 'rekapHonorPerOrang'])
                ->get();

            if ($siblingPengajuans->isEmpty()) {
                $siblingPengajuans = collect([$record]);
            }

            // Validasi: pastikan tidak ada satupun pelatih pada sesi ini yang rekapnya sudah dibayarkan
            foreach ($siblingPengajuans as $sibling) {
                $siblingRekap = $sibling->rekapHonorPerOrang ?? ($sibling->rekap_honor_per_orang_id ? RekapHonorPerOrang::find($sibling->rekap_honor_per_orang_id) : null);
                if ($siblingRekap && (float) $siblingRekap->dibayarkan > 0) {
                    return false;
                }
            }

            // Sync WS-2 jika ada koneksi
            $syncKey = $honorableClass . '_' . $monitoringId;
            if (!isset($syncedWs2[$syncKey])) {
                try {
                    $statusBefore = $record->honorable?->api_approval_status ?? 'approve_finance';
                    $this->syncToWs2($monitoringId, 'pending', statusBefore: $statusBefore, honorable: $record->honorable);
                } catch (\Exception $e) {
                    Log::warning('Gagal menyelaraskan pembatalan approval honor ke WS-2: ' . $e->getMessage());
                }
                $syncedWs2[$syncKey] = true;
            }

            foreach ($siblingPengajuans as $sibling) {
                if ($sibling->rekap_honor_per_orang_id) {
                    $affectedRekapIds[] = $sibling->rekap_honor_per_orang_id;
                }

                $sibling->honorable?->update([
                    'api_approval_status' => 'pending',
                    'catatan_reject_api' => null,
                ]);

                $sibling->update([
                    'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                    'approved_at' => null,
                    'rekap_honor_per_orang_id' => null,
                ]);
            }
        } else {
            if ($record->rekap_honor_per_orang_id) {
                $affectedRekapIds[] = $record->rekap_honor_per_orang_id;
            }

            if (isset($record->honorable?->api_approval_status)) {
                $record->honorable->update([
                    'api_approval_status' => 'pending',
                    'catatan_reject_api' => null,
                ]);
            }

            $record->update([
                'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                'approved_at' => null,
                'rekap_honor_per_orang_id' => null,
            ]);
        }

        return true;
    }

    private function cleanupAffectedRekaps(array $affectedRekapIds): void
    {
        $affectedRekapIds = array_unique(array_filter($affectedRekapIds));
        foreach ($affectedRekapIds as $rekapId) {
            $rekap = RekapHonorPerOrang::find($rekapId);
            if (! $rekap) {
                continue;
            }

            $remainingCount = $rekap->pengajuanHonor()->count();
            if ($remainingCount === 0 && (float) $rekap->dibayarkan == 0) {
                $rekap->delete();
            } else {
                $rekap->update([
                    'total_honor' => (float) $rekap->pengajuanHonor()->sum('total_amount'),
                ]);
            }
        }

        CacheStd::incrementEkskurHonorCacheVersion();
        CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
        CacheStd::incrementBinaPrestasiNonAkademikHonorCacheVersion();
        CacheStd::incrementPendalamanMateriHonorCacheVersion();
        Cache::forget('badge_approval_honor_keuangan');
        SisaBudgetHelper::clearRuntimeCache();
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
                ->modalDescription('Mengambil seluruh data pending dari WS-2 tanpa filter periode di latar belakang (background job).')
                ->visible(auth()->user()->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                ->action(fn() => $this->startSyncHonorWs2()),
            Action::make('fix_data_ws2')
                ->label('Tarik Monitoring ID (Fix Data)')
                ->icon('heroicon-o-wrench-screwdriver')
                ->color('warning')
                ->modalHeading('Tarik & Perbaiki Data Pertemuan WS-2 (Fix Data)')
                ->modalDescription('Gunakan fitur ini untuk menarik data sesi kehadiran tertentu dari WS-2 berdasarkan Monitoring ID di latar belakang (background job).')
                ->visible(auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) ?? false)
                ->schema([
                    Select::make('category')
                        ->label('Kategori Honor')
                        ->options(Ws2HonorFixDataService::getCategoryOptions())
                        ->default(Ws2HonorFixDataService::CATEGORY_EKSKUR)
                        ->required(),
                    Textarea::make('monitoring_ids_raw')
                        ->label('Daftar Monitoring ID (UUID)')
                        ->placeholder("Tempelkan satu atau beberapa monitoring_id di sini...\nContoh:\n3c6c9c7a-0dc3-4628-a0e4-6019b54d708e\n8a6d2e3a-d915-474f-a153-43a139db4109")
                        ->helperText('Bisa memasukkan satu atau beberapa UUID yang dipisahkan baris baru (enter), spasi, atau koma.')
                        ->rows(4)
                        ->required(),
                ])
                ->action(function (array $data, Ws2HonorFixDataService $service) {
                    $category = $data['category'] ?? '';
                    $cleanIds = $service->extractCleanMonitoringIds($data['monitoring_ids_raw'] ?? '');

                    if (empty($cleanIds)) {
                        Notification::make()
                            ->title('Gagal')
                            ->body('Monitoring ID tidak boleh kosong atau tidak valid.')
                            ->danger()
                            ->send();
                        return;
                    }

                    $cleanCount = count($cleanIds);
                    $this->dispatchFixDataWs2(
                        [$category => $cleanIds],
                        "Sebanyak {$cleanCount} Monitoring ID sedang ditarik dari WS-2 di latar belakang. Halaman akan otomatis memuat data terbaru setelah selesai."
                    );
                }),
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

            if (isset($this->table)) {
                $this->deselectAllTableRecords();
                $this->flushCachedTableRecords();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->title('Terjadi kesalahan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function startSyncHonorWs2(): void
    {
        $userId = auth()->id();
        if (! $userId) {
            return;
        }

        SyncHonorWs2Job::dispatch($userId);
        $this->isSyncing = true;

        cache()->put("ws2_sync_status_{$userId}", [
            'status' => 'processing',
            'started_at' => now()->toIso8601String(),
        ], 600);

        Notification::make()
            ->title('Sinkronisasi Dimulai')
            ->body('Proses penarikan data honor WS-2 sedang berjalan di latar belakang. Halaman akan otomatis diperbarui setelah selesai.')
            ->info()
            ->send();
    }

    public function dispatchFixDataWs2(array $targets, string $initialMessage): void
    {
        $userId = auth()->id();
        if (! $userId) {
            return;
        }

        FixDataWs2Job::dispatch($userId, $targets);
        $this->isSyncing = true;

        cache()->put("ws2_sync_status_{$userId}", [
            'status' => 'processing',
            'type' => 'fix_data',
            'started_at' => now()->toIso8601String(),
        ], 600);

        Notification::make()
            ->title('Penarikan Data Dimulai')
            ->body($initialMessage)
            ->info()
            ->send();
    }

    public function checkSyncStatus(): void
    {
        $userId = auth()->id();
        if (! $userId) {
            $this->isSyncing = false;
            return;
        }

        $cacheKey = "ws2_sync_status_{$userId}";
        $statusData = cache()->get($cacheKey);

        if (! $statusData) {
            $this->isSyncing = false;
            return;
        }

        $status = $statusData['status'] ?? '';
        $type = $statusData['type'] ?? 'sync';

        if ($status === 'completed') {
            $this->isSyncing = false;
            cache()->forget($cacheKey);

            if ($type === 'fix_data') {
                $total = $statusData['total'] ?? 0;
                Notification::make()
                    ->title('Penarikan Data WS-2 Selesai')
                    ->body("Berhasil memperbarui {$total} sesi pertemuan dari WS-2. Data dengan status pending di WS-2 kini berada di tab Pending.")
                    ->success()
                    ->send();
            } else {
                $counts = $statusData['counts'] ?? [];
                $ekskur = $counts['ekskur'] ?? 0;
                $akademik = $counts['akademik'] ?? 0;
                $bpn = $counts['bpn'] ?? 0;
                $pm = $counts['pm'] ?? 0;

                Notification::make()
                    ->title('Sinkronisasi Honor WS-2 Selesai')
                    ->body("Ekskur: {$ekskur} pertemuan. Bina Prestasi Akademik: {$akademik} pertemuan. BPN: {$bpn} pertemuan. PM: {$pm} pertemuan.")
                    ->success()
                    ->send();
            }

            if (isset($this->table)) {
                $this->deselectAllTableRecords();
                $this->flushCachedTableRecords();
            }
        } elseif ($status === 'failed') {
            $this->isSyncing = false;
            cache()->forget($cacheKey);

            Notification::make()
                ->title($type === 'fix_data' ? 'Penarikan Data WS-2 Gagal' : 'Sinkronisasi Honor WS-2 Gagal')
                ->body($statusData['error'] ?? 'Terjadi kesalahan saat pemrosesan data.')
                ->danger()
                ->send();

            if (isset($this->table)) {
                $this->deselectAllTableRecords();
                $this->flushCachedTableRecords();
            }
        }
    }

    public function importHonorWs2(): void
    {
        $this->startSyncHonorWs2();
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
