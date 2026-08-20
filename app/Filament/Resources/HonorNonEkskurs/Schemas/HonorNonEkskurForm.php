<?php

namespace App\Filament\Resources\HonorNonEkskurs\Schemas;

use App\Models\Employee;
use App\Models\HonorNonEkskur;
use App\Utils\Budget\SisaBudgetHelper;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class HonorNonEkskurForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Honor')
                    ->schema([
                        TextInput::make('bulan')
                            ->label('Bulan')
                            ->required()
                            ->disabled()
                            ->dehydrated(true)
                            ->default(now()->translatedFormat('F')),

                        Textarea::make('kegiatan')
                            ->label('Kegiatan')
                            ->required(),
                        Fieldset::make('Nama Aktor')
                            ->schema([
                                Select::make('id_employee')
                                    ->label('Pilih dari list')
                                    ->options(
                                        Employee::query()
                                            ->orderBy('nama')
                                            ->pluck('nama', 'id')
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function ($state, $set) {
                                        if ($state) {
                                            $employee = Employee::find($state);
                                            $set('nama_employee', $employee?->nama ? mb_strtoupper($employee->nama, 'UTF-8') : null);
                                        }
                                    }),

                                TextInput::make('nama_employee')
                                    ->label('Nama')
                                    ->dehydrateStateUsing(fn($state) => filled($state) ? mb_strtoupper($state, 'UTF-8') : null)
                                    ->belowContent('Input nama aktor secara manual jika tidak ada dalam list. Gunakan huruf kapital'),
                            ])->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Fieldset::make('Periode & Nominal')
                    ->schema([
                        Repeater::make('detail_pertemuan')
                            ->label('Tanggal Kegiatan')
                            ->schema([
                                DatePicker::make('tanggal')
                                    ->label('Tanggal Kegiatan')
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->required(),
                                TimePicker::make('jam_mulai')
                                    ->label('Jam Mulai')
                                    ->native(false)
                                    ->required(),
                                TimePicker::make('jam_selesai')
                                    ->label('Jam Selesai')
                                    ->native(false)
                                    ->required(),
                            ])
                            ->columns(3)
                            ->addActionLabel('Tambah Tanggal Kegiatan')
                            ->visible(fn($context) => $context === 'create')
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                $pertemuan = $get('detail_pertemuan') ?? [];
                                $count = count($pertemuan);
                                $anggaran = (float) preg_replace('/[^0-9.]/', '', (string) ($get('anggaran_per_pertemuan') ?? 0));
                                $set('jumlah_honor', $count * $anggaran);
                            })
                            ->columnSpanFull(),

                        TextInput::make('anggaran_per_pertemuan')
                            ->label('Anggaran per pertemuan')
                            ->moneyInput()
                            ->required()
                            ->visible(fn($context) => $context === 'create')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                $pertemuan = $get('detail_pertemuan') ?? [];
                                $count = count($pertemuan);
                                $anggaran = (float) preg_replace('/[^0-9.]/', '', (string) $state);
                                $set('jumlah_honor', $count * $anggaran);
                            }),

                        DatePicker::make('tanggal')
                            ->label('Tanggal Kegiatan')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->required()
                            ->visible(fn($context) => $context !== 'create'),

                        TimePicker::make('jam_mulai')
                            ->label('Jam Mulai')
                            ->native(false)
                            ->required()
                            ->visible(fn($context) => $context !== 'create'),

                        TimePicker::make('jam_selesai')
                            ->label('Jam Selesai')
                            ->native(false)
                            ->required()
                            ->visible(fn($context) => $context !== 'create'),

                        TextInput::make('jumlah_honor')
                            ->label(fn($context) => $context === 'create' ? 'Total Anggaran (Otomatis)' : 'Jumlah Honor')
                            ->moneyInput()
                            ->disabled(fn($context) => $context === 'create')
                            ->dehydrated()
                            ->live(onBlur: true)
                            ->required()
                            ->rules([
                                function ($record) {
                                    return function (string $attribute, $value, \Closure $fail) use ($record) {
                                        $input = (float) preg_replace('/[^0-9.]/', '', (string) $value);
                                        $sisa = self::getSisaBudgetHonor($record);
                                        if ($input > $sisa) {
                                            $fail('Jumlah honor melebihi sisa budget. Maksimum: Rp ' . number_format($sisa, 0, ',', '.'));
                                        }
                                    };
                                },
                            ])
                            ->afterStateUpdated(function ($state, Set $set, $record) {
                                $input = (float) preg_replace('/[^0-9.]/', '', (string) $state);
                                $sisa = self::getSisaBudgetHonor($record);
                                if ($input > $sisa) {
                                    $set('jumlah_honor', (int) $sisa);
                                    Notification::make()
                                        ->warning()
                                        ->title('Melebihi Sisa Budget Honor')
                                        ->body('Nilai diset ke sisa budget: Rp ' . number_format($sisa, 0, ',', '.'))
                                        ->send();
                                }
                            })
                            ->belowContent(function ($record) {
                                $sisa = self::getSisaBudgetHonor($record);
                                return 'Sisa budget honor: Rp ' . number_format($sisa, 0, ',', '.');
                            }),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Fieldset::make('Keterangan & Bukti')
                    ->schema([
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(3)
                            ->columnSpanFull(),

                        FileUpload::make('bukti')
                            ->label('Bukti')
                            ->directory('honor-bukti')
                            ->disk('public')
                            ->downloadable()
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    private static function getSisaBudgetHonor(?HonorNonEkskur $record = null): float
    {
        if (!$record || !$record->id_tanggal_pelaksanaan_kegiatan) {
            return 999999999;
        }

        $tanggalPelaksanaan = $record->tanggalPelaksanaanKegiatan;
        if (!$tanggalPelaksanaan) {
            return 999999999;
        }

        $totalBudget = SisaBudgetHelper::totalBudget($tanggalPelaksanaan);

        $query = HonorNonEkskur::where('id_tanggal_pelaksanaan_kegiatan', $tanggalPelaksanaan->id);

        if ($record->id) {
            $query->where('id', '!=', $record->id);
        }

        $terpakai = $query->sum('jumlah_honor');

        return max(0, $totalBudget - $terpakai);
    }
}
