<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas\Schemas;

use App\Models\AnggaranProgramKerja;
use App\Models\ProgramKerja;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UpdateAnggaranProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([

                    Select::make('id_program_kerja')
                        ->label('Program Kerja')
                        ->searchable()

                        ->options(function () {
                            $user = auth()->user();

                            $query = ProgramKerja::query();

                            // Only show user's organization unless SUPER_ADMIN
                            if (
                                $user
                                && $user->id_organization
                                && optional($user->organization)->nama_organization !== 'SUPER_ADMIN'
                            ) {
                                $query->where('id_organization', $user->id_organization);
                            }

                            return $query->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                        })
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set, callable $get, $livewire) {

                            if (! $livewire instanceof CreateRecord) {
                                return;
                            }

                            if (! $state) {
                                $set('items', []); // clear the repeater if none selected

                                return;
                            }

                            // Load items from AnggaranProgramKerja for the selected program
                            $items = AnggaranProgramKerja::where('id_program_kerja', $state)
                                ->get()
                                ->map(function ($item) {
                                    return [
                                        'id' => $item->id,
                                        'id_item_anggaran' => $item->id_item_anggaran,
                                        'keterangan' => $item->keterangan,
                                        'q1_kuantitas' => $item->q1_kuantitas,
                                        'id_satuan_kuantitas' => $item->id_satuan_kuantitas,
                                        'q2_frekuensi' => $item->q2_frekuensi,
                                        'id_satuan_frekuensi' => $item->id_satuan_frekuensi,
                                        'q3_volume' => $item->q3_volume,
                                        'id_satuan_volume' => $item->id_satuan_volume,
                                        'jumlah_q1_q2_q3' => $item->jumlah_q1_q2_q3,
                                        'harga_satuan' => $item->harga_satuan,
                                        'total' => $item->total,
                                        'jenis_pembayaran' => $item->jenis_pembayaran,
                                        'status_anggaran' => $item->status_anggaran,
                                    ];
                                })
                                ->toArray();

                            // Update repeater data dynamically
                            $set('items', $items);
                        }),
                    // Disable editing unless SUPER_ADMIN

                ])->columnSpanFull(),
                Section::make('Anggaran Program Kerja')->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->createItemButtonLabel('Tambah Anggaran')
                        ->schema([
                            Hidden::make('id_anggaran_program_kerja'),
                            Select::make('id_item_anggaran')
                                ->label('Item Anggaran')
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
                                    ->skipRenderAfterStateUpdated()
                                    ->afterStateUpdated(fn ($state, callable $set, callable $get) => $set('jumlah_q1_q2_q3',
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
                                    ->skipRenderAfterStateUpdated()
                                    ->afterStateUpdated(fn ($state, callable $set, callable $get) => $set('jumlah_q1_q2_q3',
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
                                    ->skipRenderAfterStateUpdated()
                                    ->afterStateUpdated(fn ($state, callable $set, callable $get) => $set('jumlah_q1_q2_q3',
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
                                        $grand = collect($items)->sum(fn ($item) => (float) ($item['total'] ?? 0));
                                        $set('../../total_seluruh_anggaran', $grand);
                                    }),
                            ])->columns(2),
                            TextInput::make('total')
                                ->readOnly()
                                ->reactive()
                                ->prefix('Rp')
                                ->numeric(),

                            // TextInput::make('jenis_pembayaran')
                            //     ->label('Jenis Pembayaran'),
                            // Select::make('status_anggaran')
                            //     ->label('Status Anggaran')
                            //     ->options([
                            //         0 => 'Arsip',
                            //         1 => 'Dipakai',
                            //     ])
                            //     ->hiddenOn('create')
                            //     ->required()
                            //     ->default(1),

                        ]),
                ])->columnSpanFull(),
                Section::make('Total Anggaran')
                    ->schema([
                        TextInput::make('total_seluruh_anggaran')
                            ->readOnly()
                            ->hiddenLabel()
                            ->prefix('Rp ')
                            ->label('Total Anggaran')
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
