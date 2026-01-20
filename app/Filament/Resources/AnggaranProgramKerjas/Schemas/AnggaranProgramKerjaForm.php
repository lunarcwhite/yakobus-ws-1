<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\ProgramKerja;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Request;

class AnggaranProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema
            ->components([
                Section::make()->schema([

                    Select::make('id_program_kerja')
                        ->label('Project')
                        ->searchable()
                        ->options(function () {
                            $user = auth()->user();

                            $query = ProgramKerja::query();

                            // Only show user's organization unless SUPER_ADMIN
                            if (
                                $user
                                && $user->id_organization
                                && optional($user->organization)->nama_organization != 'SUPER_ADMIN'
                            ) {
                                $query->where('id_organization', $user->id_organization);
                            }

                            return $query->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                        })
                        ->preload()
                        ->default(function () use ($recordId) {
                            if ($recordId && ProgramKerja::where('id', $recordId)->exists()) {
                                return $recordId;
                            }
                            return null;
                        })
                        ->disabled(fn() => filled($recordId))
                        ->dehydrated(true)
                        ->required()
                ])->columnSpanFull(),
                Section::make('Budget Project')
                    ->schema([
                        Repeater::make('items')
                            ->label('Budget lines')
                            ->reorderable(false)
                            ->itemLabel(function (array $state): ?string {
                                // Ambil nama item dari model berdasarkan id yang dipilih
                                $itemName = null;
                                if (!empty($state['id_item_anggaran'])) {
                                    $itemName = ItemAnggaran::where('id', $state['id_item_anggaran'])->first() ?? 'Nama item';
                                }

                                // Kalkulasi total dari semua budgetLine yang ada di item ini
                                $total = 0;
                                if (!empty($state['budgetLine'])) {
                                    foreach ($state['budgetLine'] as $line) {
                                        $harga = (float)($line['harga_satuan'] ?? 0);
                                        $q1 = (float)($line['q1_kuantitas'] ?? 0);
                                        $q2 = (float)($line['q2_frekuensi'] ?? 1);
                                        $q3 = (float)($line['q3_volume'] ?? 1);
                                        $total += ($harga * $q1 * $q2 * $q3);
                                    }
                                }
                                $namaKategori = $itemName->kategoriItemAnggaran->nama_kategori_item_anggaran ?? null;
                                $namaItem = $itemName->nama_item_anggaran ?? null;
                                $labelName = $namaKategori . ' - ' . $namaItem ?? 'Budget item';
                                $formattedTotal = 'Rp. ' . number_format($total, 0, ',', '.');
                                return "{$labelName} ({$formattedTotal})";
                            })
                            ->collapsible()
                            ->addActionLabel('Tambah budget item')
                            ->live()
                            ->schema([
                                Group::make()->schema([
                                    Select::make('id_kategori_item_anggaran')
                                        ->label('Budget kategori')
                                        ->options(function () {

                                            return KategoriItemAnggaran::orderBy('nama_kategori_item_anggaran')->pluck('nama_kategori_item_anggaran', 'id');
                                        })
                                        ->live()
                                        ->afterStateUpdated(function (Set $set) {
                                            $set('id_item_anggaran', null);
                                            $set('budgetLine', [['harga_satuan' => null, 'q1_kuantitas' => 1, 'id_satuan_kuantitas' => null, 'q2_frekuensi' => 1, 'id_satuan_frekuensi' => null, 'q3_volume' => 1, 'id_satuan_volume' => null,]]);
                                        })
                                        ->required(),
                                    Select::make('id_item_anggaran')
                                        ->label('Budget item')
                                        ->options(function (Get $get) {
                                            $idKategori = $get('id_kategori_item_anggaran');
                                            if (! $idKategori) {
                                                return [];
                                            }
                                            return ItemAnggaran::where('kategori_item_anggaran_id', $idKategori)->orderBy('nama_item_anggaran')->pluck('nama_item_anggaran', 'id');
                                        })
                                        ->required()
                                        ->live()
                                        ->disabled(fn(Get $get) => blank($get('id_kategori_item_anggaran')))

                                        ->afterStateUpdated(function ($state, Set $set) {
                                            $item = ItemAnggaran::find($state);
                                            $harga = $item ? $item->budget_item_anggaran : 0;

                                            // Set default budget line
                                            $set('budgetLine', [['harga_satuan' => $harga, 'q1_kuantitas' => 1, 'id_satuan_kuantitas' => null, 'q2_frekuensi' => 1, 'id_satuan_frekuensi' => null, 'q3_volume' => 1, 'id_satuan_volume' => null,]]);
                                        }),
                                ])->columns(2),

                                Repeater::make('budgetLine')
                                    ->label('Budget line')
                                    ->reorderable(false)
                                    ->addActionLabel('Tambah budget line')
                                    ->live()
                                    ->table([
                                        TableColumn::make('Rate')
                                            ->width('150px'),
                                        TableColumn::make('Notes'),
                                        TableColumn::make('Qty')
                                            ->width('65px'),
                                        TableColumn::make('Sat. Qty'),
                                        TableColumn::make('Freq')
                                            ->width('65px'),
                                        TableColumn::make('Sat. Freq'),
                                        TableColumn::make('Vol')
                                            ->width('65px'),
                                        TableColumn::make('Sat. Vol'),
                                        TableColumn::make('Total')
                                    ])
                                    ->compact()
                                    ->schema([
                                        TextInput::make('harga_satuan')
                                            ->label('Harga Satuan')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->belowContent(function (Get $get) {
                                                $itemId = $get('../../id_item_anggaran');
                                                if (!$itemId) return null;

                                                $item = ItemAnggaran::find($itemId);
                                                if ($item) {
                                                    $satuan = $item->satuan_item_anggaran;
                                                    return " 💡rate per {$satuan}";
                                                }
                                                return null;
                                            })
                                            ->required()
                                            ->default(function (callable $get) {
                                                $itemId = $get('../../id_item_anggaran');
                                                if ($itemId) {
                                                    return ItemAnggaran::find($itemId)?->budget_item_anggaran;
                                                }
                                                return 0;
                                            })
                                            ->live(onBlur: true)
                                            ->disabled(function (Get $get) {
                                                $itemId = $get('../../id_item_anggaran');
                                                if (!$itemId) return false;

                                                $item = ItemAnggaran::find($itemId);
                                                return $item ? !$item->isEditable->value : false;
                                            })
                                            ->hint(function (Get $get) {
                                                $itemId = $get('../../id_item_anggaran');
                                                if (!$itemId) return null;

                                                $item = ItemAnggaran::find($itemId);
                                                if ($item && $item->isEditable->value) {
                                                    $currentValue = (float) $get('harga_satuan');
                                                    $originalValue = (float) $item->budget_item_anggaran;

                                                    // Hanya tampilkan hint jika nilai sudah diubah
                                                    if ($currentValue != $originalValue) {
                                                        $original = number_format($originalValue, 0, ',', '.');
                                                        return "Customized rate. Standard rate: Rp. {$original}";
                                                    }
                                                }
                                                return null;
                                            })
                                            ->dehydrated(true),
                                        TextInput::make('keterangan')
                                            ->label('Keterangan')
                                            ->placeholder('Opsional'),

                                        TextInput::make('q1_kuantitas')
                                            ->label('Qty')
                                            ->default(1)
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->required(),

                                        Select::make('id_satuan_kuantitas')
                                            ->label('Sat. Q1')
                                            ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                            ->searchable()
                                            ->preload()
                                            ->required(),

                                        TextInput::make('q2_frekuensi')
                                            ->label('Fre')
                                            ->default(1)
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->required(),

                                        Select::make('id_satuan_frekuensi')
                                            ->label('Sat. Q2')
                                            ->relationship('satuanFrekuensi', 'satuan_frekuensi')
                                            ->searchable()
                                            ->preload()
                                            ->required(),

                                        TextInput::make('q3_volume')
                                            ->label('Vol')
                                            ->default(1)
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->required(),

                                        Select::make('id_satuan_volume')
                                            ->label('Sat. Q3')
                                            ->relationship('satuanVolume', 'satuan_volume')
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                        TextEntry::make('total_line')
                                            ->state(function (Get $get) {
                                                $total = (float)$get('harga_satuan') * (float)$get('q1_kuantitas') * (float)($get('q2_frekuensi') ?: 1) * (float)($get('q3_volume') ?: 1);
                                                return 'Rp. ' . number_format($total, 0, ',', '.');
                                            }),
                                    ])

                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
                Section::make('Total budget project')
                    ->schema([

                        TextEntry::make('grand_total_display')
                            ->hiddenLabel()
                            ->state(function (Get $get) {
                                $items = $get('items') ?? [];
                                $grandTotal = 0;
                                foreach ($items as $item) {
                                    $lines = $item['budgetLine'] ?? [];
                                    foreach ($lines as $line) {
                                        $grandTotal += ((float)($line['harga_satuan'] ?? 0) * (float)($line['q1_kuantitas'] ?? 0) * (float)($line['q2_frekuensi'] ?? 1) * (float)($line['q3_volume'] ?? 1));
                                    }
                                }
                                return 'Rp. ' . number_format($grandTotal, 0, ',', '.');
                            })
                    ])->columnSpanFull(),
            ]);
    }
}
