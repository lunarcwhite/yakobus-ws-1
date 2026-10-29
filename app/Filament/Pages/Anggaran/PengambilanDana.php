<?php

namespace App\Filament\Pages\Anggaran;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TransferCashIn;
use App\Utils\Budget\LpjBudgetHelper;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use App\Filament\Filters\BulanSelectFilter;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use UnitEnum;
use Filament\Schemas\Components\Tabs\Tab;

class PengambilanDana extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = 'Belum Diambil / Diambil Sebagian';

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Pengambilan Dana';

    protected static ?string $title = 'Pengambilan Dana';

    protected static string|UnitEnum|null $navigationGroup = 'Approval Pengajuan';

    protected string $view = 'filament.pages.anggaran.pengambilan-dana';

    protected static ?int $navigationSort = 3;

    protected static ?string $pluralModelName = 'Pengambilan Dana';

    public function getTabs(): array
    {
        // sisa = total_pencairan − Σ diambil PIC − Σ CashIn pengembalian pencairan
        $diambilSql = '(SELECT COALESCE(SUM(jumlah_anggaran_yang_diambil), 0) FROM pengajuan_anggaran_diambil WHERE pengajuan_anggaran_diambil.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id)';
        $returnedSql = "(SELECT COALESCE(SUM(jumlah_yang_dikembalikan), 0) FROM cash_ins WHERE cash_ins.sumber_pengembalian = 'pencairan' AND (cash_ins.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id OR (cash_ins.id_pengajuan_pencairan_anggaran IS NULL AND cash_ins.id_tanggal_frekuensi_pelaksanaan_project = pengajuan_pencairan_anggarans.id_tgl_frekuensi)))";
        $sisaSql = "pengajuan_pencairan_anggarans.total_pencairan - ({$diambilSql} + {$returnedSql})";

        return [
            'Belum Diambil / Diambil Sebagian' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(
                    PengajuanPencairanAnggaran::query()
                        ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
                        ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                        ->whereRaw("{$sisaSql} > 0")
                        ->count()
                ),
            'Diambil Semua' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(
                    PengajuanPencairanAnggaran::query()
                        ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
                        ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                        ->whereRaw("{$sisaSql} <= 0")
                        ->count()
                ),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
        ];
    }

    public function table(Table $table): Table
    {
        $query = PengajuanPencairanAnggaran::query()
            ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
            ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);

        $diambilSql = '(SELECT COALESCE(SUM(jumlah_anggaran_yang_diambil), 0) FROM pengajuan_anggaran_diambil WHERE pengajuan_anggaran_diambil.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id)';
        $returnedSql = "(SELECT COALESCE(SUM(jumlah_yang_dikembalikan), 0) FROM cash_ins WHERE cash_ins.sumber_pengembalian = 'pencairan' AND (cash_ins.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id OR (cash_ins.id_pengajuan_pencairan_anggaran IS NULL AND cash_ins.id_tanggal_frekuensi_pelaksanaan_project = pengajuan_pencairan_anggarans.id_tgl_frekuensi)))";
        $sisaSql = "pengajuan_pencairan_anggarans.total_pencairan - ({$diambilSql} + {$returnedSql})";

        match ($this->activeTab) {
            'Belum Diambil / Diambil Sebagian' => $query->whereRaw("{$sisaSql} > 0"),
            'Diambil Semua' => $query->whereRaw("{$sisaSql} <= 0"),
            default => null,
        };

        return $table
            ->query($query)
            ->modifyQueryUsing(function (Builder $query) {
                $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalPelaksanaanKegiatan.employee',
                    'tanggalFrekuensiPelaksanaanProject',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran'
                ])->withSum('pengajuanAnggaranDiambil', 'jumlah_anggaran_yang_diambil')
                    ->withSum('pengembalianCashIns', 'jumlah_yang_dikembalikan');
            })
            ->columns([
                TextColumn::make('tanggal_dibutuhkan')
                    ->label('Tgl Dibutuhkan')
                    ->date('d F Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/Division')
                    ->searchable()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Project / Event')
                    ->searchable()
                    ->description(function ($record) {
                        $project = $record->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja ?? '';
                        $event = $record->tanggalPelaksanaanKegiatan->nama_sub_kegiatan ?? null;
                        return $event ? "Project : {$project} ({$event})" : ($project ? "Project : {$project}" : null);
                    })
                    ->sortable(),
                TextColumn::make('rincianItemPencairanAnggaran')
                    ->label('Uraian Kategori')
                    ->state(function ($record) {
                        $uraianItems = [];
                        if ($record->rincianItemPencairanAnggaran) {
                            foreach ($record->rincianItemPencairanAnggaran as $rincian) {
                                $katName = $rincian->anggaranProgramKerja->itemAnggaran->kategoriItemAnggaran->nama_kategori_item_anggaran ?? '';
                                $ket = $rincian->keterangan ?? '';
                                if ($katName) {
                                    $uraianItems[] = $ket ? "{$katName} ({$ket})" : $katName;
                                }
                            }
                        }
                        return count($uraianItems) > 0 ? implode(', ', $uraianItems) : '-';
                    })
                    ->wrap()
                    ->limit(100),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Diperlukan')
                    ->sortable(),
                TextColumn::make('pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil')
                    ->label('Diambil')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->placeholder('Rp 0')
                    ->sortable(),
                TextColumn::make('pengembalian_cash_ins_sum_jumlah_yang_dikembalikan')
                    ->label('Dikembalikan')
                    ->state(function ($record) {
                        $returned = (float) ($record->pengembalian_cash_ins_sum_jumlah_yang_dikembalikan ?? 0);
                        if ($record->id_tgl_frekuensi) {
                            $returned += (float) \App\Models\CashIn::withoutGlobalScopes()
                                ->where('id_tanggal_frekuensi_pelaksanaan_project', $record->id_tgl_frekuensi)
                                ->where('sumber_pengembalian', LpjBudgetHelper::SUMBER_PENCAIRAN)
                                ->whereNull('id_pengajuan_pencairan_anggaran')
                                ->sum('jumlah_yang_dikembalikan');
                        }
                        return $returned;
                    })
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->placeholder('Rp 0')
                    ->sortable(),
                TextColumn::make('sisa_anggaran')
                    ->label('Sisa')
                    ->state(function ($record) {
                        $taken = (float) ($record->pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil ?? 0);
                        $returned = (float) ($record->pengembalian_cash_ins_sum_jumlah_yang_dikembalikan ?? 0);
                        if ($record->id_tgl_frekuensi) {
                            $returned += (float) \App\Models\CashIn::withoutGlobalScopes()
                                ->where('id_tanggal_frekuensi_pelaksanaan_project', $record->id_tgl_frekuensi)
                                ->where('sumber_pengembalian', LpjBudgetHelper::SUMBER_PENCAIRAN)
                                ->whereNull('id_pengajuan_pencairan_anggaran')
                                ->sum('jumlah_yang_dikembalikan');
                        }
                        return $record->total_pencairan - $taken - $returned;
                    })
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->color(fn($state) => $state > 0 ? 'warning' : 'success')
                    ->sortable(),
                TextColumn::make('status_pengambilan')
                    ->label('Status')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->state(function ($record) {
                        $taken = (float) ($record->pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil ?? 0);
                        $returned = (float) ($record->pengembalian_cash_ins_sum_jumlah_yang_dikembalikan ?? 0);
                        if ($record->id_tgl_frekuensi) {
                            $returned += (float) \App\Models\CashIn::withoutGlobalScopes()
                                ->where('id_tanggal_frekuensi_pelaksanaan_project', $record->id_tgl_frekuensi)
                                ->where('sumber_pengembalian', LpjBudgetHelper::SUMBER_PENCAIRAN)
                                ->whereNull('id_pengajuan_pencairan_anggaran')
                                ->sum('jumlah_yang_dikembalikan');
                        }
                        $sisa = $record->total_pencairan - $taken - $returned;
                        if ($taken == 0 && $returned == 0) {
                            return 'Belum Diambil';
                        }
                        if ($sisa > 0) {
                            return 'Diambil Sebagian';
                        }
                        return 'Lunas / Selesai';
                    })
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'Belum Diambil' => 'danger',
                        'Diambil Sebagian' => 'warning',
                        'Lunas / Selesai' => 'success',
                        default => 'gray',
                    }),
            ])
            ->tap(fn(Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan'],
                optionalColumns: ['rincianItemPencairanAnggaran'],
            ))
            ->filters([
                SelectFilter::make('id_group_cek')
                    ->relationship('groupCek', 'no_cek')
                    ->label('Nomor Cek'),
                OrganizationSelectFilter::make('organization')
                    ->forRelationship('tanggalPelaksanaanKegiatan.programKerja'),
                BulanSelectFilter::make('bulan')
                    ->dateColumn('tanggal_dibutuhkan'),
            ])
            ->groups([
                Group::make('groupCek.no_cek')
                    ->label('Nomor Cek'),
            ])
            ->defaultGroup('groupCek.no_cek')
            ->defaultSort('tanggal_dibutuhkan', 'asc')
            ->recordActions([
                Action::make('pengambilanDana')
                    ->label('Pengambilan Dana')
                    ->icon('heroicon-o-banknotes')
                    ->color('info')
                    ->url(fn(PengajuanPencairanAnggaran $record) => PengajuanPencairanAnggaranResource::getUrl('view', ['record' => $record])),
                Action::make('cashIn')
                    ->label('Cash In')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->modalWidth('2xl')
                    ->visible(function (PengajuanPencairanAnggaran $record) {
                        if (!auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN'])) {
                            return false;
                        }
                        return LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($record) > 0;
                    })
                    ->schema(function (PengajuanPencairanAnggaran $record) {
                        $sisa = LpjBudgetHelper::calculateSisaPencairanBelumDiambilPerPencairan($record);

                        return [
                            Placeholder::make('sisa_info')
                                ->label('Sisa yang bisa dikembalikan')
                                ->content(new HtmlString(
                                    "<strong>Rp " . number_format(max(0.0, $sisa), 0, ',', '.') . "</strong>"
                                )),
                            Select::make('jenis_pengembalian')
                                ->label('Jenis Pengembalian')
                                ->options(JenisPengembalian::class)
                                ->default(JenisPengembalian::CASH)
                                ->live()
                                ->required(),
                            DatePicker::make('tanggal_pengembalian')
                                ->label('Tanggal Pengembalian')
                                ->default(now())
                                ->displayFormat('d M Y')
                                ->native(false)
                                ->required(),
                            Select::make('nama_bank')
                                ->label('Nama Bank')
                                ->options(['BCA' => 'BCA', 'CIMB' => 'CIMB', 'Mandiri' => 'Mandiri', 'Permata' => 'Permata'])
                                ->visible(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian')))
                                ->required(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian'))),
                            TextInput::make('atas_nama')
                                ->label('Atas Nama')
                                ->visible(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian')))
                                ->required(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian'))),
                            TextInput::make('rekening_tujuan')
                                ->label('Rekening Tujuan')
                                ->visible(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian')))
                                ->required(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian'))),
                            DatePicker::make('tanggal_transfer')
                                ->label('Tanggal Transfer')
                                ->default(now())
                                ->displayFormat('d M Y')
                                ->native(false)
                                ->visible(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian')))
                                ->required(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian'))),
                            FileUpload::make('bukti_transfer')
                                ->label('Bukti Transfer')
                                ->disk('public')
                                ->directory('bukti-transfer-cash-in')
                                ->visible(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian')))
                                ->required(fn(Get $get) => isTransferPengembalian($get('jenis_pengembalian'))),
                        ];
                    })
                    ->action(function (PengajuanPencairanAnggaran $record, array $data) {
                        $cashIn = DB::transaction(function () use ($record, $data) {
                            $cashIn = LpjBudgetHelper::processPencairanCashIn($record, $data);

                            if (!$cashIn) {
                                return null;
                            }

                            if (isTransferPengembalian($data['jenis_pengembalian'])) {
                                TransferCashIn::create([
                                    'id_cash_in' => $cashIn->id,
                                    'nama_bank' => $data['nama_bank'] ?? null,
                                    'atas_nama' => $data['atas_nama'] ?? null,
                                    'rekening_tujuan' => $data['rekening_tujuan'] ?? null,
                                    'tanggal_transfer' => $data['tanggal_transfer'] ?? null,
                                    'bukti_transfer' => $data['bukti_transfer'] ?? null,
                                ]);
                            }

                            return $cashIn;
                        });

                        if (!$cashIn) {
                            Notification::make()
                                ->title('Tidak ada sisa')
                                ->body('Sisa pencairan untuk pengajuan ini sudah 0 atau sudah dikembalikan.')
                                ->warning()
                                ->send();
                            return;
                        }

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Cash In pengembalian sisa pencairan berhasil dibuat.')
                            ->success()
                            ->send();
                    }),
            ])
            ->striped();
    }
}

/**
 * Cek apakah state jenis_pengembalian (bisa enum, int, atau string) = TRANSFER.
 * Filament Select::options(Enum::class) mengembalikan instance enum, bukan scalar,
 * jadi (int) cast langsung lempar ErrorException. Normalisasi via ->value bila enum.
 */
function isTransferPengembalian(mixed $state): bool
{
    if ($state instanceof JenisPengembalian) {
        return $state === JenisPengembalian::TRANSFER;
    }
    return (int) $state === JenisPengembalian::TRANSFER->value;
}
