<?php

namespace App\Filament\Resources\Defisits\Schemas;

use App\Enums\JenisPengembalian;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Utils\Budget\EventTargetPickerHelper;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Database\Eloquent\Builder;

class DefisitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Defisit / Pembayaran')
                    ->schema([
                        Select::make('id_tanggal_frekuensi_pelaksanaan_project')
                            ->label('Pilih Event & Tanggal Target Pelaksanaan')
                            ->placeholder('Ketik nama unit, event, atau tanggal...')
                            ->relationship(
                                'tanggalFrekuensiPelaksanaanProject',
                                'nama_sub_kegiatan',
                                fn(Builder $query, ?string $search = null) => EventTargetPickerHelper::modifyEventQuery($query, $search, 'defisit')
                            )
                            ->getOptionLabelFromRecordUsing(fn($record) => EventTargetPickerHelper::formatOptionLabelForDefisit($record))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->columnSpanFull(),

                        Placeholder::make('ringkasan_event_target')
                            ->hiddenLabel()
                            ->content(fn(Get $get) => EventTargetPickerHelper::renderEventSummaryCard($get('id_tanggal_frekuensi_pelaksanaan_project'), 'defisit'))
                            ->visible(fn(Get $get) => filled($get('id_tanggal_frekuensi_pelaksanaan_project')))
                            ->columnSpanFull(),

                        DatePicker::make('tanggal_pembayaran')
                            ->label('Tanggal Pembayaran')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->default(now())
                            ->required(),

                        TextInput::make('jumlah_defisit')
                            ->label('Jumlah Defisit')
                            ->prefix('Rp ')
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->numeric()
                            ->required()
                            ->live(onBlur: true),

                        Select::make('jenis_pembayaran')
                            ->label('Jenis Pembayaran')
                            ->options(JenisPengembalian::class)
                            ->native(false)
                            ->required()
                            ->live(),

                        Select::make('sumber_defisit')
                            ->label('Sumber Defisit')
                            ->options([
                                'reimburse' => 'Reimburse / Talangan Mandiri (Sebelum LPJ)',
                                'lpj' => 'Defisit Realisasi LPJ',
                            ])
                            ->default('reimburse')
                            ->required(),

                        Select::make('id_pengajuan_pencairan_anggaran')
                            ->label('Pencairan Anggaran Terkait (Opsional)')
                            ->relationship(
                                'pengajuanPencairanAnggaran',
                                'keterangan_kebutuhan_anggaran',
                                function ($query, Get $get) {
                                    $frekuensiId = $get('id_tanggal_frekuensi_pelaksanaan_project');
                                    if ($frekuensiId) {
                                        $query->where(function ($q) use ($frekuensiId) {
                                            $q->where('id_tgl_frekuensi', $frekuensiId)
                                                ->orWhereHas('tanggalFrekuensiPelaksanaanProject', fn($sq) => $sq->where('id', $frekuensiId));
                                        });
                                    }
                                    $query->whereIn('status_approval', StatusApprovalPencairanAnggaran::approvedCases());
                                }
                            )
                            ->getOptionLabelFromRecordUsing(fn($record) => EventTargetPickerHelper::formatOptionLabelForPencairan($record))
                            ->searchable()
                            ->preload()
                            ->helperText('Pilih pengajuan pencairan jika defisit / reimburse ini berkaitan dengan pencairan tertentu.')
                            ->visible(fn(Get $get) => !empty($get('id_tanggal_frekuensi_pelaksanaan_project')))
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Detail Transfer')
                    ->relationship('transferDefisit')
                    ->visible(fn(Get $get) => JenisPengembalian::fromValue($get('jenis_pembayaran'))?->isTransfer() ?? false)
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
                            ->label('Tanggal Transfer / Pembayaran')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->required(),

                        FileUpload::make('bukti_transfer')
                            ->label('Upload Bukti Transfer')
                            ->directory('bukti-transfer-defisit')
                            ->disk('public')
                            // ->required()
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Detail Cash')
                    ->visible(fn(Get $get) => $get('jenis_pembayaran') == JenisPengembalian::CASH)
                    ->schema([
                        Toggle::make('buat_bukti_pengeluaran_otomatis')
                            ->label('Buat Bukti Pengeluaran Otomatis')
                            ->default(true)
                            ->live()
                            ->visible(fn(Get $get) => (float) str_replace(',', '', $get('jumlah_defisit') ?? 0) > 500000),

                        Select::make('id_bukti_pengeluaran')
                            ->label('Nomor Bukti Pengeluaran')
                            ->relationship('buktiPengeluaran', 'no_bukti')
                            ->searchable()
                            ->preload()
                            ->helperText('Pilih bukti pengeluaran yang sudah ada untuk menggabungkan, atau buat baru.')
                            ->createOptionForm([
                                TextInput::make('no_bukti')
                                    ->label('Nomor Bukti')
                                    ->placeholder('Otomatis dibuat jika dikosongkan')
                                    ->maxLength(255),
                                DatePicker::make('tanggal')
                                    ->label('Tanggal Bukti')
                                    ->native(false)
                                    ->displayFormat('d M Y')
                                    ->default(now())
                                    ->required(),
                                TextInput::make('keterangan')
                                    ->label('Keterangan')
                                    ->placeholder('Keterangan bukti pengeluaran')
                            ])
                            ->visible(
                                fn(Get $get) =>
                                (float) str_replace(',', '', $get('jumlah_defisit') ?? 0) <= 500000 ||
                                    !$get('buat_bukti_pengeluaran_otomatis')
                            )
                            ->required(
                                fn(Get $get) =>
                                (float) str_replace(',', '', $get('jumlah_defisit') ?? 0) <= 500000
                            ),
                    ])->columns(2)
            ]);
    }
}
