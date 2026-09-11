<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\RealisasiAnggaran;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Section;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Illuminate\Support\HtmlString;
use Illuminate\Database\Eloquent\Builder;
use App\Utils\Budget\LpjBudgetHelper;
use Filament\Tables\Filters\SelectFilter;
use Filament\Notifications\Notification;

class RealisasiAnggaranRelationManager extends RelationManager
{
    protected static string $relationship = 'realisasiAnggaran';

    protected static ?string $title = 'Realisasi Budget';

    protected $listeners = [
        'lpjSubmitted' => '$refresh',
        'refreshRelation' => '$refresh',
    ];

    public function isReadOnly(): bool
    {
        $owner = $this->getOwnerRecord();
        $user = auth()->user();
        if (!$user) {
            return true;
        }

        // Check if current user is the owner (PIC) or SUPER_ADMIN
        $isPicOrAdmin = false;
        if (($user->employee?->id && (int) $user->employee->id === (int) $owner->id_employee) || $user->hasRole('SUPER_ADMIN')) {
            $isPicOrAdmin = true;
        }

        $prokerOrgId = $owner->tanggalPelaksanaanKegiatan?->programKerja?->id_organization;
        $isManajemen = $user->hasRole('MANAJEMEN') && $prokerOrgId && in_array($prokerOrgId, $user->organizationIds());

        if (!$isPicOrAdmin && !$isManajemen) {
            return true;
        }

        // If not submitted, it is editable
        if ($owner->lpj_submitted_at === null) {
            return false;
        }

        // If submitted, check approval status
        $approval = $owner->approvalLpj;
        if ($approval) {
            if ($approval->status_approved instanceof \App\Enums\StatusApprovalProposal && $approval->status_approved->isRejected()) {
                return false;
            }
        }

        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Realisasi Budget')
            ->badge(
                function () use ($ownerRecord) {
                    if (auth()->user()?->employee?->id == $ownerRecord->id_employee) {
                        $count = \App\Models\CatatanRealisasi::whereHas('realisasiAnggaran', function ($q) use ($ownerRecord) {
                            $q->where('id_tgl_frekuensi', $ownerRecord->id);
                        })->where('status', \App\Enums\StatusCatatan::AKTIF)->count();
                    } else {
                        $count = \App\Models\BalasanCatatanRealisasi::whereHas('catatanRealisasi.realisasiAnggaran', function ($q) use ($ownerRecord) {
                            $q->where('id_tgl_frekuensi', $ownerRecord->id);
                        })->where('status', 1)->count();
                    }
                    return $count > 0 ? $count : null;
                }
            )
            ->badgeColor('info')
            ->badgeTooltip(function () use ($ownerRecord) {
                if (auth()->user()?->employee?->id == $ownerRecord->id_employee) {
                    return "Ada catatan";
                } else {
                    return "Ada balasan";
                }
            })
            ->icon('heroicon-o-banknotes');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('id_item_anggaran')
                    ->relationship('itemAnggaran', 'nama_item_anggaran')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        $item = \App\Models\ItemAnggaran::find($state);
                        if ($item) {
                            $set('harga_satuan', $item->budget_item_anggaran ?? 0);
                            $set('q1_kuantitas', 1);
                            $set('id_satuan_kuantitas', $item->kategoriItemAnggaran->id_satuan_kuantitas ?? null);
                            $set('q2_frekuensi', 1);
                            $set('id_satuan_frekuensi', $item->kategoriItemAnggaran->id_satuan_frekuensi ?? null);
                            $set('q3_volume', 1);
                            $set('id_satuan_volume', $item->kategoriItemAnggaran->id_satuan_volume ?? null);
                        }
                    }),
                Select::make('id_nota_realisasi_anggaran')
                    ->label('Nota Realisasi Budget')
                    ->options(fn($livewire) => \App\Models\NotaRealisasiAnggaran::where('id_tanggal_frekuensi_pelaksanaan_project', $livewire->getOwnerRecord()->id)->pluck('nama_nota', 'id')->toArray())
                    ->searchable()
                    ->preload(),
                Textarea::make('keterangan')
                    ->rows(6)
                    ->columnSpanFull(),
                TextInput::make('q1_kuantitas')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_kuantitas')
                    ->relationship('satuanKuantitas', 'satuan_kuantitas')
                    ->searchable()
                    ->preload(),
                TextInput::make('q2_frekuensi')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_frekuensi')
                    ->relationship('satuanFrekuensi', 'satuan_frekuensi')
                    ->searchable()
                    ->preload(),
                TextInput::make('q3_volume')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_volume')
                    ->relationship('satuanVolume', 'satuan_volume')
                    ->searchable()
                    ->preload(),
                TextInput::make('harga_satuan')
                    ->moneyInput()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn(Builder $query) => $query->with([
                'itemAnggaran.kategoriItemAnggaran',
                'satuanKuantitas',
                'satuanFrekuensi',
                'satuanVolume',
                'notaRealisasiAnggaran',
                'catatanRealisasi.balasanCatatanRealisasi.user',
                'catatanRealisasi.user',
            ]))
            ->recordTitleAttribute('keterangan')
            ->columns([
                SelectColumn::make('id_nota_realisasi_anggaran')
                    ->label('Nota')
                    ->options(fn($livewire) => \App\Models\NotaRealisasiAnggaran::where('id_tanggal_frekuensi_pelaksanaan_project', $livewire->getOwnerRecord()->id)->pluck('nama_nota', 'id')->toArray())
                    ->disabled(fn() => $this->isReadOnly()),
                ColumnGroup::make('KETERANGAN')
                    ->columns([
                        // SelectColumn::make('id_item_anggaran')
                        //     ->label('Item Anggaran')
                        //     ->options(fn() => \App\Models\ItemAnggaran::pluck('nama_item_anggaran', 'id')->toArray())
                        //     ->searchable()
                        //     ->disabled(fn() => $this->isReadOnly()),
                        TextColumn::make('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                            ->label('Kategori')
                            ->placeholder('-'),
                        TextColumn::make('id_pencairan_anggaran')
                            ->label('Sumber')
                            ->badge()
                            ->formatStateUsing(fn($state) => $state ? 'Auto Sync Transfer' : 'Manual')
                            ->color(fn($state) => $state ? 'info' : 'gray')
                            ->tooltip(fn($state) => $state ? 'Di-sync otomatis dari Pengajuan Pencairan Transfer yang telah disetujui Finance.' : 'Diinput manual oleh pengguna'),
                        TextColumn::make('keterangan')
                            ->multiLineFormat()
                            ->bulleted()
                            ->label('Keterangan'),
                    ]),
                ColumnGroup::make('KUANTITAS')
                    ->columns([
                        TextInputColumn::make('q1_kuantitas')
                            ->label('Q1')
                            ->disabled(fn($record) => $this->isReadOnly() || ($record && $record->id_pencairan_anggaran !== null))
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->rules(['numeric']),
                        SelectColumn::make('id_satuan_kuantitas')
                            ->label('SATUAN')
                            ->options(fn() => \App\Models\SatuanKuantitas::pluck('satuan_kuantitas', 'id')->toArray())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->disabled(fn($record) => $this->isReadOnly() || ($record && $record->id_pencairan_anggaran !== null)),
                    ]),
                ColumnGroup::make('FREKUENSI')
                    ->columns([
                        TextInputColumn::make('q2_frekuensi')
                            ->label('Q2')
                            ->disabled(fn($record) => $this->isReadOnly() || ($record && $record->id_pencairan_anggaran !== null))
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->rules(['numeric']),
                        SelectColumn::make('id_satuan_frekuensi')
                            ->label('SATUAN')
                            ->options(fn() => \App\Models\SatuanFrekuensi::pluck('satuan_frekuensi', 'id')->toArray())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->disabled(fn($record) => $this->isReadOnly() || ($record && $record->id_pencairan_anggaran !== null)),
                    ]),
                ColumnGroup::make('VOLUME')
                    ->columns([
                        TextInputColumn::make('q3_volume')
                            ->label('Q3')
                            ->disabled(fn($record) => $this->isReadOnly() || ($record && $record->id_pencairan_anggaran !== null))
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->rules(['numeric']),
                        SelectColumn::make('id_satuan_volume')
                            ->label('SATUAN')
                            ->options(fn() => \App\Models\SatuanVolume::pluck('satuan_volume', 'id')->toArray())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->disabled(fn($record) => $this->isReadOnly() || ($record && $record->id_pencairan_anggaran !== null)),
                    ]),
                TextInputColumn::make('harga_satuan')
                    ->label('H_SATUAN')
                    ->disabled(fn($record) => $this->isReadOnly() || ($record && $record->id_pencairan_anggaran !== null))
                    ->afterStateUpdated(fn() => $this->updateLinimasa())
                    ->moneyInput(),
                TextColumn::make('total')
                    ->label('JUMLAH')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->summarize(
                        Summarizer::make()
                            ->html()
                            ->using(function (\Illuminate\Database\Query\Builder $query) {
                                // 1. Hitung total realisasi dari query
                                $totalRealisasi = (float) $query->sum('total');

                                // 2. Hitung sisa anggaran dari pengajuan pencairan yang sudah diapprove
                                $owner = $this->getOwnerRecord();
                                $totalAnggaran = LpjBudgetHelper::calculateTotalAnggaran($owner);

                                // 3. Hitung surplus/defisit
                                $diff = $totalAnggaran - $totalRealisasi;

                                // Format
                                $formatAnggaran = 'Rp ' . number_format($totalAnggaran, 0, ',', '.');
                                $formatRealisasi = 'Rp ' . number_format($totalRealisasi, 0, ',', '.');
                                $formatDiff = 'Rp ' . number_format($diff, 0, ',', '.');

                                $diffColor = $diff >= 0 ? '#16a34a' : '#dc2626';

                                return new HtmlString("
                                    <div style='display: grid; grid-template-columns: auto 1fr; gap: 8px; text-align: left; font-size: 0.875rem; line-height: 1.5; padding: 4px 0;'>
                                        <div style='font-weight: 600; min-width: 150px;'>BUDGET</div>
                                        <div style='text-align: right;'>{$formatAnggaran}</div>
                                        
                                        <div style='font-weight: 600; min-width: 150px; border-top: 1px solid #e5e7eb; padding-top: 4px;'>REALISASI</div>
                                        <div style='text-align: right; border-top: 1px solid #e5e7eb; padding-top: 4px;'>{$formatRealisasi}</div>
                                        
                                        <div style='font-weight: 600; min-width: 150px; border-top: 1px solid #e5e7eb; padding-top: 4px;'>SURPLUS / DEFISIT</div>
                                        <div style='text-align: right; font-weight: 700; color: {$diffColor}; border-top: 1px solid #e5e7eb; padding-top: 4px;'>{$formatDiff}</div>
                                    </div>
                                ");
                            })
                    ),
            ])
            ->defaultPaginationPageOption(50)
            ->filters([
                SelectFilter::make('id_nota_realisasi_anggaran')
                    ->label('Filter Berdasarkan Nota')
                    ->options(fn($livewire) => \App\Models\NotaRealisasiAnggaran::where('id_tanggal_frekuensi_pelaksanaan_project', $livewire->getOwnerRecord()->id)->pluck('nama_nota', 'id')->toArray()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
                Action::make('cetak_lpj')
                    ->label('Cetak Laporan Kegiatan')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn() => route('cetak.lpj', $this->getOwnerRecord()->id))
                    ->openUrlInNewTab()
                    ->disabled(fn() => $this->getOwnerRecord()->lpj_submitted_at === null)
                    ->tooltip(fn() => $this->getOwnerRecord()->lpj_submitted_at === null
                        ? 'Silakan lakukan submit LPJ Event terlebih dahulu untuk mengaktifkan tombol cetak.'
                        : 'Cetak Laporan Pertanggungjawaban (LPJ) Event'),
            ])
            ->recordActions([
                Action::make('add_notes')
                    ->label('Catatan realisasi')
                    ->hidden(function () {
                        return auth()->user()?->employee?->id == $this->getOwnerRecord()->id_employee;
                    })
                    ->hiddenLabel()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->badge(function (Model $record) {
                        $catatans = $record->relationLoaded('catatanRealisasi')
                            ? $record->catatanRealisasi
                            : $record->catatanRealisasi()->with('balasanCatatanRealisasi')->get();
                        $countCatatan = $catatans->where('status', \App\Enums\StatusCatatan::AKTIF)->count();
                        $countBalasan = $catatans->sum(function ($catatan) {
                            return $catatan->relationLoaded('balasanCatatanRealisasi')
                                ? $catatan->balasanCatatanRealisasi->where('status', 1)->count()
                                : $catatan->balasanCatatanRealisasi()->where('status', 1)->count();
                        });
                        $total = $countCatatan + $countBalasan;
                        return $total > 0 ? $total : null;
                    })
                    ->requiresConfirmation()
                    ->fillForm(fn(Model $record): array => [
                        'catatanRealisasi' => $record->catatanRealisasi->map(fn($item) => [
                            'id' => $item->id,
                            'catatan' => $item->catatan,
                            'balasanCatatanRealisasi' => $item->balasanCatatanRealisasi->map(fn($balasan) => [
                                'id' => $balasan->id,
                                'created_by' => $balasan->user->name ?? '-',
                                'catatan' => $balasan->catatan,
                                'created_at' => $balasan->created_at
                            ])->toArray(),
                        ])->toArray(),
                    ])
                    ->modalWidth('3xl')
                    ->schema([
                        Section::make('Rincian realisasi item')
                            ->description('Data realisasi anggaran saat ini.')
                            ->icon('heroicon-m-document-magnifying-glass')
                            ->collapsible()
                            ->compact()
                            ->columns(3)
                            ->schema([
                                Placeholder::make('item_anggaran')
                                    ->label('Budget item')
                                    ->columnSpanFull()
                                    ->content(function (Model $record) {
                                        $nama = $record->itemAnggaran?->nama_item_anggaran ?? '-';
                                        $keterangan = $record->keterangan ? "<br><span class='text-sm text-gray-500'>{$record->keterangan}</span>" : '';
                                        return new HtmlString("<strong>{$nama}</strong>{$keterangan}");
                                    }),

                                Placeholder::make('q1_kuantitas')
                                    ->label('Kuantitas (Q1)')
                                    ->content(function (Model $record) {
                                        return "{$record->q1_kuantitas} {$record->satuanKuantitas?->satuan_kuantitas}";
                                    }),

                                Placeholder::make('q2_frekuensi')
                                    ->label('Frekuensi (Q2)')
                                    ->content(function (Model $record) {
                                        return "{$record->q2_frekuensi} {$record->satuanFrekuensi?->satuan_frekuensi}";
                                    }),

                                Placeholder::make('q3_volume')
                                    ->label('Volume (Q3)')
                                    ->content(function (Model $record) {
                                        return "{$record->q3_volume} {$record->satuanVolume?->satuan_volume}";
                                    }),

                                Placeholder::make('harga_satuan')
                                    ->label('Harga Satuan')
                                    ->content(function (Model $record) {
                                        return 'Rp ' . number_format($record->harga_satuan, 0, ',', '.');
                                    }),

                                Placeholder::make('total')
                                    ->label('Total Realisasi')
                                    ->content(function (Model $record) {
                                        return new HtmlString('<strong>Rp ' . number_format($record->total, 0, ',', '.') . '</strong>');
                                    }),
                            ]),
                        \Filament\Forms\Components\Repeater::make('catatanRealisasi')
                            ->reorderable(false)
                            ->hiddenLabel()
                            ->collapsible()
                            ->cloneable()
                            ->addActionLabel('Tambah Catatan')
                            ->live(true)
                            ->itemLabel(function (array $state): string {
                                return !empty($state['catatan']) ? $state['catatan'] : 'Catatan realisasi';
                            })
                            ->schema([
                                Hidden::make('id'),
                                Textarea::make('catatan')
                                    ->label('Catatan realisasi')
                                    ->rows(3)
                                    ->required(),
                                \Filament\Infolists\Components\RepeatableEntry::make('balasanCatatanRealisasi')
                                    ->label('Balasan')
                                    ->table([
                                        \Filament\Forms\Components\Repeater\TableColumn::make('Catatan'),
                                        \Filament\Forms\Components\Repeater\TableColumn::make('Dibuat oleh'),
                                        \Filament\Forms\Components\Repeater\TableColumn::make('Created_at')
                                    ])
                                    ->schema([
                                        \Filament\Infolists\Components\TextEntry::make('catatan'),
                                        \Filament\Infolists\Components\TextEntry::make('created_by'),
                                        \Filament\Infolists\Components\TextEntry::make('created_at')
                                    ])
                            ]),
                    ])
                    ->modalHeading('Catatan realisasi')
                    ->action(function (array $data, Model $record): void {
                        if (empty($data['catatanRealisasi'])) {
                            return;
                        }

                        $userId = auth()->id();
                        $catatanBaru = [];

                        foreach ($data['catatanRealisasi'] as $item) {
                            if (empty($item['id'])) {
                                $catatanBaru[] = [
                                    'catatan' => $item['catatan'],
                                    'created_by' => $userId,
                                    'status' => \App\Enums\StatusCatatan::AKTIF,
                                ];
                            } else {
                                $record->catatanRealisasi()->where('id', $item['id'])->update(['catatan' => $item['catatan']]);
                            }
                        }

                        if (!empty($catatanBaru)) {
                            $record->catatanRealisasi()->createMany($catatanBaru);
                        }

                        Notification::make()
                            ->title('Catatan berhasil ditambahkan')
                            ->success()
                            ->send();
                    })
                    ->closeModalByClickingAway(false),

                Action::make('answer_notes')
                    ->visible(function ($record) {
                        if (auth()->user()?->employee?->id != $this->getOwnerRecord()->id_employee) {
                            return false;
                        }
                        return $record->relationLoaded('catatanRealisasi')
                            ? $record->catatanRealisasi->isNotEmpty()
                            : $record->catatanRealisasi()->exists();
                    })
                    ->hiddenLabel()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->badge(function (Model $record) {
                        $catatans = $record->relationLoaded('catatanRealisasi')
                            ? $record->catatanRealisasi
                            : $record->catatanRealisasi()->with('balasanCatatanRealisasi')->get();
                        $countCatatan = $catatans->where('status', \App\Enums\StatusCatatan::AKTIF)->count();
                        $countBalasan = $catatans->sum(function ($catatan) {
                            return $catatan->relationLoaded('balasanCatatanRealisasi')
                                ? $catatan->balasanCatatanRealisasi->where('status', 1)->count()
                                : $catatan->balasanCatatanRealisasi()->where('status', 1)->count();
                        });
                        $total = $countCatatan + $countBalasan;
                        return $total > 0 ? $total : null;
                    })
                    ->requiresConfirmation()
                    ->modalWidth('3xl')
                    ->fillForm(fn(Model $record): array => [
                        'catatanRealisasi' => $record->catatanRealisasi->map(fn($item) => [
                            'id' => $item->id,
                            'catatan_dari' => $item->user->name ?? '-',
                            'catatan_text' => $item->catatan,
                            'created_at' => $item->created_at,
                            'balasanCatatanRealisasi' => $item->balasanCatatanRealisasi->map(fn($balasan) => [
                                'id' => $balasan->id,
                                'created_by' => $balasan->user->name ?? '-',
                                'catatan' => $balasan->catatan,
                                'created_at' => $balasan->created_at,
                            ])->toArray(),
                        ])->toArray(),
                    ])
                    ->schema([
                        Section::make('Rincian realisasi item')
                            ->description('Data realisasi anggaran saat ini.')
                            ->icon('heroicon-m-document-magnifying-glass')
                            ->collapsible()
                            ->compact()
                            ->columns(3)
                            ->schema([
                                Placeholder::make('item_anggaran')
                                    ->label('Budget item')
                                    ->columnSpanFull()
                                    ->content(function (Model $record) {
                                        $nama = $record->itemAnggaran?->nama_item_anggaran ?? '-';
                                        $keterangan = $record->keterangan ? "<br><span class='text-sm text-gray-500'>{$record->keterangan}</span>" : '';
                                        return new HtmlString("<strong>{$nama}</strong>{$keterangan}");
                                    }),

                                Placeholder::make('q1_kuantitas')
                                    ->label('Kuantitas (Q1)')
                                    ->content(function (Model $record) {
                                        return "{$record->q1_kuantitas} {$record->satuanKuantitas?->satuan_kuantitas}";
                                    }),

                                Placeholder::make('q2_frekuensi')
                                    ->label('Frekuensi (Q2)')
                                    ->content(function (Model $record) {
                                        return "{$record->q2_frekuensi} {$record->satuanFrekuensi?->satuan_frekuensi}";
                                    }),

                                Placeholder::make('q3_volume')
                                    ->label('Volume (Q3)')
                                    ->content(function (Model $record) {
                                        return "{$record->q3_volume} {$record->satuanVolume?->satuan_volume}";
                                    }),

                                Placeholder::make('harga_satuan')
                                    ->label('Harga Satuan')
                                    ->content(function (Model $record) {
                                        return 'Rp ' . number_format($record->harga_satuan, 0, ',', '.');
                                    }),

                                Placeholder::make('total')
                                    ->label('Total Realisasi')
                                    ->content(function (Model $record) {
                                        return new HtmlString('<strong>Rp ' . number_format($record->total, 0, ',', '.') . '</strong>');
                                    }),
                            ]),
                        \Filament\Forms\Components\Repeater::make('catatanRealisasi')
                            ->schema([
                                Hidden::make('id'),
                                TextInput::make('catatan_dari')
                                    ->disabled()
                                    ->columnSpan(1),
                                TextInput::make('created_at')
                                    ->disabled()
                                    ->columnSpan(1),
                                Textarea::make('catatan_text')
                                    ->disabled()
                                    ->columnSpanFull(),
                                \Filament\Forms\Components\Repeater::make('balasanCatatanRealisasi')
                                    ->reorderable(false)
                                    ->hiddenLabel()
                                    ->collapsible()
                                    ->addActionLabel('Tambah balasan')
                                    ->live(true)
                                    ->itemLabel(function (array $state): string {
                                        return !empty($state['catatan']) ? $state['catatan'] : 'Balasan catatan';
                                    })
                                    ->schema([
                                        Hidden::make('id_catatan_realisasi')
                                            ->default(function ($get) {
                                                return $get('../../id');
                                            }),
                                        Hidden::make('created_by')
                                            ->default(function () {
                                                return auth()->user()->id;
                                            }),
                                        Textarea::make('catatan')
                                            ->label('Balasan')
                                            ->rows(3)
                                            ->required(),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false),
                    ])
                    ->action(function (array $data, Model $record): void {
                        $userId = auth()->id();

                        foreach ($data['catatanRealisasi'] ?? [] as $catatanData) {
                            $catatanId = $catatanData['id'];
                            $balasanBaru = [];

                            foreach ($catatanData['balasanCatatanRealisasi'] ?? [] as $balasanData) {
                                if (empty($balasanData['id'])) {
                                    $balasanBaru[] = [
                                        'catatan' => $balasanData['catatan'],
                                        'created_by' => $userId,
                                    ];
                                }
                            }

                            if (!empty($balasanBaru)) {
                                $catatan = \App\Models\CatatanRealisasi::find($catatanId);
                                if ($catatan) {
                                    $catatan->balasanCatatanRealisasi()->createMany($balasanBaru);
                                }
                            }
                        }

                        Notification::make()
                            ->title('Balasan berhasil disimpan')
                            ->success()
                            ->send();
                    })
                    ->modalHeading('Catatan realisasi')
                    ->closeModalByClickingAway(false),

                Action::make('lihat_nota')
                    ->label('Lihat Nota')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->modalHeading(fn($record) => 'Preview Nota: ' . ($record->notaRealisasiAnggaran?->nama_nota ?? 'Lampiran'))
                    ->modalWidth('4xl')
                    ->modalContent(fn($record) => view('filament.components.attachment-preview', [
                        'url' => $record->notaRealisasiAnggaran?->attachment ? \Illuminate\Support\Facades\Storage::disk('public')->url($record->notaRealisasiAnggaran->attachment) : null,
                        'title' => $record->notaRealisasiAnggaran?->nama_nota,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->visible(fn($record) => $record->notaRealisasiAnggaran?->attachment !== null),
                EditAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    // ->disabled(fn($record) => $record->id_pencairan_anggaran !== null)
                    ->tooltip(fn($record) => $record->id_pencairan_anggaran !== null ? 'Item ini di-sync otomatis dari Pengajuan Transfer Approved' : null)
                    ->after(fn() => $this->updateLinimasa()),
                DeleteAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    // ->disabled(fn($record) => $record->id_pencairan_anggaran !== null)
                    ->tooltip(fn($record) => $record->id_pencairan_anggaran !== null ? 'Item ini di-sync otomatis dari Pengajuan Transfer Approved' : null)
                    ->after(fn() => $this->updateLinimasa()),
            ]);
    }

    protected function updateLinimasa(): void
    {
        $record = $this->getOwnerRecord();
        $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;
        $minTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->addDay() : null;
        $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->addWeeks(2) : null;

        // Cek apakah ada data realisasi anggaran yang diinput
        $hasData = $record->realisasiAnggaran()->exists();

        \App\Models\LinimasaEventFrekuensi::updateOrCreate(
            [
                'id_tgl_frekuensi' => $record->id,
                'kegiatan' => 'Submit LPJ Event',
                'input_phase' => 'Reporting and Evaluation',
            ],
            [
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => 'LPJ Event terupdate',
                'status' => $hasData ? 1 : 0,
                'aktual_selesai' => $hasData ? now() : null,
                'slug' => "{$record->id}/lpj",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}
