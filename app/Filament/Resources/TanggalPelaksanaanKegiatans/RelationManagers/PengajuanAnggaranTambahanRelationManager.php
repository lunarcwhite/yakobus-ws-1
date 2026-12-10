<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Models\ItemAnggaran;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Services\Budget\PencairanLpjLockService;
use App\Utils\Budget\AnggaranTambahanHelper;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;

class PengajuanAnggaranTambahanRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajuanAnggaranTambahan';

    protected static ?string $title = 'Anggaran Tambahan (Luar Proposal)';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        return $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'EXECUTIVE_DIRECTOR']);
    }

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

        $isManajemen = $user->hasRole(['MANAJEMEN', 'KEPALA_UNIT']);
        $prokerOrgId = $this->ownerRecord?->programKerja?->id_organization;
        $isSameOrganization = $prokerOrgId && in_array($prokerOrgId, $userOrgIds);

        $isSuperAdmin = $user->hasRole('SUPER_ADMIN');

        $canEdit = ($isPic && $isPicForThisEvent) || ($isManajemen && $isSameOrganization) || $isSuperAdmin;

        return !$canEdit;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Informasi Target & Kebutuhan')
                    ->schema([
                        Select::make('id_tgl_frekuensi')
                            ->label('Tanggal Pelaksanaan')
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
                            ->helperText('Pilih periode/tanggal pelaksanaan target pengajuan anggaran tambahan ini. Periode yang LPJ-nya sudah disubmit tidak dapat dipilih.')
                            ->default(fn() => PencairanLpjLockService::getDefaultUnlockedFrequencyId($this->ownerRecord?->id)),
                        DatePicker::make('tanggal_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->helperText('Batas waktu: Cash minimal 3 hari kerja (≤ Rp 1jt) / 7 hari kerja (> Rp 1jt), dan Transfer minimal 1 hari kerja.')
                            ->required(),
                        Textarea::make('keterangan_kebutuhan')
                            ->label('Alasan & Kebutuhan Anggaran Tambahan')
                            ->helperText('Jelaskan alasan kebutuhan anggaran tambahan di luar alokasi proposal awal.')
                            ->rows(3)
                            ->required(),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Repeater::make('rincianItems')
                    ->relationship('rincianItems')
                    ->collapsible()
                    ->default([])
                    ->itemLabel(function (array $state): ?string {
                        $itemId = $state['id_item_anggaran'] ?? null;
                        if (!$itemId) {
                            return 'Item Anggaran Baru';
                        }
                        $item = ItemAnggaran::find($itemId);
                        $nama = $item?->nama_item_anggaran ?? 'N/A';
                        $nominal = isset($state['jumlah_pengajuan']) ? ' - Rp ' . number_format((float) str_replace(',', '', (string) $state['jumlah_pengajuan']), 0, ',', '.') : '';
                        return $nama . $nominal;
                    })
                    ->schema([
                        Select::make('id_item_anggaran')
                            ->label('Item Anggaran Master')
                            ->options(fn() => ItemAnggaran::orderBy('nama_item_anggaran')->pluck('nama_item_anggaran', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('jumlah_pengajuan')
                            ->label('Nominal Pengajuan')
                            ->moneyInput()
                            ->minValue(1)
                            ->required()
                            ->helperText('Nominal dana tambahan yang diajukan.'),
                        Textarea::make('keterangan')
                            ->label('Keterangan / Rincian')
                            ->rows(2),
                    ])
                    ->columns(3)
                    ->addActionLabel('Tambah Item Anggaran')
                    ->minItems(1)
                    ->columnSpanFull(),

                Section::make('Jenis Pembayaran')
                    ->schema([
                        Select::make('jenis_pencairan_anggaran')
                            ->label('Metode Pencairan')
                            ->options([
                                'Cash' => 'Cash',
                                'Transfer Langsung' => 'Transfer',
                            ])
                            ->default('Cash')
                            ->live()
                            ->afterStateUpdated(function ($state, $record) {
                                if ($state === 'Cash' && $record) {
                                    $record->transferInfo()->delete();
                                }
                            })
                            ->required(),
                        Fieldset::make('Informasi Transfer')
                            ->relationship('transferInfo')
                            ->visible(fn(Get $get) => in_array($get('jenis_pencairan_anggaran'), ['Transfer Langsung', 'Transfer PIC']))
                            ->schema([
                                TextInput::make('nama_bank')
                                    ->label('Nama Bank')
                                    ->required()
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                                    ->dehydrateStateUsing(fn(?string $state): ?string => $state ? strtoupper($state) : null),
                                TextInput::make('atas_nama')
                                    ->label('Atas Nama')
                                    ->required()
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                                    ->dehydrateStateUsing(fn(?string $state): ?string => $state ? strtoupper($state) : null),
                                TextInput::make('no_rekening')
                                    ->label('No Rekening')
                                    ->extraInputAttributes(['inputmode' => 'numeric'])
                                    ->required(),
                                FileUpload::make('invoice_pembayaran')
                                    ->label('Invoice / Dokumen Tagihan')
                                    ->directory('invoices-tambahan')
                                    ->disk('public')
                                    ->downloadable()
                                    ->acceptedFileTypes(['image/*', 'application/pdf'])
                                    ->columnSpanFull(),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Informasi Pengajuan')
                    ->schema([
                        TextEntry::make('tanggalFrekuensiPelaksanaanProject.tanggal_mulai')
                            ->label('Tanggal Pelaksanaan')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('tanggal_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('status_approval')
                            ->label('Status Approval')
                            ->badge(),
                        TextEntry::make('keterangan_kebutuhan')
                            ->label('Alasan Kebutuhan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                RepeatableEntry::make('rincianItems')
                    ->label('Rincian Item Anggaran')
                    ->schema([
                        TextEntry::make('itemAnggaran.nama_item_anggaran')
                            ->label('Item Anggaran')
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

                Fieldset::make('Informasi Pencairan')
                    ->schema([
                        TextEntry::make('jenis_pencairan_anggaran')
                            ->label('Metode Pencairan')
                            ->badge()
                            ->formatStateUsing(fn($state) => $state === 'Transfer Langsung' ? 'Transfer' : $state),
                        TextEntry::make('total_nominal')
                            ->label('Total Nominal')
                            ->money('IDR', locale: 'id')
                            ->color('primary'),
                        TextEntry::make('transferInfo.nama_bank')
                            ->label('Nama Bank')
                            ->placeholder('-')
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])),
                        TextEntry::make('transferInfo.atas_nama')
                            ->label('Atas Nama')
                            ->placeholder('-')
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])),
                        TextEntry::make('transferInfo.no_rekening')
                            ->label('No Rekening')
                            ->placeholder('-')
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Fieldset::make('Catatan Penolakan')
                    ->visible(fn($record) => !empty($record?->alasan_reject))
                    ->schema([
                        TextEntry::make('alasan_reject')
                            ->label('Alasan Reject')
                            ->color('danger')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                return $query->with([
                    'tanggalFrekuensiPelaksanaanProject',
                    'rincianItems.itemAnggaran',
                    'transferInfo',
                ]);
            })
            ->headerActions([
                CreateAction::make()
                    ->hidden(fn() => $this->isReadOnly())
                    ->after(function ($livewire, $record) {
                        $record->recalculateTotal();
                        $livewire->dispatch('refreshPencairan');
                    }),
            ])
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
                    ->label('Tanggal Dibutuhkan')
                    ->alignCenter()
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('keterangan_kebutuhan')
                    ->label('Alasan Kebutuhan')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->label('Jenis')
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(fn($state) => $state === 'Transfer Langsung' ? 'Transfer' : $state),
                TextColumn::make('transferInfo.nama_bank')
                    ->label('Informasi Transfer')
                    ->description(function ($record) {
                        $transfer = $record->transferInfo;
                        if (!$transfer) {
                            return null;
                        }
                        return new HtmlString("{$transfer->no_rekening} <br/> {$transfer->atas_nama}");
                    })
                    ->default('Cash'),
                TextColumn::make('rincianItems.itemAnggaran.nama_item_anggaran')
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('Item Master'),
                TextColumn::make('total_nominal')
                    ->money('IDR', locale: 'id')
                    ->label('Total Nominal')
                    ->alignRight(),
            ])
            ->tap(fn(Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'keterangan_kebutuhan',
                    'rincianItems.itemAnggaran.nama_item_anggaran',
                ],
            ))
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                Action::make('lihat_invoice')
                    ->label('Lihat Invoice')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(fn($record) => $record && in_array($record->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC']) && $record->transferInfo?->invoice_pembayaran)
                    ->modalHeading('Invoice Pembayaran')
                    ->modalContent(function ($record): View {
                        $invoice = $record->transferInfo?->invoice_pembayaran;
                        $url = $invoice ? Storage::url($invoice) : null;
                        return view('filament.components.attachment-preview', [
                            'url' => $url,
                            'title' => 'Invoice Pembayaran',
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Tutup')),
                EditAction::make()
                    ->visible(fn($record) => ($record?->status_approval?->isCanEdit() ?? false) && !$this->isReadOnly())
                    ->after(function ($livewire, $record) {
                        $record->recalculateTotal();
                        $livewire->dispatch('refreshPencairan');
                    }),
                DeleteAction::make()
                    ->visible(fn($record) => ($record?->status_approval?->isCanEdit() ?? false) && !$this->isReadOnly())
                    ->after(fn($livewire) => $livewire->dispatch('refreshPencairan')),
                Action::make('submit')
                    ->label('Submit ke KU')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Submit Pengajuan Anggaran Tambahan')
                    ->modalDescription('Pengajuan ini akan diteruskan ke Kepala Unit untuk ditinjau. Setelah disubmit, data tidak dapat diubah lagi.')
                    ->visible(fn($record) => ($record?->status_approval?->isCanEdit() ?? false) && !$this->isReadOnly())
                    ->disabled(function ($record) {
                        if (! $record) {
                            return true;
                        }

                        if (PencairanLpjLockService::isAnggaranTambahanLocked($record)) {
                            return true;
                        }
                        $check = AnggaranTambahanHelper::checkWorkingDaysSatisfied($record);
                        return !$check['satisfied'];
                    })
                    ->tooltip(function ($record) {
                        if (! $record) {
                            return null;
                        }

                        if (PencairanLpjLockService::isAnggaranTambahanLocked($record)) {
                            return 'Pengajuan tidak dapat disubmit karena LPJ untuk periode pelaksanaan ini telah disubmit.';
                        }
                        $check = AnggaranTambahanHelper::checkWorkingDaysSatisfied($record);
                        if (!$check['satisfied']) {
                            return "Tanggal kebutuhan paling cepat {$check['required']} hari kerja dari hari ini (saat ini {$check['actual']} hari kerja).";
                        }
                        return null;
                    })
                    ->action(function ($record, $livewire) {
                        try {
                            AnggaranTambahanHelper::submitToKepalaUnit($record);
                            $livewire->dispatch('refreshPencairan');
                            Notification::make()
                                ->title('Pengajuan Berhasil Disubmit')
                                ->body('Pengajuan anggaran tambahan telah diteruskan ke Kepala Unit.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal Melakukan Submit')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
