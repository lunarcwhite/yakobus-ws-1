<?php

namespace App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Schemas;

use App\Models\Organization;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class HonorBinaPrestasiNonAkademikForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Honor')->schema([
                    Group::make()->schema([
                        Select::make('bulan')
                            ->label('Bulan')
                            ->options([
                                1 => 'Januari',
                                2 => 'Februari',
                                3 => 'Maret',
                                4 => 'April',
                                5 => 'Mei',
                                6 => 'Juni',
                                7 => 'Juli',
                                8 => 'Agustus',
                                9 => 'September',
                                10 => 'Oktober',
                                11 => 'November',
                                12 => 'Desember',
                            ])
                            ->native(false)
                            ->required(),
                        Select::make('id_organization')
                            ->label('Unit / Organization')
                            ->relationship(
                                name: 'organization',
                                titleAttribute: 'nama_organization',
                                modifyQueryUsing: fn($query) => $query->yangDitampilkan()
                            )
                            ->searchable()
                            ->preload(),
                        Select::make('id_employee')
                            ->relationship('employee', 'nama')
                            ->searchable()
                            ->label('Guru / Pegawai Internal')
                            ->preload()
                            ->nullable()
                            ->helperText('Pilih jika pelatih merupakan guru/karyawan internal.'),
                        TextInput::make('nama_pelatih')
                            ->label('Pelatih Luar / Eksternal (WS-2)')
                            ->nullable()
                            ->helperText('Terisi dari data WS-2 atau diisi manual jika pelatih eksternal.'),
                    ])->columns(2)->columnSpanFull(),

                    TextInput::make('nama_kegiatan')
                        ->label('Kegiatan / Bidang BPN')
                        ->live(debounce: 400)
                        ->required(),

                    TextInput::make('nama_kelas')
                        ->label('Kelas / Kelompok')
                        ->nullable(),

                    TextInput::make('fee')
                        ->label('Fee Bersih per Pertemuan')
                        ->moneyInput()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn(Get $get, Set $set) => self::calculateTotals($get, $set)),

                    TextInput::make('link_absensi')
                        ->label('Link Absensi / Kehadiran')
                        ->nullable()
                        ->columnSpanFull(),
                ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Pertemuan')
                    ->schema([
                        DatePicker::make('tanggal_pertemuan')
                            ->label('Tanggal Pertemuan')
                            ->placeholder('Pilih Tanggal')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn(Get $get, Set $set) => self::calculateTotals($get, $set)),
                    ])->columnSpanFull(),

                Section::make('Kalkulasi Total')
                    ->schema([
                        Toggle::make('transport')
                            ->label('Ada Uang Transport?')
                            ->live()
                            ->afterStateUpdated(fn(Get $get, Set $set) => self::calculateTotals($get, $set)),

                        Group::make()->schema([
                            TextInput::make('total_pertemuan_display')
                                ->label('Total Pertemuan')
                                ->disabled()
                                ->dehydrated(false)
                                ->formatStateUsing(function ($record) {
                                    return $record && $record->tanggal_pertemuan ? 1 : 0;
                                }),

                            TextInput::make('total_transport_display')
                                ->label('Total Uang Transport')
                                ->prefix('Rp')
                                ->disabled()
                                ->dehydrated(false)
                                ->formatStateUsing(function ($record) {
                                    if (! $record) {
                                        return 0;
                                    }
                                    $count = $record->tanggal_pertemuan ? 1 : 0;
                                    $transportRate = 60000;
                                    $total = $record->transport ? ($count * $transportRate) : 0;
                                    return number_format($total, 0, ',', '.');
                                }),

                            TextInput::make('grand_total_display')
                                ->label('TOTAL DITERIMA')
                                ->prefix('Rp')
                                ->extraInputAttributes(['style' => 'font-weight: bold; color: green;'])
                                ->disabled()
                                ->dehydrated(false)
                                ->formatStateUsing(function ($record) {
                                    if (! $record) {
                                        return 0;
                                    }
                                    $count = $record->tanggal_pertemuan ? 1 : 0;
                                    $transportRate = 60000;
                                    $transportTotal = $record->transport ? ($count * $transportRate) : 0;
                                    $feeTotal = $count * $record->fee;
                                    return number_format($feeTotal + $transportTotal, 0, ',', '.');
                                }),
                        ])->columns(3),

                        Textarea::make('catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function calculateTotals(Get $get, Set $set): void
    {
        $feeRaw = $get('fee');
        $feePatokan = (float) preg_replace('/[^0-9.]/', '', (string) $feeRaw);

        $transportActive = (bool) $get('transport');

        $jumlahPertemuan = $get('tanggal_pertemuan') ? 1 : 0;

        $transportRate = 60000;
        $totalTransport = $transportActive ? ($jumlahPertemuan * $transportRate) : 0;

        $totalFeeBersih = $feePatokan * $jumlahPertemuan;

        $grandTotal = $totalFeeBersih + $totalTransport;

        $set('total_pertemuan_display', $jumlahPertemuan);
        $set('total_transport_display', number_format($totalTransport, 0, ',', '.'));
        $set('grand_total_display', number_format($grandTotal, 0, ',', '.'));
    }
}
