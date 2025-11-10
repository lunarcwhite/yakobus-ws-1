<?php

namespace App\Filament\Resources\RealisasiAnggarans\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Group;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class RealisasiAnggaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Program Kerja')->schema([
                    Select::make('id_program_kerja')
                        ->label('Program Kerja')
                        ->searchable()
                        ->options(function () {
                            $user = auth()->user();

                            $query = \App\Models\ProgramKerja::query();

                            // Only show user's organization unless SUPER_ADMIN
                            if ($user && $user->id_organization && $user->role !== 'SUPER_ADMIN') {
                                $query->where('id_organization', $user->id_organization);
                            }

                            return $query->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                        })
                        ->required()
    // Disable editing unless SUPER_ADMIN
                        ->disabled(function (string $context): bool {
                            $user = auth()->user();

                            // Disable only during edit, and only if not SUPER_ADMIN
                            return $context == 'edit' && $user->role != 'SUPER_ADMIN';
                        }),
                    Select::make('bulan_pelaporan')
                        ->label('Bulan Pelaporan')
                        ->options([
                            '2000-01-01' => 'Januari',
                            '2000-02-01' => 'Februari',
                            '2000-03-01' => 'Maret',
                            '2000-04-01' => 'April',
                            '2000-05-01' => 'Mei',
                            '2000-06-01' => 'Juni',
                            '2000-07-01' => 'Juli',
                            '2000-08-01' => 'Agustus',
                            '2000-09-01' => 'September',
                            '2000-10-01' => 'Oktober',
                            '2000-11-01' => 'November',
                            '2000-12-01' => 'Desember',
                        ])
                        ->native(false)                    
                        ->required(),
                ])->columns(2)->columnSpanFull(),
                Section::make('Item Anggaran')->schema([
                    Repeater::make('realisasiAnggaran')
                        ->label('Realisasi Anggaran')
                        ->relationship()
                        ->createItemButtonLabel('Tambah Item Anggaran')
                        ->schema([
                            Select::make('id_item_anggaran')
                                ->label('Item Anggaran')
                                ->searchable()
                                ->preload()
                                ->relationship('itemAnggaran', 'nama_item_anggaran')
                                ->required()
                                ->columnSpanFull(),
                            Textarea::make('keterangan')
                                ->columnSpanFull()
                                ->required(),
                            TextInput::make('q1_kuantitas')
                                ->label('Q1 Kuantitas')
                                ->live(true)
                                ->skipRenderAfterStateUpdated()
                                ->afterStateUpdated(fn ($state, callable $set, callable $get) => $set('jumlah_q1_q2_q3',
                                    ($get('q1_kuantitas') ?? 0)
                                    + ($get('q2_frekuensi') ?? 0)
                                    + ($get('q3_volume') ?? 0)
                                )
                                )
                                ->numeric(),
                            TextInput::make('satuan_kuantitas')
                                ->required(),
                            TextInput::make('q2_frekuensi')
                                ->label('Q2 Frekuensi')
                                ->live(true)
                                ->skipRenderAfterStateUpdated()
                                ->afterStateUpdated(fn ($state, callable $set, callable $get) => $set('jumlah_q1_q2_q3',
                                        ($get('q1_kuantitas') ?? 0)
                                        + ($get('q2_frekuensi') ?? 0)
                                        + ($get('q3_volume') ?? 0)
                                    )
                                    )
                                ->numeric(),
                            TextInput::make('q3_volume')
                            ->label('Q3 Volume')
                            ->live(true)
                            ->skipRenderAfterStateUpdated()
                            ->afterStateUpdated(fn ($state, callable $set, callable $get) => $set('jumlah_q1_q2_q3',
                                    ($get('q1_kuantitas') ?? 0)
                                    + ($get('q2_frekuensi') ?? 0)
                                    + ($get('q3_volume') ?? 0)
                                )
                                )
                            ->numeric(),
                            TextInput::make('satuan_volume')
                                ->required(),
                            TextInput::make('jumlah_q1_q2_q3')
                                ->numeric()
                                ->readOnly()
                                ->required(),
                            TextInput::make('harga_satuan')
                                ->label('Harga Satuan')
                                ->default(0)
                                ->numeric()
                                ->prefix('Rp')
                                ->mask(RawJs::make(<<<'JS'
$money($input, ',', '.', 2)
JS
                                ))
                                ->live(true)
                                ->afterStateUpdated(fn ($state, callable $set, callable $get) => self::calculateTotalHarga($set, $get)),
                            TextInput::make('total')
                                ->readOnly()
                                ->reactive()
                                ->numeric()
                                ->formatStateUsing(fn ($state) => $state ? 'Rp '.number_format($state, 0, ',', '.') : 'Rp 0'),
                        ])->columns(2),
                ])->columnSpanFull(),
            ]);
    }

    private static function calculateTotalHarga(callable $set, callable $get): void
    {
        $jumlah = (float) ($get('jumlah_q1_q2_q3') ?? 0);
        $hargaSatuan = (float) ($get('harga_satuan') ?? 0);

        $set('total', $jumlah * $hargaSatuan);
    }
}
