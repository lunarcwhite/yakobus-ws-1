<?php

namespace App\Filament\Pages\Event;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\ApprovalLpj as ApprovalLpjModel;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ApprovalLpj extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = '';

    public function mount()
    {
        $user = auth()->user();
        if ($user?->hasRole('KEUANGAN')) {
            $this->activeTab = 'Submitted to Finance';
        } else {
            $this->activeTab = 'Submitted';
        }
    }

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected string $view = 'filament.pages.event.approval-lpj';

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'LPJ Approval';

    protected static ?int $navigationSort = 4;

    protected static ?string $pluralModelLabel = 'LPJ approval';

    protected static ?string $pluralLabel = 'LPJ approval';

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        $query = ApprovalLpjModel::query();
        if ($user->hasRole('KEUANGAN')) {
            $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
        } elseif ($user->hasRole('KEPALA_UNIT')) {
            $query->where('status_approved', StatusApprovalProposal::DIAJUKAN)
                ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                    $q->where('id_organization', $user->id_organization);
                });
        } else {
            return null;
        }

        $count = $query->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total LPJ Event yang diajukan';
    }

    public function getTabs(): array
    {
        $user = auth()->user();

        if ($user->hasRole('KEUANGAN')) {
            return [
                'Submitted to Finance' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)->count()),
                'Approved' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-check')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE)->count()),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE)->count()),
            ];
        }

        // Default: Kepala Unit
        $orgId = $user?->id_organization;
        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(
                    ApprovalLpjModel::query()
                        ->where('status_approved', StatusApprovalProposal::DIAJUKAN)
                        ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->where('id_organization', $orgId))
                        ->count()
                ),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(
                    ApprovalLpjModel::query()
                        ->whereIn('status_approved', [StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, StatusApprovalProposal::DIAPPROVE_FINANCE])
                        ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->where('id_organization', $orgId))
                        ->count()
                ),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(
                    ApprovalLpjModel::query()
                        ->where('status_approved', StatusApprovalProposal::DIREJECT_KEPALA_UNIT)
                        ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->where('id_organization', $orgId))
                        ->count()
                ),
        ];
    }

    public function table(Table $table): Table
    {
        $query = ApprovalLpjModel::with([
            'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalFrekuensi.employee',
        ]);

        $user = auth()->user();

        if ($user?->hasRole('KEUANGAN')) {
            match ($this->activeTab) {
                'Submitted to Finance' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE),
                'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE),
                default => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
            };
        } else {
            // Kepala Unit
            $orgId = $user?->id_organization;
            $query->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->where('id_organization', $orgId));

            match ($this->activeTab) {
                'Submitted' => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN),
                'Approved' => $query->whereIn('status_approved', [StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, StatusApprovalProposal::DIAPPROVE_FINANCE]),
                'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_KEPALA_UNIT),
                default => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN),
            };
        }

        return $table
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->wrap(),
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->url(function ($record) {
                        return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id_tgl_frekuensi]);
                    })
                    ->description('Buka LPJ')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensi.employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggalFrekuensi.tanggal_mulai')
                    ->date('d F Y')
                    ->alignCenter()
                    ->label('Tanggal pelaksanaan')
                    ->sortable(),
                TextColumn::make('budget_cair')
                    ->label('Budget')
                    ->getStateUsing(function (Model $record) {
                        if (!$record->tanggalFrekuensi) {
                            return 0;
                        }
                        return \App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($record->tanggalFrekuensi);
                    })
                    ->money('IDR', locale: 'id'),
                TextColumn::make('total_lpj')
                    ->getStateUsing(function (Model $record) {
                        return $record->tanggalFrekuensi->realisasiAnggaran()->sum('total');
                    })
                    ->tooltip('Klik untuk melihat rincian realisasi')
                    ->money('IDR', locale: 'id')
                    ->label('Total LPJ')
                    ->action(self::getLpjDetailsAction()),
                TextColumn::make('status_approved')
                    ->label('Status approval')
                    ->alignCenter(),
                TextColumn::make('sisa_hari_approval')
                    ->label('Sisa Hari Approval')
                    ->badge()
                    ->alignCenter()
                    ->state(function (Model $record) {
                        if ($record->status_approved?->isRejected()) {
                            return 'Rejected';
                        }
                        if ($record->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                            return 'Sudah diapprove';
                        }

                        if ($record->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            $state = $record->tanggalFrekuensi?->lpj_submitted_at;
                            if (!$state) return '-';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysText(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                                fn($rec) => $rec->status_approved !== StatusApprovalProposal::DIAJUKAN
                            );
                        } elseif ($record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            $state = $record->stamp_waktu_under_review;
                            if (!$state) return '-';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysText(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_FINANCE,
                                fn($rec) => $rec->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE
                            );
                        }

                        return '-';
                    })
                    ->color(function (Model $record) {
                        if ($record->status_approved?->isRejected()) {
                            return 'danger';
                        }
                        if ($record->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                            return 'success';
                        }

                        if ($record->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            $state = $record->tanggalFrekuensi?->lpj_submitted_at;
                            if (!$state) return 'gray';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysColor(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                                fn($rec) => $rec->status_approved !== StatusApprovalProposal::DIAJUKAN
                            );
                        } elseif ($record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            $state = $record->stamp_waktu_under_review;
                            if (!$state) return 'gray';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysColor(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_FINANCE,
                                fn($rec) => $rec->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE
                            );
                        }
                        return 'gray';
                    })
            ])
            ->recordActions([
                Action::make('approve_lpj')
                    ->label('Approve LPJ')
                    ->color('success')
                    ->button()
                    ->modalWidth('3xl')
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(function ($record) use ($user) {
                        if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            return true;
                        }
                        if ($user->hasRole('KEUANGAN') && $record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            return true;
                        }
                        return false;
                    })
                    ->schema(function ($record) use ($user) {
                        if (!$user->hasRole('KEUANGAN')) {
                            return [];
                        }

                        // Calculate sisa budget LPJ using LpjBudgetHelper
                        $budget_cair = 0;
                        if ($record->tanggalFrekuensi) {
                            $budget_cair = \App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($record->tanggalFrekuensi);
                        }
                        $total_lpj = $record->tanggalFrekuensi ? $record->tanggalFrekuensi->realisasiAnggaran()->sum('total') : 0;
                        $sisa_budget = $record->tanggalFrekuensi ? \App\Utils\Budget\LpjBudgetHelper::calculateSisaBudgetLPJ($record->tanggalFrekuensi) : 0;

                        // Calculate sisa pencairan belum diambil using LpjBudgetHelper
                        $sisa_pencairan = $record->tanggalFrekuensi ? \App\Utils\Budget\LpjBudgetHelper::calculateSisaPencairanBelumDiambil($record->tanggalFrekuensi) : 0;

                        $schema = [];

                        if ($sisa_budget > 0) {
                            $schema[] = Section::make('Sisa Budget LPJ')
                                ->description('Ditemukan sisa budget dari realisasi LPJ.')
                                ->schema([
                                    \Filament\Forms\Components\Placeholder::make('sisa_budget_info')
                                        ->label('Informasi Budget')
                                        ->content(new HtmlString(
                                            "Total Budget: <strong>Rp " . number_format($budget_cair, 0, ',', '.') . "</strong><br>" .
                                                "Total Realisasi LPJ: <strong>Rp " . number_format($total_lpj, 0, ',', '.') . "</strong><br>" .
                                                "Sisa Budget: <strong>Rp " . number_format($sisa_budget, 0, ',', '.') . "</strong>"
                                        )),
                                    \Filament\Forms\Components\Toggle::make('input_sisa_lpj_ke_cash_in')
                                        ->label('Masukkan sisa budget LPJ ke Cash In')
                                        ->default(true)
                                        ->live(),
                                    \Filament\Forms\Components\Select::make('jenis_pengembalian_sisa_lpj')
                                        ->label('Jenis Pengembalian Sisa LPJ')
                                        ->options(\App\Enums\JenisPengembalian::class)
                                        ->default(\App\Enums\JenisPengembalian::CASH->value)
                                        ->visible(fn(Get $get) => $get('input_sisa_lpj_ke_cash_in'))
                                        ->required(),
                                ]);
                        }

                        if ($sisa_pencairan > 0) {
                            $schema[] = Section::make('Sisa Pencairan Belum Diambil')
                                ->description('Ditemukan sisa pencairan tunai (Cash) yang belum diambil/dicairkan PIC.')
                                ->schema([
                                    \Filament\Forms\Components\Placeholder::make('sisa_pencairan_info')
                                        ->label('Informasi Pencairan')
                                        ->content(new HtmlString(
                                            "Total Sisa Pencairan Belum Diambil: <strong>Rp " . number_format($sisa_pencairan, 0, ',', '.') . "</strong>"
                                        )),
                                    \Filament\Forms\Components\Toggle::make('input_sisa_pencairan_ke_cash_in')
                                        ->label('Masukkan sisa pencairan belum diambil ke Cash In')
                                        ->default(true)
                                        ->live(),
                                    \Filament\Forms\Components\Select::make('jenis_pengembalian_sisa_pencairan')
                                        ->label('Jenis Pengembalian Sisa Pencairan')
                                        ->options(\App\Enums\JenisPengembalian::class)
                                        ->default(\App\Enums\JenisPengembalian::CASH->value)
                                        ->visible(fn(Get $get) => $get('input_sisa_pencairan_ke_cash_in'))
                                        ->required(),
                                ]);
                        }

                        return $schema;
                    })
                    ->action(function ($record, array $data) use ($user) {
                        if ($user->hasRole('KEPALA_UNIT')) {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                                'stamp_waktu_under_review' => now(),
                            ]);
                        } else {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                'stamp_waktu_approved' => now(),
                            ]);

                            // Process sisa budget LPJ CashIn
                            if (!empty($data['input_sisa_lpj_ke_cash_in']) && $record->tanggalFrekuensi) {
                                $sisa_budget = \App\Utils\Budget\LpjBudgetHelper::calculateSisaBudgetLPJ($record->tanggalFrekuensi);

                                if ($sisa_budget > 0) {
                                    \App\Models\CashIn::create([
                                        'id_tanggal_frekuensi_pelaksanaan_project' => $record->id_tgl_frekuensi,
                                        'jumlah_yang_dikembalikan' => $sisa_budget,
                                        'jenis_pengembalian' => $data['jenis_pengembalian_sisa_lpj'] ?? \App\Enums\JenisPengembalian::CASH->value,
                                        'sumber_pengembalian' => 'lpj',
                                    ]);
                                }
                            }

                            // Process sisa pencairan belum diambil CashIn
                            if (!empty($data['input_sisa_pencairan_ke_cash_in']) && $record->tanggalFrekuensi) {
                                $sisa_pencairan = \App\Utils\Budget\LpjBudgetHelper::calculateSisaPencairanBelumDiambil($record->tanggalFrekuensi);

                                if ($sisa_pencairan > 0) {
                                    \App\Models\CashIn::create([
                                        'id_tanggal_frekuensi_pelaksanaan_project' => $record->id_tgl_frekuensi,
                                        'jumlah_yang_dikembalikan' => $sisa_pencairan,
                                        'jenis_pengembalian' => $data['jenis_pengembalian_sisa_pencairan'] ?? \App\Enums\JenisPengembalian::CASH->value,
                                        'sumber_pengembalian' => 'pencairan',
                                    ]);
                                }
                            }
                        }

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('LPJ berhasil diapprove.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject_lpj')
                    ->label('Reject LPJ')
                    ->color('danger')
                    ->button()
                    ->icon('heroicon-o-x-circle')
                    ->requiresConfirmation()
                    ->visible(function ($record) use ($user) {
                        if ($user->hasRole('KEPALA_UNIT') && $record->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            return true;
                        }
                        if ($user->hasRole('KEUANGAN') && $record->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            return true;
                        }
                        return false;
                    })
                    ->action(function ($record) use ($user) {
                        if ($user->hasRole('KEPALA_UNIT')) {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                            ]);
                        } else {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
                            ]);
                        }

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('LPJ berhasil direject.')
                            ->danger()
                            ->send();
                    }),
            ]);
    }

    public static function getLpjDetailsAction(): Action
    {
        return Action::make('view_lpj_details')
            ->modalHeading('Detail Realisasi Anggaran LPJ')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->schema(function (Model $record) {
                $frekuensi = $record->tanggalFrekuensi;
                $realisasiItems = $frekuensi->realisasiAnggaran()
                    ->with([
                        'itemAnggaran.kategoriItemAnggaran',
                        'notaRealisasiAnggaran',
                        'satuanKuantitas',
                        'satuanFrekuensi',
                        'satuanVolume',
                    ])
                    ->get();

                if ($realisasiItems->isEmpty()) {
                    return [
                        \Filament\Forms\Components\Placeholder::make('no_realisasi')
                            ->hiddenLabel()
                            ->content('LPJ ini tidak memiliki detail realisasi anggaran.'),
                    ];
                }

                $rows = '';
                $grandTotalRealisasi = 0;

                foreach ($realisasiItems as $item) {
                    $total = $item->total;
                    $grandTotalRealisasi += $total;

                    $kategori = $item->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '-';
                    $namaItem = $item->itemAnggaran?->nama_item_anggaran ?? '-';
                    $syncBadge = $item->id_pencairan_anggaran ? "<span style='background-color: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px; font-size: 0.7rem; font-weight: 600; margin-left: 6px;'>Auto-Sync Transfer</span>" : "";
                    $keterangan = $item->keterangan ? "<div style='font-size: 0.75rem; color: #6b7280; margin-top: 2px;'>{$item->keterangan}</div>" : "";

                    $q1 = "{$item->q1_kuantitas} " . ($item->satuanKuantitas?->satuan_kuantitas ?? '');
                    $q2 = "{$item->q2_frekuensi} " . ($item->satuanFrekuensi?->satuan_frekuensi ?? '');
                    $q3 = "{$item->q3_volume} " . ($item->satuanVolume?->satuan_volume ?? '');

                    $harga = 'Rp ' . number_format($item->harga_satuan, 0, ',', '.');
                    $nota = $item->notaRealisasiAnggaran?->nama_nota ?? '-';

                    $totalFormatted = 'Rp ' . number_format($total, 0, ',', '.');

                    $rows .= "
                        <tr style='border-bottom: 1px solid #e5e7eb;'>
                            <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kategori}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>
                                <div>{$namaItem} {$syncBadge}</div>
                                {$keterangan}
                            </td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q1}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q2}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q3}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: right;'>{$harga}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                                <span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$nota}</span>
                            </td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: bold;'>
                                {$totalFormatted}
                            </td>
                        </tr>
                    ";
                }

                $grandTotalFormatted = 'Rp ' . number_format($grandTotalRealisasi, 0, ',', '.');

                $tableHtml = "
                    <div style='overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                        <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                            <thead>
                                <tr style='background-color: #f9fafb; border-bottom: 2px solid #e5e7eb;'>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Kategori</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Item Anggaran</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q1</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q2</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q3</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Harga</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Nota</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$rows}
                                <tr style='background-color: #f9fafb; border-top: 2px solid #e5e7eb;'>
                                    <td colspan='7' style='padding: 16px 12px; font-size: 1rem; font-weight: bold; color: #374151; text-align: right;'>Total Realisasi:</td>
                                    <td style='padding: 16px 12px; font-size: 1.125rem; font-weight: 800; color: #111827; text-align: right;'>
                                        <div>{$grandTotalFormatted}</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                ";

                return [
                    \Filament\Forms\Components\Placeholder::make('realisasi_table')
                        ->hiddenLabel()
                        ->content(new HtmlString($tableHtml)),
                ];
            });
    }
}
