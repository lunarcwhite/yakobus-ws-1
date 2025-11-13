<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use App\Models\Organization;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;

class ProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema

            ->components([
                Wizard::make([
                    Step::make('Program Kerja')->schema([
                        Section::make('Program Kerja')->schema([
                            Group::make()->schema([

                                Select::make('id_tahun_pelajaran')
                                    ->label('Tahun Pelajaran')
                                    ->searchable()
                                    ->preload()
                                    ->relationship('tahunPelajaran', 'tahun_pelajaran')
                                    ->required(),

                                Select::make('id_bidang')
                                    ->label('Bidang')
                                    ->searchable()
                                    ->preload()
                                    ->relationship(
                                        name: 'bidang',
                                        titleAttribute: 'nama_bidang',
                                        modifyQueryUsing: function ($query) {
                                            $user = auth()->user();

                                            if ($user && $user->id_organization && ! $user->hasRole('SUPER_ADMIN')) {
                                                $query->whereHas('unit', function ($q) use ($user) {
                                                    $q->where('organization.id', $user->id_organization);
                                                });
                                            }

                                        }
                                    )
                                    ->required(),
                                // Select::make('id_organization')
                                //     ->label('Unit')
                                //     ->searchable()
                                //     ->preload()
                                //     ->relationship('organization', 'nama_organization')
                                //     ->required(),
                            ])->columns(2),
                            // TextInput::make('kode_program_kerja')
                            //     ->required(),
                            Group::make()->schema([

                                Group::make()->schema([

                                    // TextInput::make('kode_program_kerja')
                                    //     ->label('Kode Program Kerja')
                                    //     ->required(),

                                    TextInput::make('nama_program_kerja')
                                        ->label('Nama Program Kerja')
                                        ->required(),

                                    DatePicker::make('tanggal_mulai_rentang_program')
                                        ->label('Tanggal Mulai Rentang Program')
                                        ->required(),
                                    DatePicker::make('tanggal_selesai_rentang_program')
                                        ->label('Tanggal Selesai Rentang Program')
                                        ->required(),
                                ]),
                                Group::make()->schema([
                                    Textarea::make('latar_belakang_kebutuhan_isu')
                                        ->rows(5)
                                        ->label('Latar Belakang Kebutuhan Isu')
                                        ->required(),

                                    Textarea::make('latar_belakang_konteks')
                                        ->label('Latar Belakang Konteks')
                                        ->rows(5)
                                        ->required(),

                                ]),
                            ])->columns(2),
                            TextInput::make('kriteria_sasaran_peserta')
                                ->label('Kriteria Sasaran Peserta')
                                ->required(),

                            // Repeater::make('tanggal_pelaksanaan_kegiatan')
                            //     ->createItemButtonLabel('Tambah Tanggal Pelaksanaan Kegiatan')
                            //     ->label('Tanggal Pelaksanaan Kegiatan')
                            //     ->relationship('tanggalPelaksanaanKegiatan')
                            //     ->schema([
                            //         DatePicker::make('tanggal_mulai_kegiatan')
                            //             ->label('Tanggal Mulai')
                            //             ->required(),
                            //         DatePicker::make('tanggal_selesai_kegiatan')
                            //             ->label('Tanggal Selesai')
                            //             ->required(),
                            //     ]),

                            // Select::make('status_approval')
                            //     ->label('Status Approval')
                            //     ->options([
                            //         0 => 'Under Review',
                            //         1 => 'Approved',
                            //         2 => 'Butuh Revisi',
                            //     ])
                            //     ->hiddenOn('create')
                            //     ->required()
                            //     ->default(0),
                        ])->columnSpanFull(),
                    ]),
                    Step::make('Outcome')
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('outcomes')
                                    ->label('Outcome')
                                    ->relationship()
                                    ->createItemButtonLabel('Tambah Outcome')
                                    ->schema([
                                        TextInput::make('outcome')->required()->label('Outcome'),
                                        Textarea::make('keterangan')->rows(3)->nullable(),
                                        Repeater::make('outputOutcome')
                                            ->hiddenLabel()
                                            ->relationship()
                                            ->schema([
                                                TextInput::make('output_outcome')->required()->label('Output Outcome'),
                                                Textarea::make('keterangan')->rows(3)->nullable(),
                                            ])
                                            ->createItemButtonLabel('Tambah Output'),
                                    ]),
                            ])->columnSpanFull(),
                        ]),
                    Step::make('Sasaran Peserta')->schema([
                        Repeater::make('sasaran_Peserta')
                            ->createItemButtonLabel('Tambah Sasaran Peserta')
                            ->label('Sasaran Peserta')
                            ->relationship('sasaranPeserta')
                            ->schema([
                                TextInput::make('jumlah_peserta')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->required(),
                                TextInput::make('satuan_peserta')->required()->label('Satuan'),
                                // ...
                            ]),

                    ]),
                    Step::make('Aktivitas Kunci')
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('aktivitasKunci')
                                    ->label('Aktivitas Kunci')
                                    ->relationship()
                                    ->createItemButtonLabel('Tambah Aktivitas Kunci')
                                    ->schema([
                                        Group::make()->schema([
                                            Select::make('id_fase_aktifitas')
                                                ->label('Fase')
                                                ->searchable()
                                                ->preload()
                                                ->relationship('faseAktifitas', 'fase')
                                                ->required(),
                                            TextInput::make('aktivitas_kunci')->required()->label('Aktivitas Kunci'),
                                        ])->columns(2),

                                        Textarea::make('output_kunci')->rows(3)->label('Output Kunci')->required(),
                                        Textarea::make('keterangan')->rows(3)->nullable(),
                                    ]),
                            ])->columnSpanFull(),
                        ]),

                    Step::make('Aktor')
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('aktor')
                                    ->label('Aktor')
                                    ->relationship()
                                    ->createItemButtonLabel('Tambah Aktor')
                                    ->schema([
                                        Group::make()->schema([
                                            Select::make('id_employee')
                                                ->relationship('employee', 'nama')
                                                ->label('Pegawai')
                                                ->searchable()
                                                ->preload()
                                                ->required(),
                                            Select::make('id_darci')
                                                ->relationship('darci', 'darci')
                                                ->label('RACI')
                                                ->searchable()
                                                ->preload()
                                                ->required(),

                                            TextInput::make('unit_bagian_terkait')
                                                ->label('Unit Bagian Terkait')
                                                ->required()
                                                ->suffixAction(
                                                    Action::make('pickOrganization')
                                                        ->icon('heroicon-o-building-office-2')
                                                        ->modalHeading('Pilih Unit / Bagian')
                                                        ->modalSubmitActionLabel('Pilih')
                                                        ->modalWidth('lg')
                                                        ->form([
                                                            Select::make('organization_id')
                                                                ->label('Pilih Organisasi')
                                                                ->options(
                                                                    Organization::where('nama_organization', '!=', 'SUPER_ADMIN')
                                                                        ->pluck('nama_organization', 'id')
                                                                        ->toArray()
                                                                )
                                                                ->searchable()
                                                                ->required(),
                                                        ])
                                                        ->action(function (array $data, callable $set) {
                                                            $org = Organization::find($data['organization_id']);
                                                            if ($org) {
                                                                $set('unit_bagian_terkait', $org->nama_organization);
                                                            }
                                                        })
                                                ),
                                        ])->columns(3),
                                        Select::make('id_peran')
                                            ->relationship('peran', 'peran')
                                            ->label('Peran')
                                            ->createOptionModalHeading('Tambah Peran')
                                            ->createOptionForm([
                                                TextInput::make('peran')->required()->label('Peran'),
                                            ])
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                        TextInput::make('keterangan')
                                            ->label('Keterangan')
                                            ->nullable(),
                                    ]),

                            ])->columnSpanFull(),
                        ]),

                ])
                    ->columnSpanFull(),
            ]);
    }
}
