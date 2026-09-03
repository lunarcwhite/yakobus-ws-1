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
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;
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
        } elseif ($user?->hasRole('PLH')) {
            $this->activeTab = 'Eskalasi ED';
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
        } elseif ($user->hasRole('PLH')) {
            $query->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR);
        } elseif ($user->hasRole('KEPALA_UNIT')) {
            $query->where('status_approved', StatusApprovalProposal::DIAJUKAN)
                ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                    $q->whereIn('id_organization', $user->organizationIds());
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
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)->count()),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE)->count()),
            ];
        }

        if ($user->hasRole('PLH')) {
            return [
                'Eskalasi ED' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-list')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)->count()),
                'Approved' => Tab::make()
                    ->icon('heroicon-m-clipboard-document-check')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)->count()),
                'Rejected' => Tab::make()
                    ->icon('heroicon-m-document-minus')
                    ->badge(ApprovalLpjModel::query()->where('status_approved', StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR)->count()),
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
                        ->whereIn('status_approved', [StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR])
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
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR),
                'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_FINANCE),
                default => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
            };
        } elseif ($user?->hasRole('PLH')) {
            match ($this->activeTab) {
                'Eskalasi ED' => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR),
                'Approved' => $query->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR),
                'Rejected' => $query->where('status_approved', StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR),
                default => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR),
            };
        } else {
            // Kepala Unit
            $orgId = $user?->id_organization;
            $query->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->where('id_organization', $orgId));

            match ($this->activeTab) {
                'Submitted' => $query->where('status_approved', StatusApprovalProposal::DIAJUKAN),
                'Approved' => $query->whereIn('status_approved', [StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR, StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR]),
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
                    ->description(fn(Model $record) => $record->catatan ? "Catatan: {$record->catatan}" : null)
                    ->alignCenter(),
                TextColumn::make('sisa_hari_approval')
                    ->label('Sisa Hari Approval')
                    ->badge()
                    ->alignCenter()
                    ->state(function (Model $record) {
                        if ($record->status_approved?->isRejected()) {
                            return 'Rejected';
                        }
                        if ($record->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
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
                                fn($rec) => $rec->status_approved !== StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT
                            );
                        } elseif ($record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            $state = $record->stamp_waktu_approved;
                            if (!$state) return '-';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysText(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                                fn($rec) => $rec->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR
                            );
                        }

                        return '-';
                    })
                    ->color(function (Model $record) {
                        if ($record->status_approved?->isRejected()) {
                            return 'danger';
                        }
                        if ($record->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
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
                                fn($rec) => $rec->status_approved !== StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT
                            );
                        } elseif ($record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            $state = $record->stamp_waktu_approved;
                            if (!$state) return 'gray';
                            return \App\Utils\Event\ApprovalDeadlineHelper::getRemainingDaysColor(
                                $state,
                                $record,
                                7,
                                StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                                fn($rec) => $rec->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR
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
                        if ($user->hasRole('PLH') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            return true;
                        }
                        return false;
                    })
                    ->schema(function ($record) use ($user) {
                        if ($user->hasRole('KEUANGAN') && $record->tanggalFrekuensi) {
                            return \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Schemas\SisaCashInSchema::make($record->tanggalFrekuensi);
                        }

                        return [];
                    })
                    ->action(function ($record, array $data) use ($user) {
                        if ($user->hasRole('KEPALA_UNIT')) {
                            $hasBudget = $record->tanggalFrekuensi
                                ? (\App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($record->tanggalFrekuensi) > 0)
                                : false;

                            if ($hasBudget) {
                                $record->update([
                                    'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                                    'stamp_waktu_under_review' => now(),
                                ]);
                            } else {
                                $record->update([
                                    'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                                    'stamp_waktu_under_review' => now(),
                                    'stamp_waktu_approved' => now(),
                                    'stamp_waktu_executive_director' => now(),
                                ]);
                            }
                        } elseif ($user->hasRole('KEUANGAN')) {
                            // KEUANGAN approve -> eskalasi ke PLH (Executive Director).
                            // CashIn sisa budget / Defisit & sisa pencairan diproses di sini oleh Keuangan.
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                                'stamp_waktu_approved' => now(),
                            ]);

                            if ($record->tanggalFrekuensi) {
                                \App\Utils\Budget\LpjBudgetHelper::processSisaCashInOnApprove($record->tanggalFrekuensi, $data);
                                \App\Utils\Budget\LpjBudgetHelper::processDefisitOnApprove($record->tanggalFrekuensi, $data);
                            }
                        } elseif ($user->hasRole('PLH')) {
                            // PLH approve -> terminal.
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                                'stamp_waktu_executive_director' => now(),
                            ]);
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
                        if ($user->hasRole('PLH') && $record->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            return true;
                        }
                        return false;
                    })
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Penolakan')
                            ->placeholder('Masukkan catatan penolakan LPJ...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function ($record, array $data) use ($user) {
                        $catatan = $data['catatan'] ?? null;

                        if ($user->hasRole('KEPALA_UNIT')) {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                                'catatan' => $catatan,
                            ]);
                        } elseif ($user->hasRole('KEUANGAN')) {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'catatan' => $catatan,
                            ]);
                            if ($record->tanggalFrekuensi) {
                                \App\Utils\Budget\LpjBudgetHelper::rollbackSisaCashInOnReject($record->tanggalFrekuensi);
                                \App\Utils\Budget\LpjBudgetHelper::rollbackDefisitOnReject($record->tanggalFrekuensi);
                            }
                        } elseif ($user->hasRole('PLH')) {
                            $record->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                                'catatan' => $catatan,
                            ]);
                            if ($record->tanggalFrekuensi) {
                                \App\Utils\Budget\LpjBudgetHelper::rollbackSisaCashInOnReject($record->tanggalFrekuensi);
                                \App\Utils\Budget\LpjBudgetHelper::rollbackDefisitOnReject($record->tanggalFrekuensi);
                            }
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
