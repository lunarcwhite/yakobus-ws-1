<?php

namespace App\Filament\Pages\Anggaran;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\PengajuanPencairanAnggaran;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use App\Filament\Filters\BulanSelectFilter;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use UnitEnum;

class TransferPengajuan extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.anggaran.transfer-pengajuan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PaperAirplane;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Pengajuan';

    protected static ?int $navigationSort = 4;

    protected static ?string $pluralModelName = 'Transfer Pengajuan';

    protected static ?string $navigationLabel = 'Transfer Pengajuan';

    public static function getNavigationBadge(): ?string
    {
        return PengajuanPencairanAnggaran::where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->whereIn('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', ['Transfer PIC', 'Transfer Langsung'])
            ->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total pengajuan transfer yang diapprove';
    }

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
        ];
    }

    public function table(Table $table): Table
    {
        $query = PengajuanPencairanAnggaran::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalPelaksanaanKegiatan.employee',
            'tanggalFrekuensiPelaksanaanProject',
            'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
            'ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer'

        ])
            ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->whereIn('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', ['Transfer PIC', 'Transfer Langsung']);


        return $table
            ->query($query)
            ->groups([
                Group::make('tanggal_dibutuhkan')
                    ->label('Tanggal dibutuhkan')
                    ->collapsible(),
                Group::make('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer.bank_sumber')
                    ->label('Bank sumber')
                    ->collapsible(),
            ])
            ->defaultGroup('tanggal_dibutuhkan')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->alignCenter()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Nama project')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama event')
                    ->description(function ($record) {
                        return $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? null;
                    })
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC')
                    ->alignStart()
                    ->sortable(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->alignCenter()
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                    ->label('Info Transfer')
                    ->alignCenter()
                    ->formatStateUsing(function ($state, $record) {
                        $transfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
                        if (!$transfer) {
                            return $state ?? 'Cash';
                        }
                        $noRekening = $transfer->no_rekening;
                        if (is_numeric($noRekening) && stripos((string) $noRekening, 'e') !== false) {
                            $noRekening = sprintf('%.0f', (float) $noRekening);
                        }
                        $bank = $transfer->nama_bank ?: $state;
                        if ($bank && $noRekening) {
                            return "{$bank} - {$noRekening}";
                        }
                        return $bank ?: ($noRekening ?: 'Cash');
                    })
                    ->description(function ($record) {
                        $transfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
                        if (!$transfer) {
                            return null;
                        }
                        $atasNama = trim((string) ($transfer->atas_nama ?? ''));
                        if ($atasNama === '') {
                            return null;
                        }
                        return (stripos($atasNama, 'a.n') === 0 || stripos($atasNama, 'an.') === 0)
                            ? $atasNama
                            : "a.n. {$atasNama}";
                    })
                    ->default('Cash'),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer.bank_sumber')
                    ->alignCenter()
                    ->label('Bank sumber')
                    ->placeholder('-'),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer.tanggal_pembayaran')
                    ->alignCenter()
                    ->date('d M Y')
                    ->label('Tanggal pembayaran')
                    ->placeholder('-'),
                TextColumn::make('rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->alignStart()
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('Budget item'),
                TextColumn::make('keterangan_kebutuhan_anggaran')
                    ->multiLineFormat()
                    ->label('Keterangan kebutuhan budget'),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization',
                    'tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja',
                    'tanggalPelaksanaanKegiatan.nama_kegiatan',
                    'tanggalPelaksanaanKegiatan.employee.nama',
                    'ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank',
                    'keterangan_kebutuhan_anggaran',
                ],
                optionalColumns: [
                    'tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran',
                    'keterangan_kebutuhan_anggaran',
                ],
            ))
            ->filters([
                OrganizationSelectFilter::make('organization')
                    ->forRelationship('tanggalPelaksanaanKegiatan.programKerja'),
                BulanSelectFilter::make('bulan')
                    ->dateColumn('pengajuan_pencairan_anggarans.tanggal_dibutuhkan'),
                SelectFilter::make('bank_sumber')
                    ->label('Bank Sumber')
                    ->options([
                        'BCA' => 'BCA',
                        'CIMB' => 'CIMB',
                        'Mandiri' => 'Mandiri',
                        'Permata' => 'Permata',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereHas('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer', function (Builder $q) use ($data) {
                                $q->where('bank_sumber', $data['value']);
                            });
                        }
                    }),
            ])
            ->recordActions([
                Action::make('lihat_invoice')
                    ->label('Lihat Invoice')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(function ($record) {
                        return $record->jenis_pencairan_anggaran === 'Transfer Langsung'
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
                Action::make('cetak')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn(PengajuanPencairanAnggaran $record) => route('cetak.transfer-pengajuan', $record))
                    ->openUrlInNewTab(),
                Action::make('pembayaran')
                    ->label('Update bank sumber')
                    ->icon('heroicon-o-check-circle')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(auth()->user()->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                    ->mountUsing(function ($form, PengajuanPencairanAnggaran $record) {
                        $record->refresh();
                        $existingData = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->pengajuanAnggaranTransfer;

                        $form->fill([
                            'bank_sumber' => $existingData?->bank_sumber ?? null,
                            'tanggal_pembayaran' => $existingData?->tanggal_pembayaran ?? now(),
                        ]);
                    })
                    ->schema(function () {
                        return [
                            Select::make('bank_sumber')
                                ->label('Bank Sumber')
                                ->options([
                                    'BCA' => 'BCA',
                                    'CIMB' => 'CIMB',
                                    'Mandiri' => 'Mandiri',
                                    'Permata' => 'Permata',
                                ])
                                ->required(),
                            DatePicker::make('tanggal_pembayaran')
                                ->label('Tanggal Pembayaran')
                                ->default(now())
                                ->displayFormat('d M Y')
                                ->native(false)
                                ->required(),
                            // FileUpload::make('bukti_transfer')
                            //     ->label('Bukti Transfer')
                            //     ->directory('bukti-transfer')
                            //     ->image(),
                        ];
                    })
                    ->action(function ($record, array $data) {

                        $transferInfo = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;

                        if ($transferInfo) {
                            $transferInfo->pengajuanAnggaranTransfer()->updateOrCreate(
                                ['id_transfer_pencairan_anggaran' => $transferInfo->id],
                                [
                                    'bank_sumber' => $data['bank_sumber'],
                                    'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                                    'bukti_transfer' => $data['bukti_transfer'] ?? null,
                                ]
                            );
                        }

                        Notification::make()
                            ->title('Bank sumber berhasil diperbarui')
                            ->success()
                            ->send();
                    }),
            ])
            ->striped()
            ->defaultSort('tanggal_dibutuhkan', 'asc');
    }
}
