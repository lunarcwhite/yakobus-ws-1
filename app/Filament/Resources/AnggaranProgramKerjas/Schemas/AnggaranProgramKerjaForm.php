<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\QueryUtils;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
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
                            return QueryUtils::applyAccessControl(ProgramKerja::query())->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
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
                        Repeater::make('tanggalPelaksanaanKegiatan')
                            ->hiddenLabel()
                            ->reorderable(false)
                            ->collapsible()
                            ->addActionLabel('Buat budget untuk event project yang lain')
                            ->live()
                            ->itemLabel(function (array $state): ?string {
                                // 1. Ambil Nama Event
                                $namaEvent = null;
                                if (!empty($state['id_tanggal_pelaksanaan_kegiatan'])) {
                                    $event = TanggalPelaksanaanKegiatan::find($state['id_tanggal_pelaksanaan_kegiatan']);
                                    $namaEvent = $event?->nama_kegiatan;
                                }

                                // 2. Kalkulasi Total Budget (Iterasi tingkat 1: items, tingkat 2: budgetLine)
                                $totalKeseluruhan = 0;

                                if (!empty($state['items'])) {
                                    foreach ($state['items'] as $item) {
                                        if (!empty($item['budgetLine'])) {
                                            foreach ($item['budgetLine'] as $line) {
                                                $harga = (float)($line['harga_satuan'] ?? 0);
                                                $q1 = (float)($line['q1_kuantitas'] ?? 0);
                                                $q2 = (float)($line['q2_frekuensi'] ?? 1);
                                                $q3 = (float)($line['q3_volume'] ?? 1);

                                                $totalKeseluruhan += ($harga * $q1 * $q2 * $q3);
                                            }
                                        }
                                    }
                                }

                                $labelName = $namaEvent ?? 'Nama event';
                                $formattedTotal = 'Rp ' . number_format($totalKeseluruhan, 0, ',', '.');

                                return "Total budget dari event project {$labelName} : {$formattedTotal}";
                            })
                            ->schema([
                                Group::make()->schema([
                                    Select::make('id_tanggal_pelaksanaan_kegiatan')
                                        ->label('Nama event project')
                                        ->options(function (Get $get) {
                                            $idProgram = $get('../../id_program_kerja');

                                            if (!$idProgram) return [];

                                            return TanggalPelaksanaanKegiatan::where('id_program_kerja', $idProgram)
                                                ->get()
                                                ->pluck('nama_event_dengan_tanggal', 'id')
                                                ->toArray();
                                        })
                                        ->required()
                                        ->live()
                                ]),
                                Repeater::make('items')
                                    ->hiddenLabel()
                                    ->reorderable(false)
                                    ->collapsed(true)
                                    ->collapsible(true)
                                    ->defaultItems(0)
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
                                        $namaItem = $itemName->nama_item_anggaran ?? null;
                                        $labelName = $namaItem ?? 'Budget item';
                                        $formattedTotal = 'Rp ' . number_format($total, 0, ',', '.');
                                        return "{$labelName} : {$formattedTotal}";
                                    })
                                    ->collapsible()
                                    ->addActionLabel('Tambah budget item baru')
                                    ->live()
                                    ->schema([
                                        Group::make()->schema([
                                            Select::make('id_item_anggaran')
                                                ->label('Budget item')
                                                ->options(function () {
                                                    return ItemAnggaran::orderBy('nama_item_anggaran')->pluck('nama_item_anggaran', 'id')->toArray();
                                                })
                                                ->required()
                                                ->live()
                                                ->afterStateUpdated(function ($state, Set $set) {
                                                    $item = ItemAnggaran::find($state);
                                                    $harga = $item ? $item->budget_item_anggaran : 0;

                                                    // Set default budget line
                                                    $set('budgetLine', [['harga_satuan' => $harga, 'q1_kuantitas' => 1, 'id_satuan_kuantitas' => null, 'q2_frekuensi' => 1, 'id_satuan_frekuensi' => null, 'q3_volume' => 1, 'id_satuan_volume' => null,]]);
                                                }),
                                        ]),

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
                                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                                        $itemId = $get('../../id_item_anggaran');
                                                        if (!$itemId) return;

                                                        $item = ItemAnggaran::find($itemId);
                                                        if (!$item) return;

                                                        $originalPrice = (float) $item->budget_item_anggaran;
                                                        $maxAllowed = $originalPrice * 1.20; // Batas atas 20%
                                                        $currentInput = (float) $state;

                                                        if ($currentInput > $maxAllowed) {
                                                            // 1. Kembalikan ke nilai maksimal yang diizinkan
                                                            $set('harga_satuan', $maxAllowed);

                                                            // 2. Kirim Notifikasi Warning (Mirip modal/hover alert di Filament)
                                                            Notification::make()
                                                                ->title('Batas Perubahan Terlampaui')
                                                                ->body('Budget rate tidak boleh melebihi 20% dari Standar Rate. Nilai otomatis disesuaikan ke Rp ' . number_format($maxAllowed, 0, ',', '.'))
                                                                ->warning()
                                                                ->persistent() // Agar user harus klik 'close' atau sadar ada perubahan
                                                                ->send();
                                                        }
                                                    })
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
                                                    ->money('IDR')
                                                    ->state(function (Get $get) {
                                                        return (float)$get('harga_satuan') * (float)$get('q1_kuantitas') * (float)($get('q2_frekuensi') ?: 1) * (float)($get('q3_volume') ?: 1);
                                                    }),
                                            ])

                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
                Section::make('Total budget project')
                    ->schema([
                        TextEntry::make('grand_total_display')
                            ->hiddenLabel()
                            ->money('IDR')
                            ->state(function (Get $get) {
                                // Ambil data dari level paling atas
                                $events = $get('tanggalPelaksanaanKegiatan') ?? [];
                                $grandTotal = 0;
                                foreach ($events as $event) {
                                    $items = $event['items'] ?? [];
                                    foreach ($items as $item) {
                                        $lines = $item['budgetLine'] ?? [];
                                        foreach ($lines as $line) {
                                            $harga = (float)($line['harga_satuan'] ?? 0);
                                            $q1 = (float)($line['q1_kuantitas'] ?? 0);
                                            $q2 = (float)($line['q2_frekuensi'] ?? 1);
                                            $q3 = (float)($line['q3_volume'] ?? 1);

                                            $grandTotal += ($harga * $q1 * $q2 * $q3);
                                        }
                                    }
                                }
                                return $grandTotal;
                            })
                    ])->columnSpanFull(),
            ]);
    }
}
