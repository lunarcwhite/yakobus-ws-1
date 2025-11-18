<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use App\Models\AnggaranProgramKerja;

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
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->createItemButtonLabel('Tambah kategori anggaran')
                        ->schema([
                            Select::make('id_kategori_item_anggaran')
                                ->label('Kategori item anggaran')
                                ->options(function (Get $get) {
                                    $programKerjaId = $get('id_program_kerja');
                                    return AnggaranProgramKerja::where('id_program_kerja', $programKerjaId)
                                        ->pluck('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran', 'id')
                                        ->toArray();
                                })
                                ->required(),
                            ])
                ])->columnSpanFull(),
                Section::make('Jenis pembayaran')->schema([
                    Select::make('jenis_pencairan_anggaran')
                    ->options([
                        'Transfer Langsung' => 'Transfer langsung',
                        'Transfer PIC' => 'Transfer PIC',
                        'Cash' => 'Cash',
                    ])
                    ->live()
                    ->afterStateUpdated(fn (Select $component) => $component
                    ->getContainer()
                    ->getComponent('dynamicTypeFields')
                    ->getChildSchema()
                    ->fill())
                    ->required(),
                        Group::make()
                            ->schema(fn (Get $get): array => match ($get('jenis_pencairan_anggaran')) {
                                'Transfer Langsung' => [
                                    TextInput::make('nama_bank')
                                        ->label('Nama bank'),
                                    TextInput::make('atas_nama')
                                        ->label('Atas nama'),
                                    TextInput::make('no_rekening')
                                        ->label('Nomor rekening')
                                        ->numeric(),
                                ],
                                'Transfer PIC' => [
                                    TextInput::make('nama_bank')
                                        ->label('Nama bank'),
                                    TextInput::make('atas_nama')
                                        ->label('Atas nama'),
                                    TextInput::make('no_rekening')
                                        ->label('Nomor rekening')
                                        ->numeric(),
                                ],
                                default => [],
                        })->columns(3)
                    ->key('dynamicTypeFields')
                ])->columnSpanFull(),
            ]);    
    }
}
