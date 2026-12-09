<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusFrekuensi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\AnggaranProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\RincianItemPencairanAnggaran;
use App\Services\Budget\PencairanLpjLockService;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Filament\Schemas\Components\Fieldset;
use Filament\Tables\Grouping\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;

class PengajuanPencairanAnggaranRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajuanPencairanAnggaran';

    public function isReadOnly(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return true;
        }

        $employee = $user->employee;
        $employeeId = $employee?->id;
        $userOrgIds = $user->organizationIds() ?? [];

        $isPic = $user->hasRole(['PIC', 'PIC_EVENT']);
        $isPicForThisEvent = $this->ownerRecord?->id_employee && $employeeId && ((int) $this->ownerRecord->id_employee === (int) $employeeId);

        $isManajemen = $user->hasRole('MANAJEMEN');
        $prokerOrgId = $this->ownerRecord?->programKerja?->id_organization;
        $isSameOrganization = $prokerOrgId && in_array($prokerOrgId, $userOrgIds);

        $canEdit = ($isPic && $isPicForThisEvent) || ($isManajemen && $isSameOrganization);

        return !$canEdit;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Informasi tanggal')
                    ->schema([
                        Select::make('id_tgl_frekuensi')
                            ->label('Tanggal pelaksanaan')
                            ->options(fn() => DisplayJadwalPelaksanaan::getDropdownOptionsForEvent($this->ownerRecord?->id))
                            ->preload()
                            ->required()
                            ->dehydrated()
                            ->disableOptionWhen(function (string $value) {
                                return PencairanLpjLockService::isFrequencyIdLocked($value, $this->ownerRecord?->id);
                            })
                            ->rules([
                                fn(): \Closure => function (string $attribute, $value, \Closure $fail) {
                                    if (PencairanLpjLockService::isFrequencyIdLocked($value, $this->ownerRecord?->id)) {
                                        $fail('Tanggal/periode pelaksanaan ini tidak dapat dipilih karena LPJ telah disubmit atau selesai.');
                                    }
                                },
                            ])
                            ->helperText(function () {
                                $frek = StatusFrekuensi::fromValue($this->ownerRecord?->frekuensi);
                                if ($frek && $frek->isMultiTanggal()) {
                                    return 'Pilih sesi/periode target. Perhatian: Pada kegiatan berkala (' . $frek->getLabel() . '), ajukan pencairan khusus untuk periode ini saja. Jangan menggabungkan kebutuhan bulan-bulan berikutnya dalam 1 pengajuan agar rekonsiliasi LPJ per bulan akurat dan tidak terjadi selisih sisa/defisit.';
                                }
                                return 'Pilih tanggal/sesi pelaksanaan target pencairan ini. Periode yang LPJ-nya sudah disubmit tidak dapat dipilih.';
                            })
                            ->default(fn() => PencairanLpjLockService::getDefaultUnlockedFrequencyId($this->ownerRecord?->id)),
                        DatePicker::make('tanggal_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->helperText('Perhatian: Tanggal kebutuhan Cash minimal 3 hari kerja (≤ Rp 1.000.000) atau 7 hari kerja (> Rp 1.000.000), dan Transfer minimal 1 hari kerja dari hari ini saat disubmit.')
                            ->required(),
                        Textarea::make('keterangan_kebutuhan_anggaran')
                            ->label('Keterangan')
                            ->rows(3),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Repeater::make('rincianItemPencairanAnggaran')
                    ->relationship()
                    ->collapsible()
                    ->collapsed()
                    ->default([])
                    ->itemLabel(function (array $state): ?string {
                        $anggaranId = $state['id_anggaran'] ?? null;

                        if (!$anggaranId) {
                            return 'Item Rincian Baru';
                        }

                        $owner = $this->getOwnerRecord();
                        $apk = $owner?->anggaranProgramKerja?->firstWhere('id', $anggaranId);
                        if (!$apk) {
                            $apk = AnggaranProgramKerja::with('itemAnggaran')->find($anggaranId);
                        }

                        if (!$apk) {
                            return null;
                        }

                        return ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "");
                    })
                    ->schema([
                        Select::make('id_anggaran')
                            ->label('Item Budget')
                            ->live()
                            ->options(function ($record, Get $get) {
                                $currentDetailId = $get('id');
                                $currentAnggaranId = $get('id_anggaran');
                                $ownerId = $this->ownerRecord?->id;
                                if (!$ownerId) {
                                    return [];
                                }

                                // Ambil semua id_anggaran yang sudah dipilih di baris repeater lain
                                $allRepeaterItems = $get('../../rincianItemPencairanAnggaran') ?? [];
                                $selectedOtherIds = collect($allRepeaterItems)
                                    ->pluck('id_anggaran')
                                    ->filter()
                                    ->reject(fn($id) => (string) $id === (string) $currentAnggaranId)
                                    ->map(fn($id) => (int) $id)
                                    ->all();

                                $batch = SisaBudgetHelper::getSisaBudgetUmumBatch($ownerId, $currentDetailId);

                                $options = [];
                                foreach ($batch as $angId => $item) {
                                    // Sembunyikan item budget yang sudah dipilih di baris lain
                                    if (in_array((int) $angId, $selectedOtherIds, true)) {
                                        continue;
                                    }

                                    if ($item['sisa'] > 0 || (string) $angId === (string) $currentAnggaranId) {
                                        $apk = $item['model'];
                                        $nama = ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "");
                                        $options[$angId] = $nama . " (Sisa: Rp " . number_format($item['sisa'], 0, ',', '.') . ")";
                                    }
                                }

                                return $options;
                            })
                            ->disableOptionWhen(function (string $value, Get $get) {
                                $currentAnggaranId = $get('id_anggaran');
                                $allRepeaterItems = $get('../../rincianItemPencairanAnggaran') ?? [];
                                $selectedOtherIds = collect($allRepeaterItems)
                                    ->pluck('id_anggaran')
                                    ->filter()
                                    ->reject(fn($id) => (string) $id === (string) $currentAnggaranId)
                                    ->map(fn($id) => (int) $id)
                                    ->all();

                                return in_array((int) $value, $selectedOtherIds, true);
                            })
                            ->helperText(function (Get $get) {
                                $idAnggaran = $get('id_anggaran');
                                if (!$idAnggaran) {
                                    return null;
                                }
                                $currentDetailId = $get('id');
                                $sisa = SisaBudgetHelper::getSisaBudgetUmum($currentDetailId, $idAnggaran);
                                return "Sisa budget tersedia: Rp " . number_format($sisa, 0, ',', '.');
                            })
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                if (!$state)
                                    return;

                                $currentDetailId = $get('id');
                                $sisaBudget = SisaBudgetHelper::getSisaBudgetUmum($currentDetailId, $state);

                                // Set nilai default ke sisa budget maksimal yang tersedia
                                $set('jumlah_pengajuan', max(0, (int) $sisaBudget));
                            })
                            ->preload()
                            ->required(),
                        Textarea::make('keterangan')
                            ->rows(3)
                            ->label('Keterangan'),
                        TextInput::make('jumlah_pengajuan')
                            ->live(onBlur: true)
                            ->moneyInput()
                            ->minValue(1)
                            ->required()
                            ->helperText('Ajukan nominal sesuai kebutuhan yang akan diambil (tidak harus mengambil seluruh sisa budget).')
                            ->rules([
                                fn(Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                    $idAnggaran = $get('id_anggaran');
                                    if ($idAnggaran && (float)$value > 0) {
                                        $currentDetailId = $get('id');
                                        $sisaBudget = SisaBudgetHelper::getSisaBudgetUmum($currentDetailId, $idAnggaran);
                                        if ((float)$value > $sisaBudget) {
                                            $fail("Jumlah pengajuan (Rp " . number_format((float)$value, 0, ',', '.') . ") melebihi sisa budget yang tersedia (Rp " . number_format($sisaBudget, 0, ',', '.') . ").");
                                        }
                                    }
                                },
                            ])
                            ->afterStateUpdated(function (?string $state, Set $set, Get $get) {
                                if (blank($state))
                                    return;

                                $inputValue = (float) str_replace(',', '', (string) $state);
                                $idAnggaran = $get('id_anggaran');

                                if ($idAnggaran) {
                                    $currentDetailId = $get('id');
                                    $sisaBudget = SisaBudgetHelper::getSisaBudgetUmum($currentDetailId, $idAnggaran);

                                    if ($inputValue > $sisaBudget) {
                                        $set('jumlah_pengajuan', max(0, $sisaBudget));

                                        Notification::make()
                                            ->warning()
                                            ->title('Melebihi Sisa Budget')
                                            ->body('Sisa budget tersedia: Rp ' . number_format($sisaBudget, 0, ',', '.'))
                                            ->send();
                                    }
                                }
                            }),
                    ])
                    ->columns(3)
                    ->addActionLabel('Tambah Item')
                    ->columnSpanFull(),

                Section::make('Jenis Pembayaran')
                    ->schema([
                        Select::make('jenis_pencairan_anggaran')
                            ->hiddenLabel()
                            ->options([
                                'Cash' => 'Cash',
                                'Transfer Langsung' => 'Transfer',
                            ])
                            ->live()
                            ->afterStateUpdated(function ($state, $record) {
                                if ($state === 'Cash' && $record) {
                                    $record->ifJenisPengajuanPencairanAnggaranIsTransfer()->delete();
                                }
                            })
                            ->required(),
                        Fieldset::make('Informasi transfer')
                            ->relationship('ifJenisPengajuanPencairanAnggaranIsTransfer')
                            ->visible(function ($get) {
                                $jenisPembayaran = $get('jenis_pencairan_anggaran');
                                if ($jenisPembayaran == 'Transfer Langsung' || $jenisPembayaran == 'Transfer PIC') {
                                    return true;
                                }
                                return false;
                            })
                            ->schema([
                                TextInput::make('nama_bank')
                                    ->autocapitalize('words')
                                    ->label('Nama Bank')
                                    ->required()
                                    ->extraInputAttributes([
                                        'style' => 'text-transform: uppercase;'
                                    ])
                                    ->dehydrateStateUsing(fn(string $state): string => strtoupper($state)),
                                TextInput::make('atas_nama')
                                    ->extraInputAttributes([
                                        'style' => 'text-transform: uppercase;'
                                    ])
                                    ->dehydrateStateUsing(fn(string $state): string => strtoupper($state))
                                    ->label('Atas Nama')
                                    ->required(),
                                TextInput::make('no_rekening')
                                    ->label('No Rekening')
                                    ->extraInputAttributes(['inputmode' => 'numeric'])
                                    ->required(),
                                FileUpload::make('invoice_pembayaran')
                                    ->label('Invoice Pembayaran')
                                    ->directory('invoices')
                                    ->disk('public')
                                    ->columnSpanFull()
                                    ->downloadable()
                                    ->acceptedFileTypes(['image/*', 'application/pdf']),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Informasi tanggal')
                    ->schema([
                        TextEntry::make('nama_kegiatan')
                            ->label('Nama event')
                            ->getStateUsing(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (!$tf)
                                    return '-';
                                return $tf->nama_sub_kegiatan ?? $tf->TanggalPelaksanaanKegiatan->nama_kegiatan . " (" . Carbon::parse($tf->tanggal_mulai)->format('d M Y') . ")";
                            })
                            ->placeholder('-'),
                        TextEntry::make('tanggal_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('keterangan_kebutuhan_anggaran')
                            ->label('Keterangan')
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                RepeatableEntry::make('rincianItemPencairanAnggaran')
                    ->schema([
                        TextEntry::make('id_anggaran')
                            ->label('Item Budget')
                            ->formatStateUsing(function ($record) {
                                $apk = $record->anggaranProgramKerja;
                                if (!$apk)
                                    return 'N/A';
                                return ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "");
                            })
                            ->placeholder('-'),
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-'),
                        TextEntry::make('jumlah_pengajuan')
                            ->label('Jumlah Pengajuan')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Jenis Pembayaran')
                    ->schema([
                        TextEntry::make('jenis_pencairan_anggaran')
                            ->hiddenLabel()
                            ->badge()
                            ->formatStateUsing(fn($state) => $state === 'Transfer Langsung' ? 'Transfer' : $state),
                        Fieldset::make('Informasi transfer')
                            ->schema([
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                                    ->label('Nama Bank')
                                    ->placeholder('-'),
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.atas_nama')
                                    ->label('Atas Nama')
                                    ->placeholder('-'),
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.no_rekening')
                                    ->label('No Rekening')
                                    ->placeholder('-'),
                            ])
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC']))
                            ->columns(3)
                            ->columnSpanFull(),
                        ViewEntry::make('invoice_preview')
                            ->label('Invoice Pembayaran')
                            ->view('filament.components.attachment-preview')
                            ->viewData(function ($record) {
                                $invoice = $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->invoice_pembayaran;
                                return [
                                    'url' => $invoice ? Storage::url($invoice) : null,
                                    'title' => 'Invoice Pembayaran',
                                ];
                            })
                            ->visible(fn($record) => \in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])
                                && $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->invoice_pembayaran)
                            ->columnSpanFull(),
                    ])->columnSpanFull(),

                RepeatableEntry::make('catatanPengajuanPencairanAnggaran')
                    ->label('Catatan Approval')
                    ->schema([
                        TextEntry::make('catatan')
                            ->label('Catatan')
                            ->placeholder('-'),
                        TextEntry::make('user.name')
                            ->label('Oleh')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Waktu')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->visible(fn($record) => $record->relationLoaded('catatanPengajuanPencairanAnggaran')
                        ? $record->catatanPengajuanPencairanAnggaran->isNotEmpty()
                        : $record->catatanPengajuanPencairanAnggaran()->exists()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                return $query->with([
                    'tanggalFrekuensiPelaksanaanProject',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran',
                    'ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer',
                    'pengajuanAnggaranDiambil',
                    'catatanPengajuanPencairanAnggaran.user',
                ]);
            })
            ->headerActions([
                CreateAction::make()
                    ->hidden(function () {
                        if ($this->isReadOnly()) {
                            return true;
                        }

                        $ownerRecord = $this->getOwnerRecord();
                        if (!$ownerRecord || !$ownerRecord->id) {
                            return true;
                        }

                        $batch = SisaBudgetHelper::getSisaBudgetUmumBatch($ownerRecord->id);
                        if (empty($batch)) {
                            return true;
                        }

                        $totalSisa = array_sum(array_column($batch, 'sisa'));

                        return $totalSisa <= 0;
                    })
                    ->after(fn($livewire) => $livewire->dispatch('refreshPencairan')),
            ])
            ->groups([
                Group::make('jenis_pencairan_anggaran')
                    ->label('Jenis pencairan')
                    ->collapsible(),
                Group::make('tanggal_dibutuhkan')
                    ->label('Tanggal dibutuhkan')
                    ->collapsible(),
            ])
            ->defaultGroup('jenis_pencairan_anggaran')
            ->columns([
                TextColumn::make('status_approval')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('tanggal_pelaksanaan')
                    ->label('Tanggal Pelaksanaan')
                    ->getStateUsing(fn($record) => $record->tanggalFrekuensiPelaksanaanProject?->tanggal_mulai ?? $record->tanggalPelaksanaanKegiatan?->tanggal_mulai_kegiatan)
                    ->alignCenter()
                    ->date('d M Y')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $table = $query->getModel()->getTable();
                        return $query->orderBy(
                            DB::raw("COALESCE(
                                (SELECT tf.tanggal_mulai FROM tanggal_frekuensi_pelaksanaan_projects tf WHERE tf.id = {$table}.id_tgl_frekuensi LIMIT 1),
                                (SELECT tpk.tanggal_mulai_kegiatan FROM tanggal_pelaksanaan_kegiatan tpk WHERE tpk.id = {$table}.id_tanggal_pelaksanaan_kegiatan LIMIT 1)
                            )"),
                            $direction
                        );
                    }),
                TextColumn::make('tanggal_dibutuhkan')
                    ->alignCenter()
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('keterangan_kebutuhan_anggaran')
                    ->wrap()
                    ->multiLineFormat()
                    ->label('Kebutuhan budget')
                    ->searchable(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(fn($state) => $state === 'Transfer Langsung' ? 'Transfer' : $state),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                    ->label('Informasi Transfer')
                    ->description(function ($record) {
                        $transfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
                        if (!$transfer)
                            return null;
                        $noRekening = $transfer->no_rekening;
                        if (is_numeric($noRekening) && stripos((string) $noRekening, 'e') !== false) {
                            $noRekening = sprintf('%.0f', (float) $noRekening);
                        }
                        return new HtmlString("{$noRekening} <br/> {$transfer->atas_nama} ");
                    })
                    ->default('Cash'),
                TextColumn::make('rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.nama_item_anggaran')
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('Budget item'),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->label('Total pencairan')
                    ->alignRight(),
                TextColumn::make('total_realisasi')
                    ->label('Total sudah diambil / sudah di transfer')
                    ->wrapHeader()
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->getStateUsing(function ($record) {
                        if ($record->jenis_pencairan_anggaran === 'Cash') {
                            return $record->pengajuanAnggaranDiambil->sum('jumlah_anggaran_yang_diambil') ?? 0;
                        }

                        // Untuk transfer (Transfer Langsung / Transfer PIC)
                        $hasTransferred = $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer;
                        return $hasTransferred ? $record->total_pencairan : 0;
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'keterangan_kebutuhan_anggaran',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.nama_item_anggaran',
                ],
                optionalColumns: [
                    'jenis_pencairan_anggaran',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.nama_item_anggaran',
                ],
            ))
            ->defaultSort('tanggal_dibutuhkan', 'asc')
            ->recordActions([
                ViewAction::make(),
                Action::make('lihat_invoice')
                    ->label('Lihat Invoice')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(function ($record) {
                        return $record && $record->jenis_pencairan_anggaran === 'Transfer Langsung'
                            && $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->invoice_pembayaran;
                    })
                    ->modalHeading('Invoice Pembayaran')
                    ->modalContent(function ($record): View {
                        $invoice = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->invoice_pembayaran;
                        $url = $invoice ? Storage::url($invoice) : null;
                        return view('filament.components.attachment-preview', [
                            'url' => $url,
                            'title' => 'Invoice Pembayaran',
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_invoice')
                            ->label('Download')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->ifJenisPengajuanPencairanAnggaranIsTransfer->invoice_pembayaran);

                                if (!file_exists($path)) {
                                    Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()
                                    ->download($path);
                            }),
                    ]),
                EditAction::make()
                    ->visible(fn($record) => $record?->status_approval?->isCanEdit() ?? false)
                    ->after(fn($livewire) => $livewire->dispatch('refreshPencairan')),
                Action::make('koreksiTanggalPelaksanaan')
                    ->label('Koreksi Tanggal Pelaksanaan')
                    ->icon('heroicon-o-calendar-days')
                    ->visible(fn ($record) => $record && auth()->user()?->hasRole('SUPER_ADMIN') && $record->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                    ->modalDescription('Hanya periode pelaksanaan yang dikoreksi. Status approval dan nominal tetap. Jika LPJ asal sedang diproses, dasar anggaran LPJ asal dan tujuan berubah; status LPJ tetap.')
                    ->form([
                        Select::make('id_tgl_frekuensi')
                            ->label('Tanggal pelaksanaan yang benar')
                            ->options(fn () => DisplayJadwalPelaksanaan::getDropdownOptionsForEvent($this->getOwnerRecord()->getKey()))
                            ->required(),
                        Textarea::make('alasan')->label('Alasan koreksi')->required()->maxLength(1000),
                    ])
                    ->requiresConfirmation()
                    ->action(function ($record, array $data, $livewire, Action $action) {
                        $actor = auth()->user();
                        abort_unless($actor && $actor->hasRole('SUPER_ADMIN'), 403);
                        try {
                            \App\Services\Budget\KoreksiTanggalPencairan::jalankan($actor, (int) $this->getOwnerRecord()->getKey(), (int) $record->getKey(), (int) $data['id_tgl_frekuensi'], $data['alasan']);
                        } catch (\Illuminate\Validation\ValidationException $exception) {
                            $messages = $exception->errors();
                            Notification::make()->title('Tanggal pelaksanaan belum dapat dikoreksi')
                                ->body($exception->validator->errors()->first())->danger()->send();
                            $prefix = 'mountedActions.'.$action->getNestingIndex().'.data.';
                            $fieldErrors = [];
                            foreach ($messages as $field => $errors) {
                                $fieldErrors[$prefix.$field] = $errors;
                            }
                            throw \Illuminate\Validation\ValidationException::withMessages($fieldErrors);
                        }
                        $livewire->dispatch('refreshPencairan');
                        Notification::make()->title('Tanggal pelaksanaan berhasil dikoreksi')->success()->send();
                    }),
                DeleteAction::make()
                    ->visible(fn($record) => $record?->status_approval?->isCanEdit() ?? false)
                    ->after(fn($livewire) => $livewire->dispatch('refreshPencairan')),
                Action::make('submit')
                    ->label('Submit')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Submit Pengajuan Anggaran')
                    ->modalDescription('Setelah disubmit, data ini tidak dapat diubah lagi. Apakah Anda yakin?')
                    ->hidden(fn() => $this->isReadOnly())
                    ->visible(fn($record) => $record?->status_approval?->isCanEdit() ?? false)
                    ->disabled(function ($record) {
                        if (! $record) {
                            return true;
                        }

                        if (PencairanLpjLockService::isPencairanLocked($record)) {
                            return true;
                        }
                        $batasHari = StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($record);
                        return $this->getWorkingDaysCountForRecord($record) < $batasHari;
                    })
                    ->tooltip(function ($record) {
                        if (! $record) {
                            return null;
                        }

                        if (PencairanLpjLockService::isPencairanLocked($record)) {
                            return 'Pengajuan tidak dapat disubmit karena LPJ untuk periode pelaksanaan ini telah disubmit.';
                        }
                        $batasHari = StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($record);
                        if ($this->getWorkingDaysCountForRecord($record) < $batasHari) {
                            return "Tanggal kebutuhan paling cepat {$batasHari} hari kerja dari hari ini";
                        }
                        return null;
                    })
                    ->action(function ($record, $livewire) {
                        if (PencairanLpjLockService::isPencairanLocked($record)) {
                            Notification::make()
                                ->title('Pengajuan Ditolak')
                                ->body('Pengajuan pencairan tidak dapat disubmit karena LPJ untuk periode pelaksanaan ini telah disubmit.')
                                ->danger()
                                ->send();
                            return;
                        }

                        if ($budgetError = $this->validateBudgetAvailabilityBeforeSubmit($record)) {
                            Notification::make()
                                ->title('Sisa Budget Tidak Mencukupi')
                                ->body($budgetError)
                                ->danger()
                                ->send();
                            return;
                        }

                        $batasHari = StatusApprovalPencairanAnggaran::getBatasWaktuSubmit($record);
                        if ($this->getWorkingDaysCountForRecord($record) < $batasHari) {
                            Notification::make()
                                ->title('Batas Waktu Pengajuan Belum Terpenuhi')
                                ->body("Tanggal kebutuhan pengajuan ini paling cepat {$batasHari} hari kerja dari hari ini.")
                                ->danger()
                                ->send();
                            return;
                        }

                        $record->offsetUnset('_workingDaysCount');
                        $record->update([
                            'submitted_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
                        ]);
                        $livewire->dispatch('refreshPencairan');
                        Notification::make()
                            ->title('Pengajuan Berhasil Disubmit')
                            ->success()
                            ->send();
                    }),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record && auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) && $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->action(function ($record, $livewire) {
                        if (PencairanLpjLockService::isPencairanLocked($record)) {
                            PencairanLpjLockService::rejectPencairanBecauseLpjSubmitted($record, auth()->id());
                            $livewire->dispatch('refreshPencairan');
                            Notification::make()
                                ->title('Approval Ditolak')
                                ->body('Pengajuan pencairan otomatis ditolak karena LPJ untuk periode pelaksanaan ini telah disubmit.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $record->update([
                            'approved_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                        ]);
                        $livewire->dispatch('refreshPencairan');
                        Notification::make()
                            ->title('Pengajuan Berhasil Diapprove')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record && auth()->user()?->hasRole('KEUANGAN') && $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->form([
                        Textarea::make('catatan')
                            ->label('Alasan Reject')
                            ->required(),
                    ])
                    ->action(function ($record, array $data, $livewire) {
                        $record->update([
                            'rejected_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
                        ]);

                        $record->catatanPengajuanPencairanAnggaran()->create([
                            'catatan' => $data['catatan'],
                            'created_by' => auth()->id(),
                        ]);

                        $livewire->dispatch('refreshPencairan');
                        Notification::make()
                            ->title('Pengajuan Telah Direject')
                            ->danger()
                            ->send();
                    }),
            ]);
    }

    private function validateBudgetAvailabilityBeforeSubmit($record): ?string
    {
        SisaBudgetHelper::clearRuntimeCache();

        $rincians = $record->rincianItemPencairanAnggaran()
            ->with('anggaranProgramKerja.itemAnggaran')
            ->get();

        $requestedPerAnggaran = [];
        $namesPerAnggaran = [];
        $firstRincianIdPerAnggaran = [];

        foreach ($rincians as $rincian) {
            $anggaranId = (int) $rincian->id_anggaran;
            if ($anggaranId <= 0) {
                continue;
            }

            $requestedPerAnggaran[$anggaranId] = ($requestedPerAnggaran[$anggaranId] ?? 0.0) + (float) $rincian->jumlah_pengajuan;
            $firstRincianIdPerAnggaran[$anggaranId] ??= (int) $rincian->id;
            $namesPerAnggaran[$anggaranId] ??= $rincian->anggaranProgramKerja?->itemAnggaran?->nama_item_anggaran
                ?? "Anggaran #{$anggaranId}";
        }

        foreach ($requestedPerAnggaran as $anggaranId => $totalRequested) {
            // Kecualikan seluruh rincian milik pengajuan yang sedang disubmit agar validasi akurat
            $otherRincianIds = $rincians->where('id_anggaran', $anggaranId)->pluck('id')->all();
            $sisa = SisaBudgetHelper::getSisaBudgetUmum($firstRincianIdPerAnggaran[$anggaranId], $anggaranId);

            if ($record->status_approval !== StatusApprovalPencairanAnggaran::DIREJECT_FINANCE && count($otherRincianIds) > 1) {
                $extraSamePengajuan = (float) $rincians->where('id_anggaran', $anggaranId)
                    ->where('id', '!=', $firstRincianIdPerAnggaran[$anggaranId])
                    ->sum('jumlah_pengajuan');
                $sisa += $extraSamePengajuan;
            }

            if ($totalRequested > $sisa) {
                $itemName = $namesPerAnggaran[$anggaranId];
                $reqFmt = number_format($totalRequested, 0, ',', '.');
                $sisaFmt = number_format($sisa, 0, ',', '.');

                return "Item \"{$itemName}\" membutuhkan Rp {$reqFmt}, namun sisa budget yang tersedia hanya Rp {$sisaFmt} (kemungkinan sudah diajukan di pengajuan lain atau Laporan Honor). Silakan edit atau hapus pengajuan ini.";
            }
        }

        return null;
    }

    private function getWorkingDaysCountForRecord($record): int
    {
        if ($record->offsetExists('_workingDaysCount')) {
            $record->offsetUnset('_workingDaysCount');
        }

        if (isset($record->_workingDaysCount)) {
            return $record->_workingDaysCount;
        }

        $count = $this->getWorkingDaysCount(now(), Carbon::parse($record->tanggal_dibutuhkan));

        if ($record instanceof PengajuanPencairanAnggaran || property_exists($record, '_workingDaysCount')) {
            $record->_workingDaysCount = $count;
        }

        return $count;
    }

    private function getWorkingDaysCount(Carbon $from, Carbon $to): int
    {
        $holidayDates = Cache::get('holiday_dates_array', []);
        $workingDaysCount = 0;
        $tempDate = $from->copy()->startOfDay();
        $endDate = $to->copy()->startOfDay();

        while ($tempDate->lt($endDate)) {
            $tempDate->addDay();
            if (!$tempDate->isWeekend() && !in_array($tempDate->format('Y-m-d'), $holidayDates)) {
                $workingDaysCount++;
            }
        }

        return $workingDaysCount;
    }
}
