<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\BudgetCalculation;
use App\Utils\QueryUtils;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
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
                Placeholder::make('draft_manager')
                    ->view('filament.components.draft-manager')
                    ->columnSpanFull()
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),
                Section::make()->schema([

                    Select::make('id_program_kerja')
                        ->label('Project')
                        ->searchable()
                        ->options(function () {
                            return QueryUtils::applyAccessControl(ProgramKerja::query())->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                        })
                        ->preload()
                        ->live(true)
                        ->default(function () use ($recordId) {
                            return $recordId ?? null;
                        })
                        ->disabled(fn(Get $get) => $get('id_program_kerja') !== null)
                        ->dehydrated(true)
                        ->required()
                ])->columnSpanFull(),
                Section::make('Project budget')
                    ->schema([
                        Repeater::make('tanggalPelaksanaanKegiatan')
                            ->hiddenLabel()
                            ->reorderable(false)
                            ->collapsible()
                            ->addActionLabel('Buat budget event lain')
                            ->itemLabel(function (array $state): string {
                                $namaEvent = '';
                                if (!empty($state['id_tanggal_pelaksanaan_kegiatan'])) {
                                    $event = TanggalPelaksanaanKegiatan::find($state['id_tanggal_pelaksanaan_kegiatan']);
                                    $namaEvent = $event?->nama_event_dengan_tanggal ?? '';
                                }

                                // Perbaikan Logika Kalkulasi: Harus lewat budgetCategory
                                $total = BudgetCalculation::calculateEvent($state);
                                // return "{$namaEvent}";

                                return "Total budget event {$namaEvent} : Rp " . number_format($total, 0, ',', '.');
                            })
                            ->schema([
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
                                    ->live(),
                                Repeater::make('budgetCategory')
                                    ->label('Budget category')
                                    ->reorderable(false)
                                    ->collapsible()
                                    ->live()
                                    ->collapsed()
                                    ->addActionLabel('Tambah budget category')
                                    ->itemLabel(function (array $state): ?string {

                                        $kategoriName = null;
                                        if (!empty($state['id_kategori_item_anggaran'])) {
                                            $kategori = KategoriItemAnggaran::find($state['id_kategori_item_anggaran']);
                                            $kategoriName = $kategori?->nama_kategori_item_anggaran;
                                        }

                                        $total = BudgetCalculation::calculateCategory($state);

                                        $labelName = $kategoriName ?? 'Budget Category';
                                        $formattedTotal = 'Rp ' . number_format($total, 0, ',', '.');

                                        return "Total budget category {$labelName} : {$formattedTotal}";
                                    })
                                    ->schema([
                                        Select::make('id_kategori_item_anggaran')
                                            ->label('Budget kategori')
                                            ->options(function () {
                                                return KategoriItemAnggaran::orderBy('nama_kategori_item_anggaran')->pluck('nama_kategori_item_anggaran', 'id');
                                            })
                                            ->live()
                                            ->required(),
                                        Repeater::make('items')
                                            ->label('Budget item')
                                            ->reorderable(false)
                                            ->collapsed()
                                            ->live()
                                            ->itemLabel(function (array $state): ?string {
                                                // Ambil nama item dari model berdasarkan id yang dipilih
                                                $itemName = null;
                                                if (!empty($state['id_item_anggaran'])) {
                                                    $itemName = ItemAnggaran::where('id', $state['id_item_anggaran'])->first() ?? 'Nama item';
                                                }

                                                $total = BudgetCalculation::calculateItem($state);
                                                $labelName = $itemName->nama_item_anggaran ?? 'Budget item';
                                                $formattedTotal = 'Rp ' . number_format($total, 0, ',', '.');
                                                return "{$labelName} : {$formattedTotal}";
                                            })
                                            ->defaultItems(1)
                                            ->collapsible()
                                            ->addActionLabel('Tambah budget item')
                                            ->live()
                                            ->schema([
                                                Group::make()->schema([
                                                    Select::make('id_item_anggaran')
                                                        ->label('Budget item')
                                                        ->options(function (Get $get) {
                                                            $idKategori = $get('../../id_kategori_item_anggaran');
                                                            if (! $idKategori) {
                                                                return [];
                                                            }
                                                            return ItemAnggaran::where('kategori_item_anggaran_id', $idKategori)->orderBy('nama_item_anggaran')->pluck('nama_item_anggaran', 'id');
                                                        })
                                                        ->required()
                                                        ->live()
                                                        ->afterStateUpdated(function ($state, Set $set) {
                                                            $item = ItemAnggaran::find($state);
                                                            $harga = $item?->budget_item_anggaran ?? 0;

                                                            $set('budgetLine', [[
                                                                'harga_satuan' => $harga,
                                                                'q1_kuantitas' => 1,
                                                                'id_satuan_kuantitas' => null,
                                                                'q2_frekuensi' => 1,
                                                                'id_satuan_frekuensi' => null,
                                                                'q3_volume' => 1,
                                                                'id_satuan_volume' => null,
                                                            ]]);
                                                        })

                                                ]),
                                                Repeater::make('budgetLine')
                                                    ->label('Budget line')
                                                    ->reorderable(false)
                                                    ->addActionLabel('Tambah budget line')
                                                    ->live()
                                                    ->collapsed()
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
                                                                if (!$item || $item->budget_item_anggaran == 0) return;

                                                                $originalPrice = (float) $item->budget_item_anggaran;
                                                                $maxAllowed = $originalPrice * 1.20; // Batas atas 20%
                                                                $currentInput = (float) $state;

                                                                if ($currentInput > $maxAllowed) {
                                                                    // 1. Kembalikan ke nilai maksimal yang diizinkan
                                                                    $set('harga_satuan', $maxAllowed);

                                                                    // 2. Kirim Notifikasi Warning (Mirip modal/hover alert di Filament)
                                                                    Notification::make()
                                                                        ->title('Batas Perubahan Terlampaui')
                                                                        ->body('Budget rate tidak boleh melebihi 20% dari Standar Rate. Budget rate otomatis disesuaikan ke Rp ' . number_format($maxAllowed, 0, ',', '.'))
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
                                                TextEntry::make('total_item')
                                                    ->hiddenLabel()
                                                    ->disabled()
                                                    ->reactive()
                                                    ->color('gray')
                                                    ->state(function (Get $get) {

                                                        $itemId = $get('id_item_anggaran');
                                                        $itemName = '';
                                                        if ($itemId) {
                                                            $item = ItemAnggaran::find($itemId);
                                                            $itemName = $item?->nama_item_anggaran ?? '';
                                                        }

                                                        // Hitung total event
                                                        $total = BudgetCalculation::calculateItem($get());

                                                        return "Total budget item {$itemName}: Rp " . number_format($total, 0, ',', '.');
                                                    })
                                            ])
                                            ->columnSpanFull(),
                                        TextEntry::make('total_kategori')
                                            ->hiddenLabel()
                                            ->disabled()
                                            ->reactive()
                                            ->color('info')
                                            ->state(function (Get $get) {

                                                $kategoriId = $get('id_kategori_item_anggaran');

                                                // Ambil nama event
                                                $kategoriName = '';
                                                if ($kategoriId) {
                                                    $kategori = KategoriItemAnggaran::find($kategoriId);
                                                    $kategoriName = $kategori?->nama_kategori_item_anggaran ?? '';
                                                }

                                                // Hitung total event
                                                $total = BudgetCalculation::calculateCategory($get());

                                                return "Total budget category {$kategoriName}: Rp " . number_format($total, 0, ',', '.');
                                            })
                                    ]),
                                TextEntry::make('total_event')
                                    ->hiddenLabel()
                                    ->disabled()
                                    ->reactive()
                                    ->color('primary')
                                    ->state(function (Get $get) {

                                        $eventId = $get('id_tanggal_pelaksanaan_kegiatan');

                                        // Ambil nama event
                                        $namaEvent = '';
                                        if ($eventId) {
                                            $event = TanggalPelaksanaanKegiatan::find($eventId);
                                            $namaEvent = $event?->nama_event_dengan_tanggal ?? '';
                                        }

                                        // Hitung total event
                                        $total = BudgetCalculation::calculateEvent($get());

                                        return "Total budget event {$namaEvent}: Rp " . number_format($total, 0, ',', '.');
                                    })


                            ])
                            ->cloneable()
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
                Section::make('Total budget project')
                    ->schema([
                        TextEntry::make('grand_total_display')
                            ->hiddenLabel()
                            ->money('IDR')
                            ->state(function (Get $get) {
                                return BudgetCalculation::calculateGrandTotal(
                                    $get('tanggalPelaksanaanKegiatan') ?? []
                                );
                            })
                    ])->columnSpanFull(),
            ]);
    }
}
