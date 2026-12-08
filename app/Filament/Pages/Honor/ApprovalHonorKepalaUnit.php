<?php

namespace App\Filament\Pages\Honor;

use App\Enums\StatusApprovalProposal;
use App\Models\HonorNonEkskur;
use App\Utils\Database\QueryUtils;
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
use Illuminate\Database\Eloquent\Builder;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Textarea;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\BulkActionGroup;
use Filament\Schemas\Components\Tabs\Tab;
use UnitEnum;
use Illuminate\Support\Facades\Storage;

use App\Utils\Formater\BulanFormatter;
use Filament\Actions\BulkAction;

class ApprovalHonorKepalaUnit extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public string $activeTab = 'Pending';

    protected string $view = 'filament.pages.honor.approval-honor-kepala-unit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan Laporan Honor';

    protected static ?string $navigationLabel = 'Approval Laporan Honor';

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'Approval Laporan Honor';

    protected static ?string $pluralLabel = 'Approval Laporan Honor';

    protected static ?string $title = 'Approval Laporan Honor';

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $query = HonorNonEkskur::query()
            ->whereHas('pengajuanHonor', function ($q) {
                $q->where('status_approval', StatusApprovalProposal::DIAJUKAN)
                    ->whereNotNull('submitted_at');
            });

        QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');

        return $query->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Laporan honor menunggu persetujuan Anda';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN']) ?? false;
    }

    public function updatedActiveTab(): void
    {
        $activeFilters = $this->tableFilters ?? [];

        if (isset($this->table)) {
            $this->bootedInteractsWithTable();

            if (! empty($activeFilters)) {
                $this->tableFilters = $activeFilters;
                $this->getTableFiltersForm()->fill($activeFilters);
            }

            $this->deselectAllTableRecords();
            $this->resetPage();
            $this->flushCachedTableRecords();
        }
    }

    public function selectTab(string $tab): void
    {
        if (! array_key_exists($tab, $this->getTabs())) {
            return;
        }

        $this->activeTab = $tab;
        $this->updatedActiveTab();
    }

    public function getTabs(): array
    {
        $baseQuery = fn (callable $statusFilter): int => HonorNonEkskur::query()
            ->whereHas('pengajuanHonor', $statusFilter)
            ->tap(fn ($q) => QueryUtils::applyAccessControl($q, 'tanggalPelaksanaanKegiatan.programKerja'))
            ->count();

        return [
            'Pending' => Tab::make()
                ->icon('heroicon-m-clock')
                ->badgeColor('warning')
                ->badge($baseQuery(fn ($q) => $q
                    ->where('status_approval', StatusApprovalProposal::DIAJUKAN)
                    ->whereNotNull('submitted_at'))),
            'Approved Unit' => Tab::make()
                ->icon('heroicon-m-check')
                ->badgeColor('info')
                ->badge($baseQuery(fn ($q) => $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT))),
            'Approved Finance' => Tab::make()
                ->icon('heroicon-m-check-circle')
                ->badgeColor('success')
                ->badge($baseQuery(fn ($q) => $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE))),
            'Rejected Unit' => Tab::make()
                ->icon('heroicon-m-x-circle')
                ->badgeColor('danger')
                ->badge($baseQuery(fn ($q) => $q->where('status_approval', StatusApprovalProposal::DIREJECT_KEPALA_UNIT))),
            'Rejected Finance' => Tab::make()
                ->icon('heroicon-m-x-mark')
                ->badgeColor('danger')
                ->badge($baseQuery(fn ($q) => $q->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE))),
        ];
    }

    public function table(Table $table): Table
    {
        $query = HonorNonEkskur::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee',
            'pengajuanHonor',
        ])
            ->whereHas('pengajuanHonor', function ($q) {
                match ($this->activeTab) {
                    'Approved Unit' => $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
                    'Approved Finance' => $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE),
                    'Rejected Unit' => $q->where('status_approval', StatusApprovalProposal::DIREJECT_KEPALA_UNIT),
                    'Rejected Finance' => $q->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE),
                    default => $q->where('status_approval', StatusApprovalProposal::DIAJUKAN)
                        ->whereNotNull('submitted_at'),
                };
            });

        QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');

        return $table
            ->query($query)
            ->striped()
            ->groups([
                Group::make('bulan')
                    ->label('Bulan')
                    ->getTitleFromRecordUsing(fn($record) => BulanFormatter::format($record->bulan))
                    ->collapsible(),
            ])
            ->defaultGroup('bulan')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama event')
                    ->color('primary')
                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-honor', [
                        'record' => $record->id_tanggal_pelaksanaan_kegiatan
                    ]))
                    ->sortable(),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan Honor')
                    ->searchable(),
                TextColumn::make('nama_employee')
                    ->label('Nama Employee')
                    ->searchable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal & Jam')
                    ->alignCenter()
                    ->date('d M Y')
                    ->description(function ($record) {
                        if (!$record->jam_mulai && !$record->jam_selesai) {
                            return null;
                        }
                        $mulai = $record->jam_mulai ? \Carbon\Carbon::parse($record->jam_mulai)->format('H:i') : null;
                        $selesai = $record->jam_selesai ? \Carbon\Carbon::parse($record->jam_selesai)->format('H:i') : null;
                        if ($mulai && $selesai) {
                            return "{$mulai} - {$selesai}";
                        }
                        return $mulai ?: $selesai;
                    })
                    ->sortable(),
                TextColumn::make('jumlah_honor')
                    ->label('Jumlah Honor')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('bukti')
                    ->label('Bukti')
                    ->getStateUsing(fn($record) => $record->bukti ? 'Lihat Bukti' : '-')
                    ->color('primary')
                    ->url(fn($record) => $record->bukti ? Storage::url($record->bukti) : null)
                    ->openUrlInNewTab(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization',
                    'tanggalPelaksanaanKegiatan.nama_kegiatan',
                    'kegiatan',
                    'nama_employee',
                ],
                optionalColumns: [
                    'tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization',
                ],
            ))
            ->filters([
                BulanSelectFilter::make()
                    ->options(fn () => BulanFormatter::getFilterOptions(
                        HonorNonEkskur::query()->whereNotNull('bulan')->distinct()->pluck('bulan')->toArray()
                    ))
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (): bool => $this->activeTab === 'Pending')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Laporan Honor')
                    ->modalDescription('Apakah Anda yakin ingin meng-approve laporan honor ini?')
                    ->action(function ($record) {
                        $record->pengajuanHonor?->update([
                            'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                            'approved_ku_at' => now(),
                            'approved_at' => null,
                            'rejected_at' => null,
                        ]);
                        Notification::make()
                            ->title('Laporan Honor Berhasil Diapprove')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (): bool => $this->activeTab === 'Pending')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Laporan Honor')
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Reject')
                            ->placeholder('Tuliskan alasan penolakan...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->pengajuanHonor?->update([
                            'status_approval' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                            'rejected_at' => now(),
                            'approved_at' => null,
                            'submitted_at' => null, // reset submitted_at so they can edit it in draft phase
                            'approved_ku_at' => null,
                        ]);

                        $record->catatanRincianHonor()->create([
                            'catatan' => $data['catatan'],
                            'created_by' => auth()->id(),
                        ]);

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
                        ->visible(fn (): bool => $this->activeTab === 'Pending')
                        ->requiresConfirmation()
                        ->modalHeading('Approve Laporan Honor Terpilih')
                        ->modalDescription('Apakah Anda yakin ingin menyetujui laporan honor terpilih ini?')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->each(fn($record) => $record->pengajuanHonor?->update([
                                'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                                'approved_ku_at' => now(),
                                'approved_at' => null,
                                'rejected_at' => null,
                            ]));

                            Notification::make()
                                ->title('Laporan Honor Terpilih Berhasil Diapprove')
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('tanggal', 'asc');
    }
}
