<?php

namespace App\Filament\Components\Schema;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Models\Kelas;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class EventDesignFields
{
    /** Same event inputs for relational Program Kerja forms and staged additional requests. */
    public static function make(bool $relationships = true): array
    {
        return [
            TextInput::make('nama_kegiatan')
                ->label('Nama event')
                ->helperText(function ($record) use ($relationships) {
                    if ($relationships && $record && $record->anggaranProgramKerja()->exists()) {
                        return 'Event ini tidak dapat dihapus karena sudah memiliki data budget. Jika ingin menghapus event ini perlu untuk menghapus data budgetnya terlebih dahulu';
                    }

                    return null;
                })
                ->live(true),
            Group::make()
                ->schema([

                    DatePicker::make('tanggal_mulai_kegiatan')
                        ->label('Event start date')
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            if (empty($get('tanggal_selesai_kegiatan'))) {
                                $set('tanggal_selesai_kegiatan', $get('tanggal_mulai_kegiatan'));
                            }
                        })
                        ->displayFormat('d M Y')
                        ->native(false)
                        ->live(),

                    DatePicker::make('tanggal_selesai_kegiatan')
                        ->label('Event end date')
                        ->afterOrEqual('tanggal_mulai_kegiatan')
                        ->displayFormat('d M Y')
                        ->native(false)
                        ->live(),

                    TimePicker::make('jam_mulai')
                        ->label('Jam mulai')

                        ->seconds(false)
                        ->live(),

                    TimePicker::make('jam_selesai')
                        ->label('Jam selesai')

                        ->seconds(false)

                        ->rules([
                            fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                $tanggalMulai = $get('tanggal_mulai_kegiatan');
                                $tanggalSelesai = $get('tanggal_selesai_kegiatan');
                                $jamMulai = $get('jam_mulai');

                                if (! $tanggalMulai || ! $tanggalSelesai || ! $jamMulai) {
                                    return;
                                }

                                if ($tanggalMulai === $tanggalSelesai) {
                                    if ($value <= $jamMulai) {
                                        $fail('Jam selesai harus lebih dari jam mulai jika tanggalnya sama.');
                                    }
                                }

                            },
                        ]),
                ])->columns(2),
            Select::make('frekuensi')
                ->hintIcon('heroicon-m-information-circle', tooltip: 'Pilihan Tujuan Strategis Yayasan yang akan didukung pencapaiannya melalui project')
                ->label('Frekuensi pelaksanaan event')
                ->options(function () {
                    return StatusFrekuensi::getOptions();
                })
                ->required()
                ->default(StatusFrekuensi::Harian->value)
                ->live(),
            Fieldset::make('hari_bi_weekly')
                ->label('Tentukan hari untuk frekuensi 2 kali seminggu')
                ->when($relationships, fn ($field) => $field->relationship('biWeeklyDates'))
                ->schema([
                    Select::make('hari1')
                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Hari pertama')
                        ->label('Hari 1')
                        ->options(function () {
                            return Hari::getOptions();
                        })
                        ->required(),
                    Select::make('hari2')
                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Hari kedua')
                        ->label('Hari 2')
                        ->options(function () {
                            return Hari::getOptions();
                        })
                        ->required(),
                ])
                ->columns(2)
                ->visible(fn (Get $get): bool => $get('frekuensi') == '4')
                ->disabled(fn (Get $get): bool => $get('frekuensi') != '4'),
            Checkbox::make(name: 'pelaksanaan_termasuk_hari_weekend')
                ->label('Pelaksanaan event ini dilakukan di hari weekend?')
                ->hintIcon('heroicon-m-information-circle', tooltip: 'Ceklis untuk menandai'),
            Section::make()
                ->collapsible()
                ->heading(function (Get $get) use ($relationships) {
                    $items = $get($relationships ? 'sasaran_Peserta' : 'peserta') ?? [];

                    $total = collect($items)->sum(function ($item) {
                        return (int) ($item['jumlah_peserta'] ?? 0);
                    });

                    return "Total peserta: {$total} Peserta";
                })
                ->schema([
                    Repeater::make($relationships ? 'sasaran_Peserta' : 'peserta')
                        ->addActionLabel('Tambah target peserta')
                        ->label('Target peserta')
                        ->when($relationships, fn ($field) => $field->relationship('sasaranPeserta'))
                        ->columns(2)
                        ->schema([
                            Select::make('id_jenjang')
                                ->when($relationships, fn ($field) => $field->relationship('jenjang', 'jenjang'))
                                ->when(! $relationships, fn ($field) => $field->options(fn () => \App\Models\Jenjang::query()->pluck('jenjang', 'id'))->createOptionUsing(fn (array $data) => \App\Models\Jenjang::create($data)->getKey()))
                                ->createOptionModalHeading('Tambah jenjang peserta')
                                ->createOptionForm([
                                    TextInput::make('jenjang'),
                                ])
                                ->preload()
                                ->searchable()
                                ->label('Peserta event')
                                ->live(true)
                                ->afterStateUpdated(function ($state, $set) {
                                    $kelas = Kelas::where('id_jenjang', $state)->first();
                                    if ($kelas) {
                                        $set('jumlah_peserta', $kelas->jumlah_peserta_didik);
                                    } else {
                                        $set('jumlah_peserta', 0);
                                    }
                                }),
                            TextInput::make('jumlah_peserta')
                                ->label('Jumlah peserta')
                                ->numeric()
                                ->live(true),

                        ])
                        ->cloneable()
                        ->itemNumbers()
                        ->itemLabel(function (array $state): ?string {
                            $jumlah = $state['jumlah_peserta'] ?? 0;

                            return "{$jumlah} - Peserta nomor - ";
                        }),
                ]),

        ];
    }
}
