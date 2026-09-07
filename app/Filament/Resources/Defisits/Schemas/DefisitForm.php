<?php

namespace App\Filament\Resources\Defisits\Schemas;

use App\Enums\JenisPengembalian;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class DefisitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Defisit / Pembayaran')
                    ->schema([
                        Select::make('id_tanggal_frekuensi_pelaksanaan_project')
                            ->label('Tanggal Pelaksanaan Project')
                            ->relationship(
                                'tanggalFrekuensiPelaksanaanProject',
                                'nama_sub_kegiatan',
                                fn($query) => $query->with('tanggalPelaksanaanKegiatan.frekuensi')->whereHas('approvalLpj', function ($q) {
                                    $q->whereIn('status_approved', [
                                        \App\Enums\StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->value,
                                        \App\Enums\StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value,
                                    ]);
                                })
                            )
                            ->getOptionLabelFromRecordUsing(function ($record) {
                                $defisit = \App\Utils\Budget\LpjBudgetHelper::calculateDefisitLPJ($record);
                                $formattedDefisit = "Rp " . number_format($defisit, 0, ',', '.');

                                return ($record->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'N/A') . " - {$record->nama_sub_kegiatan} (Defisit LPJ: {$formattedDefisit})";
                            })
                            ->searchable()
                            ->preload()
                            ->required(),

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
                                'lpj' => 'Defisit Realisasi LPJ',
                            ])
                            ->default('lpj')
                            ->required(),
                    ])->columns(2),

                Section::make('Detail Transfer')
                    ->relationship('transferDefisit')
                    ->visible(fn(Get $get) => $get('jenis_pembayaran') == JenisPengembalian::TRANSFER)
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
                            ->required()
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
