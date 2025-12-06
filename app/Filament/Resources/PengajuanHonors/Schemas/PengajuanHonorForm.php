<?php

namespace App\Filament\Resources\PengajuanHonors\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class PengajuanHonorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('')->schema([
                    Group::make()->schema([

                        Select::make('id_program_kerja')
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

                                if (
                                    ! $user->hasRole(['SUPER_ADMIN', 'PLH'])
                                ) {
                                    $query->where('id_organization', $user->id_organization);
                                }

                                return $query->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                            })
                            ->label('Program Kerja')
                            ->preload()
                            ->searchable()
                            ->required(),
                        Select::make('id_employee')
                            ->label('Pegawai')
                            ->relationship('employee', 'nama')
                            ->preload()
                            ->searchable()
                            ->required(),
                    ])->columns(2),
                    Group::make()->schema([

                        TextInput::make('kegiatan'),
                        Select::make('bulan')->options([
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
                        ]),
                        DatePicker::make('tanggal_mulai_kegiatan')
                            ->label('Tanggal Mulai')
                            ->required(),

                        DatePicker::make('tanggal_selesai_kegiatan')
                            ->label('Tanggal Selesai')
                            ->required(),

                    ])->columns(2),
                    Group::make()->schema([

                        TextInput::make('jumlah_frekuensi')
                            ->label('Jumlah Frekuensi')
                            ->required()
                            ->live(debounce: 400)
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                $harga = (int) $get('anggaran_per_kegiatan');
                                $set('total', $state * $harga);
                            })
                            ->numeric(),
                        Select::make('id_satuan_frekuensi')
                            ->label('Satuan Frekuensi')
                            ->searchable()
                            ->preload()
                            ->relationship('satuanFrekuensi', 'satuan_frekuensi')
                            ->createOptionModalHeading('Tambah Satuan Frekuensi')
                            ->createOptionForm([
                                TextInput::make('satuan_frekuensi')->required()->label('Satuan Frekuensi'),
                            ])
                            ->required(),

                    ])->columns(2),
                    TextInput::make('anggaran_per_kegiatan')

                        ->label('Anggaran Per Kegiatan')
                        ->required()
                        ->prefix('Rp ')
                        ->numeric()
                        ->live(debounce: 400)
                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                            $qty = (int) $get('jumlah_frekuensi');
                            $set('total', $qty * $state);
                        }),
                    TextInput::make('total')
                        ->label('Total')
                        ->required()
                        ->prefix('Rp ')
                        ->numeric()
                        ->readOnly(),
                    Textarea::make('catatan')
                        ->rows(3)
                        ->columnSpanFull(),
                ])
                    ->columnSpanFull(),

            ]);
    }
}
