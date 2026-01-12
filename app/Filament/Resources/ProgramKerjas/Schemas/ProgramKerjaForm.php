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
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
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
                // 1. Modal Konfirmasi Hapus Draft
                // Placeholder::make('draft_modal')
                //     ->view('filament.components.draft-clear-modal')
                //     ->columnSpanFull()
                //     ->hiddenLabel(),

                // 2. Status Indicator Draft (kanan atas, persistent)
                // Placeholder::make('draft_status')
                //     ->view('filament.components.draft-status-indicator')
                //     ->columnSpanFull()
                //     ->hiddenLabel(),

                // 3. Notifikasi Draft Tersimpan (kiri bawah, popup)
                Placeholder::make('draft_notification')
                    ->view('filament.components.draft-saved-notification')
                    ->columnSpanFull()
                    ->visible(fn ($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),

                // 4. Form Persistence Logic
                Placeholder::make('form_persistence')
                    ->view('filament.components.form-persistence')
                    ->columnSpanFull()
                    ->visible(fn ($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),

                // 5. Auto Submit Timer (kanan bawah, di atas notifikasi draft)
                // Placeholder::make('timer')
                //     ->view('filament.components.auto-submit-timer')
                //     ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                //     ->columnSpanFull()
                //     ->hiddenLabel(),
                Wizard::make([
                    Step::make('Project')
                        // ->description('Basic information about the project')
                        ->icon(Heroicon::Briefcase)
                        ->completedIcon(Heroicon::Briefcase)
                        ->schema([
                            Section::make('Project')->schema([
                                Group::make()->schema([
                                    Select::make('id_tahun_pelajaran')
                                        ->label('Tahun ajaran')
                                        ->relationship('tahunPelajaran', 'tahun_pelajaran'),
                                    Select::make('programOrganization')
                                        ->relationship('programOrganization', 'nama_organization')
                                        ->label('Unit/Division yang terlibat')
                                        ->placeholder('Pilih Unit/Division')
                                        ->searchable()
                                        ->preload()
                                        ->multiple()
                                        ->default(function () {
                                            $user = auth()->user();

                                            return $user?->id_organization ? [$user->id_organization] : [];
                                        }),
                                    // Select::make('id_bidang')
                                    //     ->label('Sector')
                                    //     ->relationship(
                                    //         name: 'bidang',
                                    //         titleAttribute: 'nama_bidang',
                                    //         modifyQueryUsing: function ($query) {
                                    //             $user = auth()->user();

                                    //             if ($user && $user->id_organization && ! $user->hasRole('SUPER_ADMIN')) {
                                    //                 $query->whereHas('unit', function ($q) use ($user) {
                                    //                     $q->where('organization.id', $user->id_organization);
                                    //                 });
                                    //             }
                                    //         }
                                    //     ),
                                    // Select::make('id_organization')
                                    //     ->label('Unit')
                                    //     ->searchable()
                                    //     ->preload()
                                    //     ->relationship('organization', 'nama_organization')
                                    //     ,
                                ])->columns(2),
                                // TextInput::make('kode_program_kerja')
                                //     ,
                                Group::make()->schema([
                                    Group::make()->schema([

                                        // TextInput::make('kode_program_kerja')
                                        //     ->label('Kode Program Kerja')
                                        //     ,

                                        TextInput::make('nama_program_kerja')
                                            // ->helperText('Use a clear and concise project name')
                                            ->label('Nama Project')
                                            ->required(),
                                    ]),

                                ])->columns(1),
                                Group::make()->schema([
                                    Textarea::make('latar_belakang_kebutuhan_isu')
                                        ->rows(5)
                                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                        ->label('Latar belakang kebutuhan / isu'),
                                    Textarea::make('latar_belakang_konteks')
                                        ->label('Latar belakang konteks')
                                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                        ->rows(5),

                                ])->columns(2),
                                TextInput::make('kriteria_sasaran_peserta')
                                    ->label('Kriteria Sasaran Peserta')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?'),
                                Select::make('id_tujuan_strategis')
                                    ->label('Project Strategic Objectives')
                                    ->relationship('tujuanStrategis', 'tujuan_strategis'),

                                // Select::make('status_approval')
                                //     ->label('Status Approval')
                                //     ->options([
                                //         0 => 'Under Review',
                                //         1 => 'Approved',
                                //         2 => 'Butuh Revisi',
                                //     ])
                                //     ->hiddenOn('create')
                                //
                                //     ->default(0),
                                Checkbox::make(name: 'proker_pembinaan')
                                    ->label('Project ini merupakan project pembinaan dan pengembangan Human Resource Unit/Division?')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?'),
                            ])->columnSpanFull(),
                        ]),
                    Step::make('Outcome')
                        // ->description('is the result of the project')
                        ->icon(Heroicon::ArrowDownCircle)
                        ->completedIcon(Heroicon::ArrowDownCircle)
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('outcomes')
                                    // ->hint('What are the final results you want to achieve?')
                                    ->itemLabel(fn (array $state): ?string => $state['outcome'] ?? 'Outcome baru') // Nama dinamis
                                    ->collapsible()
                                    ->label('Outcomes')
                                    ->relationship()
                                    ->createItemButtonLabel('Tambah Outcome')
                                    ->schema([
                                        TextInput::make('outcome')
                                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                            ->live()
                                            ->label('Outcome'),

                                        // Textarea::make('keterangan')
                                        //     ->rows(3)
                                        //     ->placeholder('opsional')
                                        //     ->nullable(),
                                        Repeater::make('indikatorOutcome')
                                            ->itemLabel(fn (array $state): ?string => $state['indikator_outcome'] ?? 'Indikator outcome baru') // Nama dinamis
                                            ->collapsible()
                                            ->label('Indikator outcome')
                                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                            ->relationship()
                                            ->addActionLabel('Tambah indikator outcome')
                                            ->table([
                                                TableColumn::make('Indikator outcome'),
                                            ])
                                            ->schema([
                                                TextInput::make('indikator_outcome')

                                                    ->hiddenLabel(),
                                            ]),

                                        // nested repeater in grid form
                                        Repeater::make('outputOutcome')
                                            ->label('Output kunci')
                                            ->relationship()
                                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                            ->createItemButtonLabel('Tambah output kunci')
                                            ->columns(3)
                                            ->table([
                                                TableColumn::make('Target output kunci'),
                                                TableColumn::make('Satuan output kunci'),
                                                // TableColumn::make('Keterangan'),
                                            ])
                                            ->schema([
                                                Textarea::make('target')

                                                    ->rows(3)
                                                    ->placeholder('100%')
                                                    ->hiddenLabel(),
                                                Textarea::make('output_outcome')

                                                    ->rows(3)
                                                    ->hiddenLabel(),
                                                // Textarea::make('keterangan')
                                                //     ->placeholder('opsional')
                                                //     ->hiddenLabel()
                                                //     ->rows(3)
                                                //     ->nullable(),
                                            ]),
                                    ]),
                            ])->columnSpanFull(),
                        ]),
                    Step::make('Tanggal Pelaksanaan Project')
                        ->description('Dimulai dari Design Phase sampai Reporting and Evaluation Phase')
                        ->icon(Heroicon::CalendarDays)
                        ->completedIcon(Heroicon::CalendarDays)
                        ->schema([
                            Group::make()->schema([
                                DatePicker::make('tanggal_mulai_rentang_program')
                                    ->label('Tanggal Mulai Project')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?'),
                                DatePicker::make('tanggal_selesai_rentang_program')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                    ->label('Tanggal Selesai Project'),
                            ])->columns(2),
                            Repeater::make('tanggal_pelaksanaan_kegiatan')
                                ->createItemButtonLabel('Tambah tanggal pelaksanaan event')
                                ->label('Tanggal pelaksanaan event')
                                ->relationship('tanggalPelaksanaanKegiatan')
                                ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                ->schema([
                                    TextInput::make('nama_kegiatan')
                                        ->placeholder('Opsional')
                                        ->label('Nama event')
                                        ->live(),
                                    Group::make()->schema([

                                        DateTimePicker::make('tanggal_mulai_kegiatan')
                                            ->seconds(false)
                                            ->label('Tanggal mulai event'),
                                        DateTimePicker::make('tanggal_selesai_kegiatan')
                                            ->label('Tanggal selesai event')
                                            ->seconds(false),
                                    ])->columns(2),
                                ])
                                ->itemNumbers()
                                ->itemLabel(fn (array $state): ?string => $state['tanggal_mulai_kegiatan'].' - Tanggal pelaksanaan event ' ?? 'Tanggal pelaksanaan event ke - '),
                        ]),
                    Step::make('Peserta Project')
                        ->icon(Heroicon::UserGroup)
                        ->completedIcon(Heroicon::UserGroup)
                        ->schema([
                            Repeater::make('sasaran_Peserta')
                                ->createItemButtonLabel('Tambah target peserta')
                                ->label('Target peserta')
                                ->relationship('sasaranPeserta')
                                ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                ->columns(3)
                                ->schema([
                                    TextInput::make('jumlah_peserta')
                                        ->label('Jumlah peserta')
                                        ->numeric()

                                        ->live(),
                                    Select::make('id_satuan_peserta')
                                        ->relationship('satuanPeserta', 'satuan_peserta')
                                        ->createOptionModalHeading('Peserta')
                                        ->createOptionForm([
                                            TextInput::make('satuan_peserta')->label('Peserta'),
                                        ])

                                        ->preload()
                                        ->searchable()
                                        ->label('Peserta'),
                                    Select::make('id_jenjang')
                                        ->relationship('jenjang', 'jenjang')
                                        ->createOptionModalHeading('Tambah jenjang peserta')
                                        ->createOptionForm([
                                            TextInput::make('jenjang'),
                                        ])

                                        ->preload()
                                        ->searchable()
                                        ->label('Jenjang peserta'),
                                ])
                                ->itemNumbers()
                                ->itemLabel(fn (array $state): ?string => $state['jumlah_peserta'].' - Peserta nomor - ' ?? 'Peserta nomor - '),
                        ]),
                    Step::make('Phase Project')
                        ->icon(Heroicon::ArrowPath)
                        ->completedIcon(Heroicon::ArrowPath)
                        ->schema(function () {
                            // 1. Ambil semua fase dengan urutan yang diinginkan
                            $fases = FaseAktifitas::orderByRaw("FIELD(fase, 'Design', 'Planning', 'Preparation', 'Implementation and Monitoring', 'Reporting and Evaluation')")
                                ->get();

                            $schema = [];

                            foreach ($fases as $fase) {
                                // 2. Buat Section untuk setiap fase agar tampilan terorganisir
                                $schema[] = Section::make("Phase: {$fase->fase}")
                                    // ->description("Activity of {$fase->fase} phase")
                                    ->collapsible()
                                    ->schema([
                                        // Gunakan Repeater hanya untuk Aktivitas-nya saja
                                        Repeater::make("aktivitas_fase_{$fase->id}")
                                            // Jika ingin menyimpan ke relasi, kita gunakan state path manual atau helper
                                            ->label("Daftar activity dari - {$fase->fase} phase")
                                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                            ->addActionLabel("Tambah activity {$fase->fase} phase")
                                            ->schema([
                                                Hidden::make('id'),

                                                Textarea::make('aktivitas_kunci')
                                                    ->label('Activity')
                                                    ->rows(2),
                                                Textarea::make('output_kunci')
                                                    ->label('Output Activity')
                                                    ->rows(2),
                                                // Hidden field untuk menyimpan ID Fase agar tahu aktivitas ini milik fase mana
                                                Hidden::make('id_fase_aktifitas')
                                                    ->default($fase->id),
                                            ])
                                            ->dehydrated(true)
                                            ->itemNumbers()
                                            ->columns(2),
                                    ]);
                            }

                            return $schema;
                        }),

                    Step::make('Aktor (RACI)')
                        ->description('Aktor yang terlibat')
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
                                                        ->body('Tidak bisa menghapus aktor ini!')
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

                                        $peran2Id = Peran::where('peran', 'PIC Project')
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
                                    ->createItemButtonLabel('Tambah RACI')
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
                                                ->preload(),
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
                                                ->preload(),

                                            TextInput::make('unit_bagian_terkait')
                                                ->label('Unit/Division terkait')

                                                ->disabled(fn ($get) => $get('is_locked') == true)
                                                ->dehydrated(true)
                                                ->suffixAction(
                                                    Action::make('pickOrganization')
                                                        ->icon('heroicon-o-building-office-2')
                                                        ->modalHeading('Pilih unit/division')
                                                        ->modalSubmitActionLabel('Pilih')
                                                        ->modalWidth('lg')
                                                        ->form([
                                                            Select::make('organization_id')
                                                                ->label('Pilih unit/division')
                                                                ->options(
                                                                    Organization::where('nama_organization', '!=', 'SUPER_ADMIN')
                                                                        ->pluck('nama_organization', 'id')
                                                                        ->toArray()
                                                                )
                                                                ->searchable(),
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
                                            ->createOptionModalHeading('Tambah peran')
                                            ->createOptionForm([
                                                TextInput::make('peran')->label('Peran'),
                                            ])
                                            ->searchable()
                                            ->preload(),
                                        TextInput::make('keterangan')
                                            ->label('Keterangan')
                                            ->placeholder('Opsional')
                                            ->disabled(fn ($get) => $get('is_locked') == true)
                                            ->dehydrated(true)
                                            ->nullable(),
                                    ])
                                    ->itemNumbers(),
                            ])->columnSpanFull(),
                        ]),
                ])
                    ->skippable()
                    ->columnSpanFull()
                    ->persistStepInQueryString(), // Jika user refresh, mereka tetap di step yang sama,
            ]);
    }
}
