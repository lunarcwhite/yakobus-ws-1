<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use App\Models\Darci;
use App\Models\FaseAktifitas;
use App\Models\KepalaUnit;
use App\Models\Organization;
use App\Models\Peran;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {

        return $schema

            ->components([
                Wizard::make([
                    Step::make('Program Kerja')
                        ->icon(Heroicon::Briefcase)
                        ->completedIcon(Heroicon::Briefcase)
                        ->schema([
                            Section::make('Program Kerja')->schema([
                                Group::make()->schema([
                                    Select::make('id_tahun_pelajaran')
                                        ->label('Tahun Pelajaran')
                                        ->relationship('tahunPelajaran', 'tahun_pelajaran')
                                        ->required(),
                                    Select::make('programOrganization')
                                        ->relationship('programOrganization', 'nama_organization')
                                        ->label('Unit yang Terlibat')
                                        ->placeholder('Pilih unit')
                                        ->searchable()
                                        ->preload()
                                        ->multiple()
                                        ->default(function () {
                                            $user = auth()->user();

                                            return $user?->id_organization ? [$user->id_organization] : [];
                                        })
                                        ->required(),
                                    Select::make('id_bidang')
                                        ->label('Bidang')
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
                                ])->columns(3),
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

                                    ]),

                                ])->columns(1),
                                Group::make()->schema([
                                    Textarea::make('latar_belakang_kebutuhan_isu')
                                        ->rows(5)
                                        ->label('Latar Belakang Kebutuhan Isu')
                                        ->required(),

                                    Textarea::make('latar_belakang_konteks')
                                        ->label('Latar Belakang Konteks')
                                        ->rows(5)
                                        ->required(),

                                ])->columns(2),
                                TextInput::make('kriteria_sasaran_peserta')
                                    ->label('Kriteria Sasaran Peserta')
                                    ->required(),
                                Select::make('id_tujuan_strategis')
                                    ->label('Tujuan strategis program kerja')
                                    ->relationship('tujuanStrategis', 'tujuan_strategis')
                                    ->required(),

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
                                Checkbox::make(name: 'proker_pembinaan')
                                    ->label('Program kerja termasuk program pembinaan dan pengembangan HR?')
                            ])->columnSpanFull(),
                        ]),
                    Step::make('Outcome')
                        ->icon(Heroicon::ArrowDownCircle)
                        ->completedIcon(Heroicon::ArrowDownCircle)
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('outcomes')
                                    ->label('Outcome')
                                    ->relationship()
                                    ->createItemButtonLabel('Tambah Outcome')
                                    ->schema([
                                        TextInput::make('outcome')
                                            ->required()
                                            ->live()
                                            ->label('Outcome'),

                                        // Textarea::make('keterangan')
                                        //     ->rows(3)
                                        //     ->placeholder('opsional')
                                        //     ->nullable(),
                                        Repeater::make('indikatorOutcome')
                                            ->label('Indikator outcome')
                                            ->relationship()
                                            ->addActionLabel('Tambah indikator outcome')
                                            ->table([
                                                TableColumn::make('Indikator outcome'),
                                            ])
                                            ->schema([
                                                TextInput::make('indikator_outcome')
                                                    ->required()
                                                    ->hiddenLabel(),
                                            ]),

                                        // nested repeater in grid form
                                        Repeater::make('outputOutcome')
                                            ->label('Output Kunci')
                                            ->relationship()
                                            ->createItemButtonLabel('Tambah Output Kunci')
                                            ->columns(3)
                                            ->table([
                                                TableColumn::make('Target Output Kunci'),
                                                TableColumn::make('Satuan Output Kunci'),
                                                // TableColumn::make('Keterangan'),
                                            ])
                                            ->schema([
                                                Textarea::make('target')
                                                    ->required()
                                                    ->rows(3)
                                                    ->placeholder('100%')
                                                    ->hiddenLabel(),
                                                Textarea::make('output_outcome')
                                                    ->required()
                                                    ->rows(3)
                                                    ->hiddenLabel(),
                                                // Textarea::make('keterangan')
                                                //     ->placeholder('opsional')
                                                //     ->hiddenLabel()
                                                //     ->rows(3)
                                                //     ->nullable(),
                                            ]),
                                    ])
                                    ->itemNumbers()
                                    ->itemLabel(fn (array $state): ?string => $state['outcome'].' - Outcome ke ' ?? 'Outome ke - '),
                            ])->columnSpanFull(),
                        ]),
                    Step::make('Tanggal Pelaksanaan Kegiatan')
                        ->icon(Heroicon::CalendarDays)
                        ->completedIcon(Heroicon::CalendarDays)
                        ->schema([
                            Group::make()->schema([
                                DatePicker::make('tanggal_mulai_rentang_program')
                                    ->label('Tanggal Mulai Rentang Program')
                                    ->required(),
                                DatePicker::make('tanggal_selesai_rentang_program')
                                    ->label('Tanggal Selesai Rentang Program')
                                    ->required(),
                            ])->columns(2),
                            Repeater::make('tanggal_pelaksanaan_kegiatan')
                                ->createItemButtonLabel('Tambah Tanggal Pelaksanaan Kegiatan')
                                ->label('Tanggal Pelaksanaan Kegiatan')
                                ->relationship('tanggalPelaksanaanKegiatan')
                                ->schema([
                                    TextInput::make('nama_kegiatan')
                                        ->placeholder('opsional')
                                        ->label('Nama Kegiatan')
                                        ->live(),
                                    Group::make()->schema([

                                        DateTimePicker::make('tanggal_mulai_kegiatan')
                                            ->seconds(false)
                                            ->label('Tanggal Mulai')
                                            ->required(),
                                        DateTimePicker::make('tanggal_selesai_kegiatan')
                                            ->label('Tanggal Selesai')
                                            ->seconds(false)
                                            ->required(),
                                    ])->columns(2),
                                ])
                                ->itemNumbers()
                                ->itemLabel(fn (array $state): ?string => $state['tanggal_mulai_kegiatan'].' - Tanggal mulai pelaksanaan kegiatan ke ' ?? 'Tanggal mulai pelaksanaan kegiatan ke - '),
                        ]),
                    Step::make('Sasaran Peserta')
                        ->icon(Heroicon::UserGroup)
                        ->completedIcon(Heroicon::UserGroup)
                        ->schema([
                            Repeater::make('sasaran_Peserta')
                                ->createItemButtonLabel('Tambah Sasaran Peserta')
                                ->label('Sasaran Peserta')
                                ->relationship('sasaranPeserta')
                                ->columns(3)
                                ->schema([
                                    TextInput::make('jumlah_peserta')
                                        ->label('Jumlah')
                                        ->numeric()
                                        ->required()
                                        ->live(),
                                    Select::make('id_satuan_peserta')
                                        ->relationship('satuanPeserta', 'satuan_peserta')
                                        ->createOptionModalHeading('Tambah Satuan Peserta')
                                        ->createOptionForm([
                                            TextInput::make('satuan_peserta')->required()->label('Satuan Peserta'),
                                        ])
                                        ->required()
                                        ->preload()
                                        ->searchable()
                                        ->label('Satuan Peserta'),
                                    Select::make('id_jenjang')
                                        ->relationship('jenjang', 'jenjang')
                                        ->createOptionModalHeading('Tambah Jenjang')
                                        ->createOptionForm([
                                            TextInput::make('jenjang')->required(),
                                        ])
                                        ->required()
                                        ->preload()
                                        ->searchable()
                                        ->label('Jenjang Peserta'),
                                ])
                                ->itemNumbers()
                                ->itemLabel(fn (array $state): ?string => $state['jumlah_peserta'].' - Jumlah peserta ke - ' ?? 'Satuan peserta ke - '),
                        ]),
                    Step::make('Fase Program Kerja')
                        ->icon(Heroicon::ArrowPath)
                        ->completedIcon(Heroicon::ArrowPath)
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('faseProgramKerja')
                                    ->label('Fase Program Kerja')
                                    ->relationship()
                                    ->createItemButtonLabel('Tambah Fase Program Kerja')
                                    ->schema([
                                        Select::make('id_fase_aktifitas')
                                            ->options(
                                                FaseAktifitas::orderByRaw("FIELD(fase, 'Desain', 'Perencanaan', 'Persiapan', 'Pelaksanaan', 'Evaluasi')")
                                                    ->pluck('fase', 'id')
                                            )
                                            ->label('Fase')
                                            ->live(),
                                        // TextInput::make('keterangan')->placeholder('opsional')->nullable(),

                                        Repeater::make('aktivitasKunci')
                                            ->relationship()
                                            // ->columns(4)
                                            ->table([
                                                TableColumn::make('Aktivitas Kunci'),
                                                TableColumn::make('Output Aktivitas'),
                                                // TableColumn::make('Satuan Output Aktivitas'),
                                                // TableColumn::make('Keterangan'),
                                            ])
                                            ->schema([
                                                Textarea::make('aktivitas_kunci')
                                                    ->rows(2)
                                                    ->required()
                                                    ->label('Aktivitas Kunci')
                                                    ->live(),
                                                // ->columnSpan(2),
                                                // Textarea::make('target')
                                                //     ->rows(4)
                                                //     ->label('Target Output Aktivitas')
                                                //     ->placeholder('100%')
                                                //     ->required()
                                                //     ->columnSpan(1),
                                                Textarea::make('output_kunci')
                                                    ->rows(2)
                                                    ->label('Output Aktivitas')
                                                    ->required(),
                                                // ->columnSpan(2),
                                                // Textarea::make('keterangan')
                                                //     ->rows(2)
                                                //     ->nullable()
                                                //     ->placeholder('opsional')
                                                //     ->label('Keterangan')
                                                //     ->columnSpanFull(),
                                            ])
                                            ->label('Aktivitas Kunci')
                                            ->createItemButtonLabel('Tambah Aktivitas Kunci')
                                            ->itemNumbers()
                                            ->itemLabel(fn ($state): ?string => $state['aktivitas_kunci'].' - Aktivitas kunci ke ' ?? null),
                                    ])
                                    ->itemNumbers(),
                            ])->columnSpanFull(),
                        ]),

                    Step::make('Aktor')
                        ->icon(Heroicon::Star)
                        ->completedIcon(Heroicon::Star)
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('aktor')

                                    ->label('Aktor')
                                    ->relationship()
                                    ->afterStateHydrated(function (Repeater $component) {
                                        $state = $component->getState() ?? [];

                                        $indexData = 0;
                                        foreach ($state as $index => $item) {
                                            $indexData++;

                                            $state[$index]['is_locked'] = $indexData == 1;
                                            $state[$index]['is_locked2'] = $indexData == 2;
                                        }

                                        $component->state($state);
                                    })
                                    ->defaultItems(3)
                                    ->deleteAction(
                                        fn (Action $action) => $action
                                            ->action(function (array $arguments, Repeater $component): void {
                                                $items = $component->getState();
                                                $activeItem = $items[$arguments['item']];

                                                if ($activeItem['is_locked']) {
                                                    Notification::make()
                                                        ->danger()
                                                        ->title('Error')
                                                        ->body('Tidak dapat menghapus aktor wajib!')
                                                        ->send();
                                                } else {
                                                    unset($items[$arguments['item']]);
                                                    $component->state($items);
                                                }
                                            })
                                            ->hidden(function (array $arguments, Repeater $component) {
                                                $items = $component->getState();
                                                $activeItem = $items[$arguments['item']];

                                                return $activeItem['is_locked'];
                                            })
                                    )
                                    ->default(function () {
                                        $user = Auth::user();

                                        $orgName = optional($user->organization)->nama_organization;
                                        if (empty($orgName)) {
                                            $orgName = Organization::where('nama_organization', 'SUPER_ADMIN')->value('nama_organization');
                                        }

                                        $peran2Id = Peran::where('peran', 'PIC Program')
                                            ->value('id');

                                        $peranId = Peran::where('peran', 'Memastikan seluruh kegiatan berjalan sesuai desain, mengawasi pelaksanaan, serta menyetujui laporan akhir')
                                            ->value('id');

                                        $darciId = Darci::where('darci', 'Accountable')->value('id');
                                        $darci2Id = Darci::where('darci', 'Responsible')->value('id');

                                        $employeeId = null;

                                        if ($user->organization) {
                                            $employeeId = KepalaUnit::where('id_organization', $user->organization->id)
                                                ->value('id_employee');
                                        }

                                        return [
                                            [
                                                'id_employee' => $employeeId,
                                                'id_darci' => $darciId,
                                                'unit_bagian_terkait' => $orgName,
                                                'id_peran' => $peranId,
                                                'keterangan' => '',
                                                'is_locked' => true,
                                            ],
                                            [
                                                'id_employee' => '',
                                                'id_darci' => $darci2Id,
                                                'unit_bagian_terkait' => '',
                                                'id_peran' => $peran2Id,
                                                'keterangan' => '',
                                                'is_locked' => false,
                                                'is_locked2' => true,
                                            ],
                                            [
                                                'id_employee' => '',
                                                'id_darci' => '',
                                                'unit_bagian_terkait' => '',
                                                'id_peran' => '',
                                                'keterangan' => '',
                                            ],
                                        ];
                                    })
                                    ->createItemButtonLabel('Tambah Aktor')
                                    ->schema([
                                        Group::make()->schema([

                                            Hidden::make('is_locked2'),
                                            Hidden::make('is_locked'),
                                            Select::make('id_employee')

                                                ->relationship('employee', 'nama')
                                                ->label('Pegawai')
                                                ->searchable()
                                                ->disabled(fn ($get) => $get('is_locked') == true)
                                                ->dehydrated(true)
                                                ->preload()
                                                ->required(),
                                            Select::make('id_darci')
                                                ->options(function ($get) {
                                                    $isLocked = $get('is_locked');

                                                    return Darci::query()
                                                        ->when(! $isLocked, function ($query) {
                                                            $query->where('id', '!=', Darci::where('darci', 'Accountable')->value('id'));
                                                        })
                                                        ->pluck('darci', 'id');
                                                })
                                                ->label('RACI')
                                                ->searchable()
                                                ->disabled(fn ($get) => $get('is_locked') == true || $get('is_locked2') == true)
                                                ->dehydrated(true)
                                                ->preload()
                                                ->required(),

                                            TextInput::make('unit_bagian_terkait')
                                                ->label('Unit Bagian Terkait')
                                                ->required()
                                                ->disabled(fn ($get) => $get('is_locked') == true)
                                                ->dehydrated(true)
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
                                            ->disabled(fn ($get) => $get('is_locked') == true || $get('is_locked2') == true)
                                            ->dehydrated(true)
                                            ->createOptionModalHeading('Tambah Peran')
                                            ->createOptionForm([
                                                TextInput::make('peran')->required()->label('Peran'),
                                            ])
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                        TextInput::make('keterangan')
                                            ->label('Keterangan')
                                            ->placeholder('opsional')
                                            ->disabled(fn ($get) => $get('is_locked') == true)
                                            ->dehydrated(true)
                                            ->nullable(),
                                    ])
                                    ->itemNumbers(),
                            ])->columnSpanFull(),
                        ]),

                ])
                    ->skippable()
                    ->columnSpanFull(),
            ]);
    }
}
