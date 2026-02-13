<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Schemas;

use App\Models\AnggaranProgramKerja;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class PengajuanPencairanAnggaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([
                    Group::make()->schema([
                        Select::make('id_program_kerja')
                            ->label('Program Kerja')
                            ->searchable()
                            ->options(function () {
                                $user = auth()->user();
                                $query = \App\Models\ProgramKerja::query();

                                if (
                                    $user->hasRole(['PIC'])
                                ) {
                                    $query->whereHas('aktor.employee', function ($q) {
                                        $q->where('user_id', Auth::user()->id);
                                    });
                                }

                                // Only show user's organization unless SUPER_ADMIN
                                if (
                                    ! $user->hasRole(['SUPER_ADMIN', 'PLH', 'PIC'])
                                ) {
                                    $query->where('id_organization', $user->id_organization);
                                }

                                return $query->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                            })
                            ->required()
                            ->live(),
                        DatePicker::make('tanggal_dibutuhkan')
                            ->required(),
                    ])->columns(2),
                ])->columnSpanFull(),
                Section::make()->schema([
                    Group::make()->schema([
                        TextInput::make('keterangan_kebutuhan_anggaran'),
                        TextInput::make('jumlah_pengajuan_pencairan_anggaran')
                            ->label('Jumlah anggaran yang diperlukan')
                            ->prefix('Rp ')
                            ->placeholder('0')
                            ->required()
                            ->numeric(),
                    ])->columns(2),
                ])->columnSpanFull(),
                Section::make('Kategori item anggaran')->schema([
                    Repeater::make('kategoriItemAnggaranPengajuanPencairanAnggaran')
                        ->hiddenLabel()
                        ->relationship()
                        ->createItemButtonLabel('Tambah kategori anggaran')
                        ->schema([
                            Select::make('id_kategori_item_anggaran')
                                ->label('Kategori item anggaran')
                                ->options(function (Get $get) {
                                    $programId = $get('../../id_program_kerja');

                                    if (! $programId) {
                                        return [];
                                    }

                                    return AnggaranProgramKerja::with('itemAnggaran.kategoriItemAnggaran')
                                        ->where('id_program_kerja', $programId)
                                        ->get()
                                        ->mapWithKeys(function ($apk) {
                                            $kategori = $apk->itemAnggaran->kategoriItemAnggaran ?? null;

                                            if (! $kategori) {
                                                return [];
                                            }

                                            return [
                                                $kategori->id => $kategori->nama_kategori_item_anggaran,
                                            ];
                                        })
                                        ->unique()
                                        ->all();
                                })
                                ->disabled(fn(Get $get) => blank($get('../../id_program_kerja')))
                                ->required(),
                        ]),
                ])->columnSpanFull(),
                Section::make('Jenis pembayaran')->schema([
                    Select::make('jenis_pencairan_anggaran')
                        ->options([
                            'Transfer Langsung' => 'Transfer langsung',
                            'Transfer PIC' => 'Transfer PIC',
                            'Cash' => 'Cash',
                        ])
                        ->live()
                        ->afterStateUpdated(
                            fn(Select $component) => $component
                                ->getContainer()
                                ->getComponent('dynamicTypeFields')
                                ->getChildSchema()
                                ->fill()
                        )
                        ->required(),
                    Group::make()
                        ->relationship('ifJenisPengajuanPencairanAnggaranIsTransfer')
                        ->schema(fn(Get $get): array => match ($get('jenis_pencairan_anggaran')) {
                            'Transfer Langsung', 'Transfer PIC' => [
                                TextInput::make('nama_bank')
                                    ->label('Nama bank')
                                    ->required(),

                                TextInput::make('atas_nama')
                                    ->label('Atas nama')
                                    ->required(),

                                TextInput::make('no_rekening')
                                    ->label('Nomor rekening')
                                    ->numeric()
                                    ->required(),
                            ],
                            default => [],
                        })
                        ->columns(3)
                        ->key('dynamicTypeFields'),
                ])->columnSpanFull(),
            ]);
    }
}
