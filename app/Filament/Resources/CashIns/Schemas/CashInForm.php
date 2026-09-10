<?php

namespace App\Filament\Resources\CashIns\Schemas;

use App\Enums\JenisPengembalian;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class CashInForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Cash In / Pengembalian')
                    ->schema([
                        Select::make('id_tanggal_frekuensi_pelaksanaan_project')
                            ->label('Tanggal Pelaksanaan Project')
                            ->relationship(
                                'tanggalFrekuensiPelaksanaanProject',
                                'nama_sub_kegiatan',
                                fn($query) => $query->with('tanggalPelaksanaanKegiatan.frekuensi')->whereHas('approvalLpj', function ($q) {
                                    $q->whereIn('status_approved', [
                                        \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
                                        \App\Enums\StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->value,
                                        \App\Enums\StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value,
                                    ]);
                                })
                            )
                            ->getOptionLabelFromRecordUsing(function ($record) {
                                $sisaBudget = \App\Utils\Budget\LpjBudgetHelper::calculateSisaBudgetLPJ($record);
                                $sisaPencairan = \App\Utils\Budget\LpjBudgetHelper::calculateSisaPencairanBelumDiambil($record);

                                $formattedSisaBudget = "Rp " . number_format($sisaBudget, 0, ',', '.');
                                $formattedSisaPencairan = "Rp " . number_format($sisaPencairan, 0, ',', '.');

                                return ($record->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'N/A') . " - {$record->nama_sub_kegiatan} (Sisa LPJ: {$formattedSisaBudget} | Sisa Pencairan Belum Diambil: {$formattedSisaPencairan})";
                            })
                            ->searchable()
                            ->preload()
                            ->required(),

                        DatePicker::make('tanggal_pengembalian')
                            ->label('Tanggal Pengembalian')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->default(now())
                            ->required(),

                        TextInput::make('jumlah_yang_dikembalikan')
                            ->label('Jumlah Yang Dikembalikan')
                            ->prefix('Rp ')
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->numeric()
                            ->required()
                            ->live(onBlur: true),

                        Select::make('jenis_pengembalian')
                            ->label('Jenis Pengembalian')
                            ->options(JenisPengembalian::class)
                            ->native(false)
                            ->required()
                            ->live(),

                        Select::make('sumber_pengembalian')
                            ->label('Sumber Pengembalian')
                            ->options([
                                'lpj' => 'Sisa LPJ',
                                'pencairan' => 'Sisa Pencairan Belum Diambil',
                            ])
                            ->default('lpj')
                            ->required(),
                    ])->columns(2),

                Section::make('Detail Transfer')
                    ->relationship('transferCashIn')
                    ->visible(fn(Get $get) => $get('jenis_pengembalian') == JenisPengembalian::TRANSFER)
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
                            ->directory('bukti-transfer')
                            ->disk('public')
                            ->required()
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Detail Cash')
                    ->visible(fn(Get $get) => $get('jenis_pengembalian') == JenisPengembalian::CASH)
                    ->schema([
                        Toggle::make('buat_bukti_penerimaan_otomatis')
                            ->label('Buat Bukti Penerimaan Otomatis')
                            ->default(true)
                            ->live()
                            ->visible(fn(Get $get) => (float) str_replace(',', '', $get('jumlah_yang_dikembalikan') ?? 0) > 500000),

                        Select::make('id_bukti_penerimaan')
                            ->label('Nomor Bukti')
                            ->relationship('buktiPenerimaan', 'no_bukti')
                            ->searchable()
                            ->preload()
                            ->helperText('Pilih bukti penerimaan yang sudah ada untuk menggabungkan, atau buat baru.')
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
                                    ->placeholder('Keterangan bukti penerimaan')
                            ])
                            ->visible(
                                fn(Get $get) =>
                                (float) str_replace(',', '', $get('jumlah_yang_dikembalikan') ?? 0) <= 500000 ||
                                    !$get('buat_bukti_penerimaan_otomatis')
                            )
                            ->required(
                                fn(Get $get) =>
                                (float) str_replace(',', '', $get('jumlah_yang_dikembalikan') ?? 0) <= 500000
                            ),
                    ])->columns(2)
            ]);
    }
}
