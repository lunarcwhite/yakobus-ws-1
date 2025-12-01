<?php

namespace App\Filament\Resources\DaftarKebutuhans\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Repeater\TableColumn;
use Illuminate\Support\Facades\Request;

class DaftarKebutuhanForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');
        return $schema
            ->components([
                Section::make('Program kerja')->schema([
                    Select::make('id_program_kerja')
                        ->hiddenLabel()
                        ->searchable()
                        ->relationship('programKerja', 'nama_program_kerja')
                        ->preload()
                        ->default($recordId)
                        ->disabled($recordId !== null)
                        ->dehydrated(true)
                        ->required()
                        ->native(false),
                ])->columnSpanFull(),
                Section::make('Daftar kebutuhan')->schema([
                    Repeater::make('daftarKebutuhan')
                        ->hiddenLabel()
                        ->reorderable(false)
                        ->createItemButtonLabel('Tambah kebutuhan')
                        ->schema([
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
                    ->itemLabel(fn (array $state): ?string => $state['kebutuhan'] . ' - Kebutuhan ke ' ?? 'Kebutuhan ke - '),
                ])->columnSpanFull()
            ]);
    }
}
