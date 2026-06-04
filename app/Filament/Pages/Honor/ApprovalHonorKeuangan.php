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

class ApprovalHonorKeuangan extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = 'Menunggu Persetujuan';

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
        return auth()->user()?->hasRole('KEUANGAN') ?? false;
    }

    public function getTabs(): array
    {
        return [
            'Menunggu Persetujuan' => Tab::make()
                ->icon('heroicon-m-clock')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                        ->count()
                ),
            'Disetujui' => Tab::make()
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
            'Ditolak' => Tab::make()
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
        $query = PengajuanHonor::query();

        match ($this->activeTab) {
            'Menunggu Persetujuan' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
            'Disetujui' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNotNull('rekap_honor_per_orang_id'),
            'Belum Ter-Rekap' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNull('rekap_honor_per_orang_id'),
            'Ditolak' => $query->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE),
            default => null,
        };

        return $table
            ->query($query)
            ->striped()
            ->groups([
                Group::make('nama_employee')
                    ->label('Nama')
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
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn($state) => $state === 'Ekskur' ? 'warning' : 'primary')
                    ->sortable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal Mulai')
                    ->alignCenter()
                    ->color('info')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('fee')
                    ->label('Honor')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
                CheckboxColumn::make('transport')
                    ->label('Transport')
                    ->alignCenter(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),
                TextColumn::make('bukti')
                    ->label('Bukti Kehadiran / Absensi')
                    ->getStateUsing(fn($record) => ($record->source === 'Non-Ekskur' ? $record->honorable?->bukti : $record->honorable?->link_absensi) ? 'Lihat Kehadiran / Absensi' : '-')
                    ->color('primary')
                    ->url(function ($record) {
                        if ($record->source === 'Non-Ekskur') {
                            $bukti = $record->honorable?->bukti;
                            return $bukti ? Storage::url($bukti) : null;
                        } else {
                            return $record->honorable?->link_absensi;
                        }
                    })
                    ->openUrlInNewTab(),
            ])
            ->filters([
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(Bulan::getOptions()),
                SelectFilter::make('unit')
                    ->label('Unit')
                    ->options(function () {
                        return Organization::query()
                            ->yangDitampilkan()
                            ->distinct()
                            ->pluck('nama_organization', 'nama_organization')
                            ->toArray();
                    }),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Laporan Honor')
                    ->modalDescription('Apakah Anda yakin ingin menyetujui pengajuan honor ini?')
                    ->visible(fn($record) => $this->activeTab === 'Menunggu Persetujuan')
                    ->action(function (PengajuanHonor $record) {
                        $record->update([
                            'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                            'approved_at' => now(),
                            'rejected_at' => null,
                        ]);

                        if ($record->id_employee && $record->id_organization && $record->bulan) {
                            $rekap = \App\Models\RekapHonorPerOrang::firstOrCreate([
                                'bulan' => (int) $record->bulan,
                                'id_employee' => $record->id_employee,
                                'id_organization' => $record->id_organization,
                            ], [
                                'nama' => $record->nama_employee ?? $record->employee?->nama ?? '',
                                'total_honor' => 0,
                                'dibayarkan' => 0,
                            ]);

                            $record->update([
                                'rekap_honor_per_orang_id' => $rekap->id,
                            ]);
                        }

                        Notification::make()
                            ->title('Laporan Honor Berhasil Diapprove')
                            ->success()
                            ->send();
                    }),
                Action::make('hubungkan_rekap')
                    ->label('Hubungkan ke Rekap')
                    ->icon('heroicon-o-link')
                    ->color('warning')
                    ->visible(fn($record) => $this->activeTab === 'Belum Ter-Rekap')
                    ->schema([
                        Select::make('rekap_honor_per_orang_id')
                            ->label('Pilih Rekap Honor')
                            ->options(function () {
                                return \App\Models\RekapHonorPerOrang::query()
                                    ->with(['organization'])
                                    ->get()
                                    ->mapWithKeys(function ($rekap) {
                                        $bulanLabel = $rekap->bulan instanceof Bulan ? $rekap->bulan->getLabel() : Bulan::fromInt((int)$rekap->bulan);
                                        $label = $bulanLabel . ' - ' . $rekap->nama . ' (' . ($rekap->organization?->nama_organization ?? '-') . ')';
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
                    ->visible(fn($record) => $this->activeTab === 'Menunggu Persetujuan')
                    ->form([
                        Textarea::make('catatan')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->placeholder('Tuliskan alasan penolakan...'),
                    ])
                    ->action(function (PengajuanHonor $record, array $data) {
                        if ($record->source === 'Non-Ekskur') {
                            $record->update([
                                'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'rejected_at' => now(),
                                'approved_at' => null,
                                'catatan' => $data['catatan'],
                            ]);

                            $record->honorable?->catatanRincianHonor()->create([
                                'catatan' => $data['catatan'],
                                'created_by' => auth()->id(),
                            ]);
                        } else {
                            $record->update([
                                'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'rejected_at' => now(),
                                'approved_at' => null,
                                'catatan' => $data['catatan'],
                            ]);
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
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->each(function (PengajuanHonor $record) {
                                if ($record->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                                    $record->update([
                                        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                        'approved_at' => now(),
                                        'rejected_at' => null,
                                    ]);

                                    if ($record->id_employee && $record->id_organization && $record->bulan) {
                                        $rekap = \App\Models\RekapHonorPerOrang::firstOrCreate([
                                            'bulan' => (int) $record->bulan,
                                            'id_employee' => $record->id_employee,
                                            'id_organization' => $record->id_organization,
                                        ], [
                                            'nama' => $record->nama_employee ?? $record->employee?->nama ?? '',
                                            'total_honor' => 0,
                                            'dibayarkan' => 0,
                                        ]);

                                        $record->update([
                                            'rekap_honor_per_orang_id' => $rekap->id,
                                        ]);
                                    }
                                }
                            });

                            Notification::make()
                                ->title('Laporan Honor Terpilih Berhasil Diapprove')
                                ->success()
                                ->send();
                        }),
                ])->visible(fn() => $this->activeTab === 'Menunggu Persetujuan'),
            ])
            ->defaultSort('bulan', 'asc');
    }
}
