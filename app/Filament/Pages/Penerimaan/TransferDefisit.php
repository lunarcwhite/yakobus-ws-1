<?php

namespace App\Filament\Pages\Penerimaan;

use App\Enums\JenisPengembalian;
use App\Models\Defisit;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class TransferDefisit extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.penerimaan.transfer-defisit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PaperAirplane;

    protected static string|UnitEnum|null $navigationGroup = 'Pengeluaran Budget';

    protected static ?int $navigationSort = 3;


    protected static ?string $pluralModelName = 'Transfer Defisit';

    protected static ?string $navigationLabel = 'Transfer Defisit';

    public static function getNavigationBadge(): ?string
    {
        return QueryUtils::applyAccessControl(
            Defisit::query(),
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'
        )
            ->where('jenis_pembayaran', JenisPengembalian::TRANSFER)
            ->whereHas('transferDefisit')
            ->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total defisit transfer';
    }

    public function table(Table $table): Table
    {
        $query = QueryUtils::applyAccessControl(
            Defisit::query(),
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'
        )
            ->with([
                'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
                'transferDefisit',
            ])
            ->where('jenis_pembayaran', JenisPengembalian::TRANSFER);

        return $table
            ->query($query)
            ->groups([
                Group::make('tanggal_pembayaran')
                    ->label('Tanggal Pembayaran')
                    ->collapsible(),
                Group::make('transferDefisit.rekening_tujuan')
                    ->label('Rekening')
                    ->collapsible(),
            ])
            ->defaultGroup('tanggal_pembayaran')
            ->columns([
                TextColumn::make('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->alignCenter()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->description(fn($record) => $record->tanggalFrekuensiPelaksanaanProject?->nama_sub_kegiatan ?? null)
                    ->searchable()
                    ->sortable(),
                TextInputColumn::make('tanggal_pembayaran')
                    ->label('Tgl Pembayaran')
                    ->alignCenter()
                    ->type('date')
                    ->sortable(),
                TextColumn::make('jumlah_defisit')
                    ->label('Jumlah')
                    ->alignEnd()
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('transferDefisit.nama_bank')
                    ->label('Informasi Transfer')
                    ->alignCenter()
                    ->description(function ($record) {
                        $transfer = $record->transferDefisit;
                        if (!$transfer) return null;
                        return "{$transfer->rekening_tujuan} - {$transfer->atas_nama}";
                    })
                    ->placeholder('-'),
                TextColumn::make('transferDefisit.tanggal_transfer')
                    ->label('Tgl Transfer')
                    ->alignCenter()
                    ->date('d M Y')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('organization')
                    ->label('Unit')
                    ->relationship('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization', 'nama_organization')
                    ->preload(),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options([
                        '01' => 'Januari',
                        '02' => 'Februari',
                        '03' => 'Maret',
                        '04' => 'April',
                        '05' => 'Mei',
                        '06' => 'Juni',
                        '07' => 'Juli',
                        '08' => 'Agustus',
                        '09' => 'September',
                        '10' => 'Oktober',
                        '11' => 'November',
                        '12' => 'Desember',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereMonth('tanggal_pembayaran', $data['value']);
                        }
                    }),
            ])
            ->recordActions([
                Action::make('lihat_bukti')
                    ->label('Lihat Bukti')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(fn($record) => $record->transferDefisit?->bukti_transfer)
                    ->modalHeading('Bukti Transfer')
                    ->modalContent(function ($record): View {
                        $file = $record->transferDefisit->bukti_transfer;
                        $url = $file ? Storage::url($file) : null;
                        return view('filament.components.attachment-preview', [
                            'url' => $url,
                            'title' => 'Bukti Transfer',
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Tutup'))
                    ->modalFooterActions([
                        Action::make('download_bukti')
                            ->label('Download')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->transferDefisit->bukti_transfer);

                                if (!file_exists($path)) {
                                    Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()->download($path);
                            }),
                    ]),
                Action::make('cetak')
                    ->label('Cetak Kwitansi')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn($record) => route('cetak.defisit', $record))
                    ->openUrlInNewTab(),
                Action::make('update_detail')
                    ->label('Update Detail')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->mountUsing(function ($form, Defisit $record) {
                        $record->refresh();
                        $existingData = $record->transferDefisit;

                        $form->fill([
                            'nama_bank' => $existingData?->nama_bank ?? null,
                            'atas_nama' => $existingData?->atas_nama ?? null,
                            'rekening_tujuan' => $existingData?->rekening_tujuan ?? null,
                            'tanggal_transfer' => $existingData?->tanggal_transfer ?? now(),
                            'bukti_transfer' => $existingData?->bukti_transfer ?? null,
                        ]);
                    })
                    ->schema([
                        Select::make('nama_bank')
                            ->label('Nama Bank')
                            ->options([
                                'BCA' => 'BCA',
                                'CIMB' => 'CIMB',
                                'Mandiri' => 'Mandiri',
                                'Permata' => 'Permata',
                            ])
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('atas_nama')
                            ->label('Atas Nama')
                            ->placeholder('Masukkan nama pemilik rekening')
                            ->required(),
                        TextInput::make('rekening_tujuan')
                            ->label('Rekening Tujuan')
                            ->placeholder('Masukkan nomor rekening tujuan')
                            ->required(),
                        DatePicker::make('tanggal_transfer')
                            ->label('Tanggal Transfer')
                            ->default(now())
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->required(),
                        FileUpload::make('bukti_transfer')
                            ->label('Upload Bukti Transfer')
                            ->directory('bukti-transfer-defisit')
                            ->disk('public')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->transferDefisit()->updateOrCreate(
                            ['id_defisit' => $record->id],
                            [
                                'nama_bank' => $data['nama_bank'],
                                'atas_nama' => $data['atas_nama'],
                                'rekening_tujuan' => $data['rekening_tujuan'],
                                'tanggal_transfer' => $data['tanggal_transfer'],
                                'bukti_transfer' => $data['bukti_transfer'],
                            ]
                        );

                        Notification::make()
                            ->title('Detail transfer berhasil diperbarui')
                            ->success()
                            ->send();
                    }),
            ])
            ->striped()
            ->defaultSort('tanggal_pembayaran', 'asc');
    }
}
