<?php

namespace App\Filament\Resources\DaftarKebutuhans\Schemas;

use App\Models\ProgramKerja;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Request;

class DaftarKebutuhanForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');
        return $schema
            ->components([
                Section::make('Project')->schema([
                    Select::make('id_program_kerja')
                        ->hiddenLabel()
                        ->searchable()
                        ->relationship('programKerja', 'nama_program_kerja')
                        ->getOptionLabelFromRecordUsing(
                            fn($record) => $record->nama_program_kerja ?? '—'
                        )
                        ->preload()
                        ->live()
                        ->default($recordId)
                        ->disabled($recordId !== null)
                        ->dehydrated(true)
                        ->required()
                        ->native(false),
                ])->columnSpanFull(),
                Section::make('Daftar kebutuhan')
                    ->schema([
                        Repeater::make('itemAnggaran')
                            ->reorderable(false)
                            ->label('Item anggaran')
                            ->addActionLabel('Tambah kebutuhan dengan item anggaran berbeda')
                            ->schema([
                                Select::make('id_item_anggaran')
                                    ->label('Item anggaran')
                                    ->options(function (callable $get) {
                                        $programKerjaId = $get('../../id_program_kerja');

                                        if (!$programKerjaId) {
                                            return [];
                                        }

                                        // Ambil ProgramKerja beserta AnggaranProgramKerja dan relasi ItemAnggaran
                                        $programKerja = ProgramKerja::with('anggaranProgramKerja.itemAnggaran')
                                            ->find($programKerjaId);

                                        if (!$programKerja) {
                                            return [];
                                        }

                                        // Map AnggaranProgramKerja menjadi array [id => nama_item_anggaran]
                                        return $programKerja->anggaranProgramKerja->mapWithKeys(function ($anggaran) {
                                            return [$anggaran->id => $anggaran->itemAnggaran->nama_item_anggaran ?? '-'];
                                        })->toArray();
                                    }),
                                Repeater::make('daftarKebutuhan')
                                    ->hiddenLabel()
                                    ->reorderable(false)
                                    ->addActionLabel('Tambah kebutuhan')
                                    ->schema([
                                        TextInput::make('kebutuhan')
                                            ->live(),
                                        TextInput::make('jumlah')
                                            ->numeric(),
                                        Select::make('id_satuan_kuantitas')
                                            ->label('Satuan')
                                            ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                            ->createOptionForm([
                                                TextInput::make('satuan_kuantitas')
                                                    ->label('Satuan')
                                                    ->required(),
                                            ])
                                            ->native(false),
                                        TextInput::make('keterangan'),
                                        Select::make('id_penyedia_kebutuhan')
                                            ->label('Penyedia kebutuhan')
                                            ->relationship('penyediaKebutuhan', 'penyedia_kebutuhan')
                                            ->createOptionForm([
                                                TextInput::make('penyedia_kebutuhan')
                                                    ->label('Penyedia kebutuhan')
                                                    ->required(),
                                            ])
                                            ->native(false),
                                        Select::make('id_klasifikasi_kebutuhan')
                                            ->label('Klasifikasi kebutuhan')
                                            ->relationship('klasifikasiKebutuhan', 'klasifikasi_kebutuhan')
                                            ->createOptionForm([
                                                TextInput::make('klasifikasi_kebutuhan')
                                                    ->label('Klasifikasi kebutuhan')
                                                    ->required(),
                                            ])
                                            ->native(false),
                                        DatePicker::make('tanggal_mulai_dibutuhkan'),
                                        DatePicker::make('tanggal_selesai_dibutuhkan'),
                                        Select::make('kategori')
                                            ->label('Kategori')
                                            ->options([
                                                'Kebutuhan umum' => 'Kebutuhan umum',
                                                'Kebutuhan khusus' => 'Kebutuhan khusus',
                                            ])
                                            ->native(false),
                                        TextInput::make('aktivitas'),
                                        TextInput::make('kelompok'),
                                    ])
                                    ->columns(4)
                                    ->itemNumbers()
                                    ->itemLabel(fn(array $state): ?string => $state['kebutuhan'] . ' - Kebutuhan ke ' ?? 'Kebutuhan ke - '),
                            ]),
                    ])->columnSpanFull(),
            ]);
    }
}
