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
use Filament\Forms\Components\Placeholder;
use Filament\Resources\Pages\CreateRecord;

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
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),

                // 4. Form Persistence Logic
                Placeholder::make('form_persistence')
                    ->view('filament.components.form-persistence')
                    ->columnSpanFull()
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),

                // 5. Auto Submit Timer (kanan bawah, di atas notifikasi draft)
                // Placeholder::make('timer')
                //     ->view('filament.components.auto-submit-timer')
                //     ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                //     ->columnSpanFull()
                //     ->hiddenLabel(),
                Wizard::make([
                    Step::make('Project')
                        ->description('Basic information about the project')
                        ->icon(Heroicon::Briefcase)
                        ->completedIcon(Heroicon::Briefcase)
                        ->schema([
                            Section::make('Project')->schema([
                                Group::make()->schema([
                                    Select::make('id_tahun_pelajaran')
                                        ->label('School Year')
                                        ->relationship('tahunPelajaran', 'tahun_pelajaran'),
                                    Select::make('programOrganization')
                                        ->relationship('programOrganization', 'nama_organization')
                                        ->label('Division involved')
                                        ->placeholder('Choose Division')
                                        ->searchable()
                                        ->preload()
                                        ->multiple()
                                        ->default(function () {
                                            $user = auth()->user();

                                            return $user?->id_organization ? [$user->id_organization] : [];
                                        }),
                                    Select::make('id_bidang')
                                        ->label('Sector')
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
                                        ),
                                    // Select::make('id_organization')
                                    //     ->label('Unit')
                                    //     ->searchable()
                                    //     ->preload()
                                    //     ->relationship('organization', 'nama_organization')
                                    //     ,
                                ])->columns(3),
                                // TextInput::make('kode_program_kerja')
                                //     ,
                                Group::make()->schema([
                                    Group::make()->schema([

                                        // TextInput::make('kode_program_kerja')
                                        //     ->label('Kode Program Kerja')
                                        //     ,

                                        TextInput::make('nama_program_kerja')
                                            // ->helperText('Use a clear and concise project name')
                                            ->label('Project Name')
                                    ]),

                                ])->columns(1),
                                Group::make()->schema([
                                    Textarea::make('latar_belakang_kebutuhan_isu')
                                        ->rows(5)
                                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                        ->label('Background of the Issue'),
                                    Textarea::make('latar_belakang_konteks')
                                        ->label('Context Background')
                                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                        ->rows(5),

                                ])->columns(2),
                                TextInput::make('kriteria_sasaran_peserta')
                                    ->label('Participant Target Criteria')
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
                                    ->label('Project including in HR Development and Coaching Project?')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                            ])->columnSpanFull(),
                        ]),
                    Step::make('Outcomes')
                        ->description('is the result of the project')
                        ->icon(Heroicon::ArrowDownCircle)
                        ->completedIcon(Heroicon::ArrowDownCircle)
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('outcomes')
                                    ->hint('What are the final results you want to achieve?')
                                    ->itemLabel(fn(array $state): ?string => $state['outcome'] ?? 'New Outcome') // Nama dinamis
                                    ->collapsible()
                                    ->label('Outcomes')
                                    ->relationship()
                                    ->createItemButtonLabel('Add Outcome')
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
                                            ->itemLabel(fn(array $state): ?string => $state['indikator_outcome'] ?? 'New Outcome Indicator') // Nama dinamis
                                            ->collapsible()
                                            ->label('Outcome Indicators')
                                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                            ->relationship()
                                            ->addActionLabel('Add outcome indicator')
                                            ->table([
                                                TableColumn::make('Outcome indicator'),
                                            ])
                                            ->schema([
                                                TextInput::make('indikator_outcome')

                                                    ->hiddenLabel(),
                                            ]),

                                        // nested repeater in grid form
                                        Repeater::make('outputOutcome')
                                            ->label('Key Output')
                                            ->relationship()
                                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                            ->createItemButtonLabel('Add  Key Output')
                                            ->columns(3)
                                            ->table([
                                                TableColumn::make('Key output target'),
                                                TableColumn::make('Key output denomination'),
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
                    Step::make('Project Scheduled Dates')
                        ->description('from Design Phase to Reporting and Evaluation Phase')
                        ->icon(Heroicon::CalendarDays)
                        ->completedIcon(Heroicon::CalendarDays)
                        ->schema([
                            Group::make()->schema([
                                DatePicker::make('tanggal_mulai_rentang_program')
                                    ->label('Project Start Date')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?'),
                                DatePicker::make('tanggal_selesai_rentang_program')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                    ->label('Project Finish Date'),
                            ])->columns(2),
                            Repeater::make('tanggal_pelaksanaan_kegiatan')
                                ->createItemButtonLabel('Add event implementation date')
                                ->label('Event implementation date')
                                ->relationship('tanggalPelaksanaanKegiatan')
                                ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                ->schema([
                                    TextInput::make('nama_kegiatan')
                                        ->placeholder('Optional')
                                        ->label('Event name')
                                        ->live(),
                                    Group::make()->schema([

                                        DateTimePicker::make('tanggal_mulai_kegiatan')
                                            ->seconds(false)
                                            ->label('Event Start Date'),
                                        DateTimePicker::make('tanggal_selesai_kegiatan')
                                            ->label('Event Finish Date')
                                            ->seconds(false),
                                    ])->columns(2),
                                ])
                                ->itemNumbers()
                                ->itemLabel(fn(array $state): ?string => $state['tanggal_mulai_kegiatan'] . ' - Event implementation number ' ?? 'Event implementation number - '),
                        ]),
                    Step::make('Target Participants')
                        ->icon(Heroicon::UserGroup)
                        ->completedIcon(Heroicon::UserGroup)
                        ->schema([
                            Repeater::make('sasaran_Peserta')
                                ->createItemButtonLabel('Add Target Participants')
                                ->label('Target Participant')
                                ->relationship('sasaranPeserta')
                                ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                ->columns(3)
                                ->schema([
                                    TextInput::make('jumlah_peserta')
                                        ->label('Participants quantity')
                                        ->numeric()

                                        ->live(),
                                    Select::make('id_satuan_peserta')
                                        ->relationship('satuanPeserta', 'satuan_peserta')
                                        ->createOptionModalHeading('Add Participant')
                                        ->createOptionForm([
                                            TextInput::make('satuan_peserta')->label('Participant'),
                                        ])

                                        ->preload()
                                        ->searchable()
                                        ->label('Participant'),
                                    Select::make('id_jenjang')
                                        ->relationship('jenjang', 'jenjang')
                                        ->createOptionModalHeading('Add Participant Level')
                                        ->createOptionForm([
                                            TextInput::make('jenjang'),
                                        ])

                                        ->preload()
                                        ->searchable()
                                        ->label('Participant Level'),
                                ])
                                ->itemNumbers()
                                ->itemLabel(fn(array $state): ?string => $state['jumlah_peserta'] . ' - Participants number - ' ?? 'Participants number - '),
                        ]),
                    Step::make('Project Phase')
                        ->icon(Heroicon::ArrowPath)
                        ->completedIcon(Heroicon::ArrowPath)
                        ->schema(function () {
                            // 1. Ambil semua fase dengan urutan yang diinginkan
                            $fases = FaseAktifitas::orderByRaw("FIELD(fase, 'Design', 'Planing', 'Preparation', 'Implementation and Monitoring', 'Reporting and Evaluation')")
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
                                            ->label("List of activity - {$fase->fase} phase")
                                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                            ->addActionLabel("Add activity {$fase->fase} phase")
                                            ->schema([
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

                    Step::make('Actor')
                        ->description('People who involves in this project')
                        ->icon(Heroicon::Star)
                        ->completedIcon(Heroicon::Star)
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('aktor')

                                    ->label('Actor')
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
                                        fn(Action $action) => $action
                                            ->action(function (array $arguments, Repeater $component): void {
                                                $items = $component->getState();
                                                $activeItem = $items[$arguments['item']];

                                                if ($activeItem['is_locked']) {
                                                    Notification::make()
                                                        ->danger()
                                                        ->title('Error')
                                                        ->body('Cannot delete this actor!')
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

                                        $peran2Id = Peran::where('peran', 'Project PIC')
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
                                    ->createItemButtonLabel('Add RACI')
                                    ->schema([
                                        Group::make()->schema([

                                            Hidden::make('is_locked2'),
                                            Hidden::make('is_locked'),
                                            Select::make('id_employee')

                                                ->relationship('employee', 'nama')
                                                ->label('Employee')
                                                ->searchable()
                                                ->disabled(fn($get) => $get('is_locked') == true)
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
                                                ->disabled(fn($get) => $get('is_locked') == true || $get('is_locked2') == true)
                                                ->dehydrated(true)
                                                ->preload(),

                                            TextInput::make('unit_bagian_terkait')
                                                ->label('Division involved')

                                                ->disabled(fn($get) => $get('is_locked') == true)
                                                ->dehydrated(true)
                                                ->suffixAction(
                                                    Action::make('pickOrganization')
                                                        ->icon('heroicon-o-building-office-2')
                                                        ->modalHeading('Choose Division')
                                                        ->modalSubmitActionLabel('Choose')
                                                        ->modalWidth('lg')
                                                        ->form([
                                                            Select::make('organization_id')
                                                                ->label('Choose Division')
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
                                            ->label('Responsibility')
                                            ->disabled(fn($get) => $get('is_locked') == true || $get('is_locked2') == true)
                                            ->dehydrated(true)
                                            ->createOptionModalHeading('Add Responsibility')
                                            ->createOptionForm([
                                                TextInput::make('peran')->label('Responsibility'),
                                            ])
                                            ->searchable()
                                            ->preload(),
                                        TextInput::make('keterangan')
                                            ->label('Note')
                                            ->placeholder('Optional')
                                            ->disabled(fn($get) => $get('is_locked') == true)
                                            ->dehydrated(true)
                                            ->nullable(),
                                    ])
                                    ->itemNumbers(),
                            ])->columnSpanFull(),
                        ]),
                ])
                    ->skippable()
                    ->columnSpanFull()
                    ->persistStepInQueryString() // Jika user refresh, mereka tetap di step yang sama,
            ]);
    }
}
