<?php

namespace App\Filament\Widgets\Keuangan;

use App\Enums\Bulan;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Anggaran\PengajuanAnggaran;
use App\Filament\Pages\Anggaran\TransferPengajuan;
use App\Filament\Pages\Event\ApprovalEvent;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Filament\Tables\TableReadability;
use App\Models\PengajuanHonor;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Finance\DashboardFinanceMetrics;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class FinanceWorkQueueWidget extends TableWidget
{
    use InteractsWithPageFilters;

    public string $activeTab = 'proposal';

    protected string|int|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected string $view = 'filament.widgets.keuangan.finance-work-queue-widget';

    public static function canView(): bool
    {
        return auth()->user()?->hasActiveRole('KEUANGAN') ?? false;
    }

    public function updatedActiveTab(): void
    {
        $this->resetTable();
        unset($this->table);
    }

    public function getTable(): Table
    {
        if (! isset($this->table)) {
            $this->table = $this->table($this->makeTable());
        }

        return $this->table;
    }

    public function getTabCounts(): array
    {
        return DashboardFinanceMetrics::getQueueCounts($this->getOrganizationId());
    }

    public function table(Table $table): Table
    {
        return match ($this->activeTab) {
            'pencairan' => $this->configurePencairanTable($table),
            'honor' => $this->configureHonorTable($table),
            'lpj' => $this->configureLpjTable($table),
            default => $this->configureProposalTable($table),
        };
    }

    private function getOrganizationId(): ?int
    {
        $rawOrg = $this->pageFilters['organization_id'] ?? null;

        return filled($rawOrg) ? (int) $rawOrg : null;
    }

    private function configureProposalTable(Table $table): Table
    {
        $organizationId = $this->getOrganizationId();

        $query = DashboardFinanceMetrics::budgetedProposalQuery($organizationId)
            ->with([
                'tanggalPelaksanaanKegiatan' => fn ($event) => $event
                    ->select('tanggal_pelaksanaan_kegiatan.*')
                    ->addSelect(['dashboard_planning_budget' => BudgetPhaseCalculator::getPlanningBudgetSubquery(excludeBos: false)]),
                'programKerja.organization',
            ]);

        return $table
            ->query($query)
            ->heading('Antrean Proposal Event Beranggaran')
            ->description('Daftar proposal event beranggaran; default menampilkan yang menunggu approval Finance.')
            ->columns([
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->url(fn () => ApprovalEvent::getUrl())
                    ->description('Buka approval proposal'),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('status_approved')
                    ->label('Status Proposal')
                    ->badge(),
                TextColumn::make('anggaran_proposal')
                    ->label('Anggaran Perencanaan')
                    ->getStateUsing(fn ($record) => $record->tanggalPelaksanaanKegiatan
                        ? FormatAngkaJadiMataUang::rupiah((float) $record->tanggalPelaksanaanKegiatan->dashboard_planning_budget)
                        : null),
            ])
            ->filters([
                SelectFilter::make('status_antrean')
                    ->label('Status Antrean')
                    ->options([
                        'pending' => 'Menunggu Approval Finance',
                        'all' => 'Semua Status',
                    ])
                    ->default('pending')
                    ->selectablePlaceholder(false)
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? 'pending') {
                            'pending' => $query->whereIn('status_approved', array_map(static fn (StatusApprovalProposal $s): int => $s->value, StatusApprovalProposal::pendingFinance())),
                            default => $query,
                        };
                    }),
            ])
            ->tap(fn (Table $table) => TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'programKerja.nama_program_kerja'],
                optionalColumns: ['programKerja.nama_program_kerja'],
            ))
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    private function configurePencairanTable(Table $table): Table
    {
        $organizationId = $this->getOrganizationId();

        $query = DashboardFinanceMetrics::pencairanBaseQuery($organizationId)
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
                'ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer',
                'pengajuanAnggaranDiambil',
            ]);

        return $table
            ->query($query)
            ->heading('Antrean Pencairan & Transfer Dana')
            ->description('Pengajuan pencairan yang menunggu approval Finance atau belum diselesaikan pengambilan/transfernya.')
            ->columns([
                TextColumn::make('unit_pencairan')
                    ->label('Unit')
                    ->getStateUsing(fn ($record) => $record->tanggalPelaksanaanKegiatan?->programKerja?->organization?->nama_organization
                        ?? $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->organization?->nama_organization
                        ?? '-'),
                TextColumn::make('event_pencairan')
                    ->label('Event')
                    ->getStateUsing(fn ($record) => $record->tanggalPelaksanaanKegiatan?->nama_kegiatan
                        ?? $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->nama_kegiatan
                        ?? '-')
                    ->url(fn ($record) => in_array($record->jenis_pencairan_anggaran, LpjBudgetHelper::JENIS_TRANSFER, true)
                        && $record->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE
                        ? TransferPengajuan::getUrl()
                        : PengajuanAnggaran::getUrl())
                    ->description('Buka proses pencairan / transfer')
                    ->wrap(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('total_pencairan')
                    ->label('Nominal')
                    ->getStateUsing(fn ($record) => FormatAngkaJadiMataUang::rupiah((float) $record->total_pencairan))
                    ->sortable(),
                TextColumn::make('status_approval')
                    ->label('Status Approval')
                    ->badge(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->label('Tgl Dibutuhkan')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status_antrean')
                    ->label('Status Antrean')
                    ->options([
                        'pending_action' => 'Perlu Diproses Finance',
                        'pending_approval' => 'Menunggu Approval Finance',
                        'unsettled' => 'Disetujui (Belum Cair / Transfer)',
                        'all' => 'Semua Status',
                    ])
                    ->default('pending_action')
                    ->selectablePlaceholder(false)
                    ->query(function (Builder $query, array $data) use ($organizationId): Builder {
                        return match ($data['value'] ?? 'pending_action') {
                            'pending_action' => $query->whereIn(
                                'pengajuan_pencairan_anggarans.id',
                                DashboardFinanceMetrics::pendingActionPencairanQuery($organizationId)->select('pengajuan_pencairan_anggarans.id')
                            ),
                            'pending_approval' => $query->whereIn('status_approval', [
                                StatusApprovalPencairanAnggaran::PENDING->value,
                                StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
                            ]),
                            'unsettled' => $query->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value)
                                ->where(function (Builder $unsettled) {
                                    $unsettled->where(function (Builder $cash) {
                                        $cash->where('jenis_pencairan_anggaran', LpjBudgetHelper::JENIS_CASH)
                                            ->whereRaw(
                                                'COALESCE((SELECT SUM(paad.jumlah_anggaran_yang_diambil) FROM pengajuan_anggaran_diambil paad WHERE paad.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id), 0) < pengajuan_pencairan_anggarans.total_pencairan'
                                            );
                                    })->orWhere(function (Builder $transfer) {
                                        $transfer->whereIn('jenis_pencairan_anggaran', LpjBudgetHelper::JENIS_TRANSFER)
                                            ->whereDoesntHave('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer', fn (Builder $t) => $t->whereNotNull('tanggal_pembayaran'));
                                    });
                                }),
                            default => $query,
                        };
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    private function configureHonorTable(Table $table): Table
    {
        $organizationId = $this->getOrganizationId();

        $query = PengajuanHonor::query()
            ->with(['organization'])
            ->when($organizationId !== null, fn (Builder $q) => $q->where('id_organization', $organizationId));

        return $table
            ->query($query)
            ->heading('Antrean Approval Honor')
            ->description('Pengajuan honor kegiatan yang menunggu persetujuan Keuangan.')
            ->columns([
                TextColumn::make('organization.nama_organization')
                    ->label('Unit')
                    ->getStateUsing(fn (PengajuanHonor $record) => $record->organization?->nama_organization ?? $record->unit ?? '-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nama_employee')
                    ->label('Penerima')
                    ->searchable()
                    ->sortable()
                    ->url(fn () => ApprovalHonorKeuangan::getUrl())
                    ->description('Buka approval honor')
                    ->wrap(),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('bulan')
                    ->label('Periode')
                    ->getStateUsing(fn (PengajuanHonor $record) => ($record->bulan ? Bulan::fromInt((int) $record->bulan) : '-') . ($record->tahun ? ' ' . $record->tahun : '')),
                TextColumn::make('total_amount')
                    ->label('Total Honor')
                    ->getStateUsing(fn (PengajuanHonor $record) => FormatAngkaJadiMataUang::rupiah((float) $record->total_amount))
                    ->sortable(),
                TextColumn::make('status_approval')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status_antrean')
                    ->label('Status Antrean')
                    ->options([
                        'pending' => 'Menunggu Approval Keuangan',
                        'all' => 'Semua Status',
                    ])
                    ->default('pending')
                    ->selectablePlaceholder(false)
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? 'pending') {
                            'pending' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value),
                            default => $query,
                        };
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    private function configureLpjTable(Table $table): Table
    {
        $organizationId = $this->getOrganizationId();
        $breakdowns = new \WeakMap();
        $breakdown = static function ($record) use ($breakdowns): array {
            return $breakdowns[$record] ??= LpjBudgetHelper::calculateAnggaranBreakdown($record);
        };

        $query = DashboardFinanceMetrics::budgetedLpjFrequencyQuery($organizationId)
            ->with([
                'approvalLpj',
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
            ]);

        return $table
            ->query($query)
            ->heading('Antrean LPJ Kegiatan Beranggaran')
            ->description('Cash adalah dana yang telah diambil; transfer adalah pencairan yang disetujui Keuangan, sesuai perhitungan LPJ.')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->url(fn ($record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id]))
                    ->description('Buka rincian LPJ')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tanggal_mulai')
                    ->state(fn (TanggalFrekuensiPelaksanaanProject $record) => DisplayJadwalPelaksanaan::getDetailSchedule($record)['start'])
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->state(fn (TanggalFrekuensiPelaksanaanProject $record) => DisplayJadwalPelaksanaan::getDetailSchedule($record)['end'])
                    ->label('Selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('lpj_submitted_at')
                    ->label('Tanggal Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('status_lpj_dashboard')
                    ->label('Status LPJ')
                    ->getStateUsing(fn ($record) => $record->lpj_submitted_at === null
                        ? 'Belum diajukan'
                        : ($record->approvalLpj?->status_approved?->getLabel() ?? 'Status tidak tersedia'))
                    ->badge(),
                TextColumn::make('cash_lpj')
                    ->label('Cash')
                    ->getStateUsing(fn ($record) => FormatAngkaJadiMataUang::rupiah($breakdown($record)['cash'])),
                TextColumn::make('transfer_lpj')
                    ->label('Transfer')
                    ->getStateUsing(fn ($record) => FormatAngkaJadiMataUang::rupiah($breakdown($record)['transfer'])),
                TextColumn::make('nilai_dipertanggungjawabkan')
                    ->label('Total untuk LPJ')
                    ->getStateUsing(fn ($record) => FormatAngkaJadiMataUang::rupiah(array_sum($breakdown($record)))),
            ])
            ->filters([
                SelectFilter::make('status_antrean')
                    ->label('Status Antrean')
                    ->options([
                        'pending' => 'Menunggu Verifikasi Keuangan',
                        'submitted' => 'Sudah Diajukan (Semua Status)',
                        'all' => 'Semua Termasuk Belum Diajukan',
                    ])
                    ->default('pending')
                    ->selectablePlaceholder(false)
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? 'pending') {
                            'pending' => $query->whereNotNull('lpj_submitted_at')
                                ->whereHas('approvalLpj', fn (Builder $q) => $q->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value)),
                            'submitted' => $query->whereNotNull('lpj_submitted_at'),
                            default => $query,
                        };
                    }),
            ])
            ->tap(fn (Table $table) => TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja'],
                optionalColumns: ['tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja'],
            ))
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }
}
