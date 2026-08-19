<?php

namespace App\Filament\Resources\RealisasiAnggarans\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class RealisasiAnggaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project')->schema([
                    Select::make('id_program_kerja')
                        ->label('Project')
                        ->searchable()
                        ->options(function () {
                            $user = auth()->user();

                            $query = \App\Models\ProgramKerja::query();

                            // Only show user's organization unless SUPER_ADMIN
                            if (
                                $user
                                && $user->organizationId()
                                && optional($user->defaultOrganization())->nama_organization != 'SUPER_ADMIN'
                            ) {
                                $query->whereIn('id_organization', $user->organizationIds());
                            }
                            return $query->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                        })
                        ->required(),
                    Select::make('bulan_pelaporan')
                        ->label('Bulan Pelaporan')
                        ->options([
                            'Januari' => 'Januari',
                            'Februari' => 'Februari',
                            'Maret' => 'Maret',
                            'April' => 'April',
                            'Mei' => 'Mei',
                            'Juni' => 'Juni',
                            'Juli' => 'Juli',
                            'Agustus' => 'Agustus',
                            'September' => 'September',
                            'Oktober' => 'Oktober',
                            'November' => 'November',
                            'Desember' => 'Desember',
                        ])
                        ->native(false)
                        ->required(),
                ])->columns(2)->columnSpanFull(),
                Section::make('Realisasi Budget Project')->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->addActionLabel('Tambah Item Realisasi Budget')
                        ->schema([
                            Select::make('id_item_anggaran')
                                ->label('Item Budget')
                                ->searchable()
                                ->preload()
                                ->relationship('itemAnggaran', 'nama_item_anggaran')
                                ->required(),
                            Textarea::make('keterangan')
                                ->rows(3)
                                ->columnSpanFull(),
                            Group::make()->schema([
                                TextInput::make('q1_kuantitas')
                                    ->label('Q1 Kuantitas')

                                    ->live(debounce: 400)

                                    ->afterStateUpdated(
                                        fn($state, callable $set, callable $get) => $set(
                                            'jumlah_q1_q2_q3',
                                            ($get('q1_kuantitas') ?? 0)
                                                * ($get('q2_frekuensi') ?? 0)
                                                * ($get('q3_volume') ?? 0)
                                        )
                                    )
                                    ->numeric(),
                                Select::make('id_satuan_kuantitas')
                                    ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                    ->label('Satuan Kuantitas')
                                    ->createOptionModalHeading('Tambah Satuan Kuantitas')
                                    ->createOptionForm([
                                        TextInput::make('satuan_kuantitas')->required()->label('Satuan Kuantitas'),
                                    ])
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                            ])->columns(2),
                            Group::make()->schema([

                                TextInput::make('q2_frekuensi')
                                    ->label('Q2 Frekuensi')
                                    ->live(debounce: 400)

                                    ->afterStateUpdated(
                                        fn($state, callable $set, callable $get) => $set(
                                            'jumlah_q1_q2_q3',
                                            ($get('q1_kuantitas') ?? 0)
                                                * ($get('q2_frekuensi') ?? 0)
                                                * ($get('q3_volume') ?? 0)
                                        )
                                    )
                                    ->numeric(),
                                Select::make('id_satuan_frekuensi')
                                    ->relationship('satuanFrekuensi', 'satuan_frekuensi')
                                    ->label('Satuan Frekuensi')
                                    ->createOptionModalHeading('Tambah Satuan Frekuensi')
                                    ->createOptionForm([
                                        TextInput::make('satuan_frekuensi')->required()->label('Satuan Frekuensi'),
                                    ])
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                            ])->columns(2),
                            Group::make()->schema([

                                TextInput::make('q3_volume')
                                    ->label('Q3 Volume')
                                    ->live(debounce: 400)

                                    ->afterStateUpdated(
                                        fn($state, callable $set, callable $get) => $set(
                                            'jumlah_q1_q2_q3',
                                            ($get('q1_kuantitas') ?? 0)
                                                * ($get('q2_frekuensi') ?? 0)
                                                * ($get('q3_volume') ?? 0)
                                        )
                                    )
                                    ->numeric(),
                                Select::make('id_satuan_volume')
                                    ->relationship('satuanVolume', 'satuan_volume')
                                    ->label('Satuan Volume')
                                    ->createOptionModalHeading('Tambah Satuan Volume')
                                    ->createOptionForm([
                                        TextInput::make('satuan_volume')->required()->label('Satuan Volume'),
                                    ])
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                            ])->columns(2),
                            Group::make()->schema([
                                TextInput::make('jumlah_q1_q2_q3')
                                    ->label('Jumlah Q1 Q2 Q3')
                                    ->readOnly()
                                    ->numeric(),
                                TextInput::make('harga_satuan')
                                    ->label('Harga Satuan')
                                    ->placeholder(0)
                                    ->numeric()
                                    ->prefix('Rp')

                                    // ->mask(RawJs::make(<<<'JS'
                                    // $money($input, ',', ',', 2)
                                    // JS
                                    // ))
                                    ->live(debounce: 400)
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        self::calculateTotalHarga($set, $get);

                                        $items = $get('../../items');
                                        $grand = collect($items)->sum(fn($item) => (float) ($item['total'] ?? 0));
                                        $set('../../total_seluruh_anggaran', $grand);
                                    }),
                            ])->columns(2),
                            TextInput::make('total')
                                ->readOnly()
                                ->reactive()
                                ->prefix('Rp')
                                ->numeric(),
                        ]),
                ])->columnSpanFull(),
                Section::make('Total Realisasi Budget')
                    ->schema([
                        TextInput::make('total_seluruh_anggaran')
                            ->readOnly()
                            ->hiddenLabel()
                            ->prefix('Rp ')
                            ->label('Total Realisasi Budget')
                            ->default(0)
                            ->reactive(),
                    ]),
            ]);
    }

    private static function calculateTotalHarga(callable $set, callable $get): void
    {
        $jumlah = (float) ($get('jumlah_q1_q2_q3') ?? 0);
        $hargaSatuan = (float) ($get('harga_satuan') ?? 0);

        $set('total', $jumlah * $hargaSatuan);
    }
}
