<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Schemas;

use App\Models\PenjadwalanKategori;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PenjadwalanAktivitasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Event')->schema([
                    Group::make()->schema([
                        TextInput::make('nama')
                            ->label('Nama event')
                            ->placeholder('Contoh: Upacara Bendera')
                            ->required(),
                        Select::make('kategori')
                            ->label('Kategori')
                            ->required()
                            ->options(function (string $operation) {
                                return PenjadwalanKategori::query()

                                    ->when(
                                        $operation == 'create',
                                        fn ($query) => $query->where('id', '!=', 'cat-2')
                                    )

                                    ->pluck('name', 'id');
                            })
                            ->required(),
                        Select::make('aktivitasOrganisasi')
                            ->relationship('organisasi', 'nama_organization')
                            ->label('Unit/division')
                            ->placeholder('Pilih Unit/division')
                            ->preload()
                            ->multiple()
                            ->default(function () {
                                $user = auth()->user();

                                return $user?->id_organization ? [$user->id_organization] : [];
                            })
                            ->required(),
                    ])
                        ->columns(3)
                        ->columnSpanFull(),

                ])->columnSpanFull(),
                Section::make('Sasaran peserta')
                    ->heading(function (Get $get) {

                        $items = $get('sasaranPesertaEvent');

                        $total = collect($items)->sum('jumlah_peserta');

                        return "Sasaran peserta: {$total} Peserta";
                    })
                    ->schema([
                        Repeater::make('sasaranPesertaEvent')
                            ->addActionLabel('Tambah target peserta')
                            ->label('Target peserta')
                            ->relationship('sasaranPesertaEvent')
                            ->columns(3)
                            ->schema([
                                TextInput::make('jumlah_peserta')
                                    ->label('Jumlah peserta')
                                    ->numeric()
                                    ->minValue(1)
                                    ->live(debounce: 300),
                                Select::make('id_satuan_peserta')
                                    ->relationship('satuanPeserta', 'satuan_peserta')
                                    ->createOptionModalHeading('Peserta')
                                    ->createOptionForm([
                                        TextInput::make('satuan_peserta')->label('Peserta'),
                                    ])

                                    ->preload()
                                    ->searchable()
                                    ->label('Peserta'),
                                Select::make('id_jenjang')
                                    ->relationship('jenjang', 'jenjang')
                                    ->createOptionModalHeading('Tambah jenjang peserta')
                                    ->createOptionForm([
                                        TextInput::make('jenjang'),
                                    ])

                                    ->preload()
                                    ->searchable()
                                    ->label('Jenjang peserta'),
                            ])
                            ->cloneable()
                            ->itemNumbers()
                            ->itemLabel(fn (array $state): ?string => $state['jumlah_peserta'].' - Peserta nomor - ' ?? 'Peserta nomor - '),
                    ])->columnSpanFull(),
                Section::make('Waktu')->schema([
                    Group::make()->schema([

                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal mulai')
                            ->required()

                            ->live(),

                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal selesai')
                            ->required()

                            ->afterOrEqual('tanggal_mulai')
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
                                    $tanggalMulai = $get('tanggal_mulai');
                                    $tanggalSelesai = $get('tanggal_selesai');
                                    $jamMulai = $get('jam_mulai');

                                    // Pastikan semua data ada sebelum validasi
                                    if (! $tanggalMulai || ! $tanggalSelesai || ! $jamMulai) {
                                        return;
                                    }

                                    // Logika Utama:
                                    // Jika Tanggalnya SAMA, maka Jam Selesai harus > Jam Mulai
                                    if ($tanggalMulai === $tanggalSelesai) {
                                        // Kita bisa bandingkan string waktu langsung (format H:i)
                                        if ($value <= $jamMulai) {
                                            $fail('Jam selesai harus lebih dari jam mulai jika tanggalnya sama.');
                                        }
                                    }

                                    // Jika tanggal selesai > tanggal mulai, jam berapapun valid
                                    // (Contoh: Mulai 1 Jan 23:00, Selesai 2 Jan 01:00 -> Valid)
                                },
                            ]),
                    ])->columns(2),
                ])->columnSpanFull(),
            ]);
    }
}
