<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use App\Enums\Hari;
use App\Enums\StatusApproval;
use App\Enums\StatusFrekuensi;
use App\Models\Darci;
use App\Models\FaseAktifitas;
use App\Models\Kelas;
use App\Models\KepalaUnit;
use App\Models\Organization;
use App\Models\Peran;
use App\Utils\Formater\KategoriOutcomeMaper;
use App\Models\TanggalPelaksanaanKegiatan;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        $user = Auth::user();

        return $schema

            ->components([
                // Call drafting manager
                Placeholder::make('draft_manager')
                    ->view('filament.components.draft-manager-v1')
                    ->columnSpanFull()
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->hidden(Auth::user()->hasRole('SUPER_ADMIN'))
                    ->hiddenLabel(),

                // 5. Auto Submit Timer (kanan bawah, di atas notifikasi draft)
                // Placeholder::make('timer')
                //     ->view('filament.components.auto-submit-timer')
                //     ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                //     ->columnSpanFull()
                //     ->hiddenLabel(),
                Wizard::make([

                    Step::make('Project')
                        ->icon(Heroicon::Briefcase)
                        ->completedIcon(Heroicon::Briefcase)
                        ->schema([
                            Placeholder::make('autosave_watcher')
                                ->hiddenLabel()
                                ->visible(fn($livewire) => $livewire instanceof EditRecord)
                                ->view('filament.components.wizard-autosave'),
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

                                            return $user?->organizationIds() ?? [];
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
                                    Select::make('id_organization')
                                        ->label('Unit')
                                        ->searchable()
                                        ->preload()
                                        ->relationship('organization', 'nama_organization')
                                        ->visible(function () use ($user) {
                                            return $user->hasRole('SUPER_ADMIN');
                                        })
                                        ->disabled(function () use ($user) {
                                            if (! $user->hasRole('SUPER_ADMIN')) {
                                                return true;
                                            } else {
                                                return false;
                                            }
                                        }),
                                    Select::make('status_approval')
                                        ->options(function () {
                                            return StatusApproval::getOptions();
                                        })
                                        ->visible(function () use ($user) {
                                            return $user->hasRole('SUPER_ADMIN');
                                        })
                                        ->disabled(function () use ($user) {
                                            if (! $user->hasRole('SUPER_ADMIN')) {
                                                return true;
                                            } else {
                                                return false;
                                            }
                                        }),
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
                                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Apa masalah/isu yang sedang dihadapi?')
                                        ->label('Latar belakang kebutuhan / isu'),
                                    Textarea::make('latar_belakang_konteks')
                                        ->label('Latar belakang konteks')
                                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Mengapa isu ini menjadi penting sekarang? atau Apa faktor pendukung dan lingkungan yang melatarbelakangi?')
                                        ->rows(5),

                                ])->columns(2),
                                TextInput::make('kriteria_sasaran_peserta')
                                    ->label('Kriteria Sasaran Peserta')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Syarat atau karakteristik tertentu yang harus dimiliki peserta agar sesuai dengan tujuan program, misalnya pernah mengikuti lomba sains, belum memiliki catatan perilaku berat, dst'),
                                Select::make('id_kategori_program_kerja')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Pilihan Tujuan Strategis Yayasan yang akan didukung pencapaiannya melalui project')
                                    ->label('Kategori / Kelompok Project')
                                    ->relationship('kategoriProgramKerja', 'kategori_program_kerja'),
                                Select::make('id_tujuan_strategis')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Pilihan Tujuan Strategis Yayasan yang akan didukung pencapaiannya melalui project')
                                    ->label('Strategic Objectives Terkait')
                                    ->relationship('tujuanStrategis', 'tujuan_strategis'),
                                Select::make('id_kategori_outcome')
                                    ->label('Kategori Outcome')
                                    // ->hidden(auth()->user()->hasRole('SUPER_ADMIN'))
                                    ->options(function ($record) use ($user) {
                                        return KategoriOutcomeMaper::fetch($user?->organization?->nama_organization ?? $record?->organization?->nama_organization ?? 'SD');
                                    })
                                    ->default(function () use ($user) {
                                        if (! in_array($user?->organization?->nama_organization, ['TK', 'SD', 'SMP', 'SMA', 'CCD'])) {
                                            return 5 ?? null;
                                        }
                                    }),
                                Checkbox::make(name: 'proker_pembinaan')
                                    ->label('Project ini merupakan project pembinaan dan pengembangan guru/karyawan?')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Ceklis untuk menandai'),
                                Checkbox::make(name: 'proker_investasi')
                                    ->label('Project ini merupakan project investasi?')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Ceklis untuk menandai'),
                            ])->columnSpanFull(),
                        ]),
                    Step::make('Outcome')
                        // ->description('is the result of the project')
                        ->icon(Heroicon::ArrowDownCircle)
                        ->completedIcon(Heroicon::ArrowDownCircle)
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('outcome')
                                    // ->hint('What are the final results you want to achieve?')
                                    ->itemLabel(fn(array $state): ?string => $state['outcome'] ?? 'Outcome baru') // Nama dinamis
                                    ->collapsible()
                                    ->label('Outcome')
                                    ->relationship()
                                    ->addActionLabel('Tambah Outcome')
                                    ->schema([
                                        Textarea::make('outcome')
                                            ->rows(3)
                                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Dampak atau perubahan yang diharapkan terjadi setelah program berlangsung. Fokus pada hasil jangka menengah–panjang.')
                                            ->live(true)
                                            ->label('Outcome'),

                                        // Textarea::make('keterangan')
                                        //     ->rows(3)
                                        //     ->placeholder('opsional')
                                        //     ->nullable(),
                                        Repeater::make('indikatorOutcome')
                                            ->itemLabel(fn(array $state): ?string => $state['indikator_outcome'] ?? 'Indikator outcome baru') // Nama dinamis
                                            ->collapsible()
                                            ->label('Indikator outcome')
                                            // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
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
                                            ->hintIcon('heroicon-m-information-circle', tooltip: '(Target & Satuan): Hasil konkret atau produk langsung dari pelaksanaan program. Fokus pada kuantitas yang bisa dihitung (terukur)')
                                            ->addActionLabel('Tambah output kunci')
                                            ->columns(3)
                                            ->table([
                                                TableColumn::make('Target output kunci'),
                                                TableColumn::make('Satuan output kunci'),
                                                // TableColumn::make('Keterangan'),
                                            ])
                                            ->schema([
                                                Textarea::make('target')
                                                    ->rows(3)
                                                    // ->placeholder('100%')
                                                    ->hiddenLabel(),
                                                Textarea::make('output_outcome')

                                                    ->rows(3)
                                                    ->hiddenLabel(),
                                                // Textarea::make('keterangan')
                                                //     ->placeholder('opsional')
                                                //     ->hiddenLabel()
                                                //     ->rows(3)
                                                //     ->nullable(),
                                            ])
                                            ->cloneable(),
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
                                    ->label('Project start date')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Prediksi periode project mulai dari fase Perencanaan - Pelaporan (LPJ)')
                                    ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                        if (empty($get('tanggal_selesai_rentang_program'))) {
                                            $set('tanggal_selesai_rentang_program', $state);
                                        }
                                    })
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->live(true),
                                DatePicker::make('tanggal_selesai_rentang_program')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Prediksi periode project mulai dari fase Perencanaan - Pelaporan (LPJ)')
                                    ->label('Project end date')
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->afterOrEqual('tanggal_mulai_rentang_program'),
                            ])->columns(2),
                            Repeater::make('tanggal_pelaksanaan_kegiatan')
                                ->addActionLabel('Tambah tanggal pelaksanaan event')
                                ->label('Tanggal pelaksanaan event')
                                ->relationship('tanggalPelaksanaanKegiatan')
                                ->hintIcon('heroicon-m-information-circle', tooltip: 'Tanggal Hari H pelaksanaan Kegiatan Project. Bisa diisi lebih dari 1x untuk project yang Pelaksanaan kegiatannya nya lebih dari 1x')
                                ->schema([
                                    TextInput::make('nama_kegiatan')
                                        ->label('Nama event')
                                        ->helperText(function ($record) {
                                            if ($record && $record->anggaranProgramKerja()->exists()) {
                                                return 'Event ini tidak dapat dihapus karena sudah memiliki data budget. Jika ingin menghapus event ini perlu untuk menghapus data budgetnya terlebih dahulu';
                                            }

                                            return null;
                                        })
                                        ->live(true),
                                    // Group::make()->schema([
                                    //     DateTimePicker::make('tanggal_mulai_kegiatan')
                                    //         ->seconds(false)
                                    //         ->label('Event start date')
                                    //         ->afterStateUpdated(function (Get $get, Set $set) {
                                    //             // Isi tanggal selesai HANYA jika masih kosong
                                    //             if (empty($get('tanggal_selesai_kegiatan'))) {
                                    //                 $set('tanggal_selesai_kegiatan', $get('tanggal_mulai_kegiatan'));
                                    //             }
                                    //         })
                                    //         ->live(),
                                    //     DateTimePicker::make('tanggal_selesai_kegiatan')
                                    //         ->label('Event end date')
                                    //         ->after('tanggal_mulai_kegiatan')
                                    //         ->seconds(false),
                                    // ])->columns(2),
                                    Group::make()
                                        ->schema([

                                            DatePicker::make('tanggal_mulai_kegiatan')
                                                ->label('Event start date')
                                                ->afterStateUpdated(function (Get $get, Set $set) {
                                                    if (empty($get('tanggal_selesai_kegiatan'))) {
                                                        $set('tanggal_selesai_kegiatan', $get('tanggal_mulai_kegiatan'));
                                                    }
                                                })
                                                ->displayFormat('d M Y')
                                                ->native(false)
                                                ->live(),

                                            DatePicker::make('tanggal_selesai_kegiatan')
                                                ->label('Event end date')
                                                ->afterOrEqual('tanggal_mulai_kegiatan')
                                                ->displayFormat('d M Y')
                                                ->native(false)
                                                ->live(),

                                            TimePicker::make('jam_mulai')
                                                ->label('Jam mulai')

                                                ->seconds(false)
                                                ->live(),

                                            TimePicker::make('jam_selesai')
                                                ->label('Jam selesai')

                                                ->seconds(false)

                                                ->rules([
                                                    fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                                        $tanggalMulai = $get('tanggal_mulai_kegiatan');
                                                        $tanggalSelesai = $get('tanggal_selesai_kegiatan');
                                                        $jamMulai = $get('jam_mulai');

                                                        // Pastikan semua data ada sebelum validasi
                                                        if (! $tanggalMulai || ! $tanggalSelesai || ! $jamMulai) {
                                                            return;
                                                        }

                                                        // Logika Utama:
                                                        // Jika Tanggalnya SAMA, maka Jam Selesai harus > Jam Mulai
                                                        if ($tanggalMulai === $tanggalSelesai) {
                                                            // Kita bisa bandingkan string waktu langsung (format H:i)
                                                            if ($value <= $jamMulai) {
                                                                $fail('Jam selesai harus lebih dari jam mulai jika tanggalnya sama.');
                                                            }
                                                        }

                                                        // Jika tanggal selesai > tanggal mulai, jam berapapun valid
                                                        // (Contoh: Mulai 1 Jan 23:00, Selesai 2 Jan 01:00 -> Valid)
                                                    },
                                                ]),
                                        ])->columns(2),
                                    Select::make('frekuensi')
                                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Pilihan Tujuan Strategis Yayasan yang akan didukung pencapaiannya melalui project')
                                        ->label('Frekuensi pelaksanaan event')
                                        ->options(function () {
                                            return StatusFrekuensi::getOptions();
                                        })
                                        ->required()
                                        ->default(StatusFrekuensi::Harian->value)
                                        ->live(),
                                    Fieldset::make('hari_bi_weekly')
                                        ->label('Tentukan hari untuk frekuensi 2 kali seminggu')
                                        ->relationship('biWeeklyDates')
                                        ->schema([
                                            Select::make('hari1')
                                                ->hintIcon('heroicon-m-information-circle', tooltip: 'Hari pertama')
                                                ->label('Hari 1')
                                                ->options(function () {
                                                    return Hari::getOptions();
                                                })
                                                ->required(),
                                            Select::make('hari2')
                                                ->hintIcon('heroicon-m-information-circle', tooltip: 'Hari kedua')
                                                ->label('Hari 2')
                                                ->options(function () {
                                                    return Hari::getOptions();
                                                })
                                                ->required(),
                                        ])
                                        ->columns(2)
                                        // TAMPILKAN HANYA JIKA frekuensi == '4'
                                        ->visible(fn(Get $get): bool => $get('frekuensi') == '4')
                                        ->disabled(fn(Get $get): bool => $get('frekuensi') != '4'),
                                    Checkbox::make(name: 'pelaksanaan_termasuk_hari_weekend')
                                        ->label('Pelaksanaan event ini dilakukan di hari weekend?')
                                        ->hintIcon('heroicon-m-information-circle', tooltip: 'Ceklis untuk menandai'),
                                    Section::make()
                                        ->collapsible()
                                        ->heading(function (Get $get) {
                                            $items = $get('sasaran_Peserta') ?? [];

                                            // Cast each value to integer before summing
                                            $total = collect($items)->sum(function ($item) {
                                                return (int) ($item['jumlah_peserta'] ?? 0);
                                            });

                                            return "Total peserta: {$total} Peserta";
                                        })
                                        ->schema([
                                            Repeater::make('sasaran_Peserta')
                                                ->addActionLabel('Tambah target peserta')
                                                ->label('Target peserta')
                                                ->relationship('sasaranPeserta')
                                                // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                                ->columns(2)
                                                ->schema([
                                                    Select::make('id_jenjang')
                                                        ->relationship('jenjang', 'jenjang')
                                                        ->createOptionModalHeading('Tambah jenjang peserta')
                                                        ->createOptionForm([
                                                            TextInput::make('jenjang'),
                                                        ])
                                                        ->preload()
                                                        ->searchable()
                                                        ->label('Peserta event')
                                                        ->live(true)
                                                        ->afterStateUpdated(function ($state, $set) {
                                                            $kelas = Kelas::where('id_jenjang', $state)->first();
                                                            if ($kelas) {
                                                                $set('jumlah_peserta', $kelas->jumlah_peserta_didik);
                                                            } else {
                                                                $set('jumlah_peserta', 0);
                                                            }
                                                        }),
                                                    TextInput::make('jumlah_peserta')
                                                        ->label('Jumlah peserta')
                                                        ->numeric()
                                                        ->live(true),
                                                    // Select::make('id_satuan_peserta')
                                                    //     ->relationship('satuanPeserta', 'satuan_peserta')
                                                    //     ->createOptionModalHeading('Peserta')
                                                    //     ->createOptionForm([
                                                    //         TextInput::make('satuan_peserta')->label('Peserta'),
                                                    //     ])

                                                    //     ->preload()
                                                    //     ->searchable()
                                                    //     ->label('Peserta'),
                                                ])
                                                ->cloneable()
                                                ->itemNumbers()
                                                ->itemLabel(function (array $state): ?string {
                                                    $jumlah = $state['jumlah_peserta'] ?? 0;
                                                    return "{$jumlah} - Peserta nomor - ";
                                                })
                                        ]),
                                ])
                                ->deleteAction(
                                    fn(Action $action) => $action
                                        ->hidden(function ($arguments, $get) {

                                            $items = $get('tanggal_pelaksanaan_kegiatan') ?? [];

                                            $item = $items[$arguments['item']] ?? null;

                                            if (!$item || empty($item['id'])) {
                                                return false;
                                            }

                                            return TanggalPelaksanaanKegiatan::find($item['id'])
                                                ?->anggaranProgramKerja()
                                                ->exists();
                                        })
                                )
                                ->collapsible()
                                ->cloneable()
                                ->itemLabel(function (array $state): string {
                                    return $state['nama_kegiatan'] . ' dari ' . $state['tanggal_mulai_kegiatan'] . ' sampai ' . $state['tanggal_selesai_kegiatan'] ?? '';
                                }),
                        ]),
                    // Step::make('Peserta Project')
                    //     ->icon(Heroicon::UserGroup)
                    //     ->completedIcon(Heroicon::UserGroup)
                    //     ->schema([

                    //     ]),
                    Step::make('Project phase')
                        ->icon(Heroicon::ArrowPath)
                        ->completedIcon(Heroicon::ArrowPath)
                        ->schema(function () {
                            // 1. Ambil semua fase dengan urutan yang diinginkan (menggunakan cache static di ProgramKerja)
                            $order = ['Design', 'Planning', 'Preparation', 'Implementation and Monitoring', 'Reporting and Evaluation'];
                            $fases = \App\Models\ProgramKerja::getCachedFaseAktifitas()->sortBy(function ($item) use ($order) {
                                $pos = array_search($item->fase, $order);
                                return $pos === false ? 999 : $pos;
                            });

                            $tabs = [];

                            $i = 1;

                            foreach ($fases as $fase) {
                                // 2. Setiap fase menjadi 1 step wizard
                                $tabs[] = Tab::make("{$i}. {$fase->fase} phase")
                                    ->schema([
                                        // Gunakan Repeater hanya untuk Aktivitas-nya saja
                                        Repeater::make("aktivitas_fase_{$fase->id}")
                                            // Jika ingin menyimpan ke relasi, kita gunakan state path manual atau helper
                                            ->label("Daftar activity dari : {$fase->fase} phase")
                                            ->belowContent(function () use ($fase) {
                                                if ($fase->fase == 'Design') {
                                                    return new HtmlString('<strong>Note: Anda sekarang sedang ada di fase ini.</strong>');
                                                } else {
                                                    return null;
                                                }
                                            })
                                            // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                            ->addActionLabel("Tambah {$fase->fase} phase activity")
                                            ->schema([
                                                Hidden::make('id'),
                                                Textarea::make('aktivitas_kunci')
                                                    ->label('Activity')
                                                    ->rows(2)
                                                    ->default(function () use ($fase) {
                                                        if ($fase->fase == 'Design') {
                                                            return 'Penyusunan Desain Project';
                                                        } else {
                                                            return null;
                                                        }
                                                    }),
                                                Textarea::make('output_kunci')
                                                    ->label('Activity Output')
                                                    ->rows(2)
                                                    ->default(function () use ($fase) {
                                                        if ($fase->fase == 'Design') {
                                                            return 'Desain Project';
                                                        } else {
                                                            return null;
                                                        }
                                                    }),
                                                // Hidden field untuk menyimpan ID Fase agar tahu aktivitas ini milik fase mana
                                                Hidden::make('id_fase_aktifitas')
                                                    ->default($fase->id),
                                            ])
                                            ->dehydrated(true)
                                            ->itemNumbers()
                                            ->columns(2),

                                    ]);
                                $i++;
                            }

                            return [
                                Tabs::make()
                                    ->tabs($tabs)
                                    ->activeTab(2),
                            ];
                        }),
                    Step::make('Aktor (RACI)')
                        ->description('Aktor yang terlibat')
                        ->icon(Heroicon::Star)
                        ->completedIcon(Heroicon::Star)
                        // ->description('⚠️Ingat, bagian ini bukan mendaftarkan nama panitia, namun aktor kunci di unit dan unit kerja lain yang akan mendukung eksekusi program. ')
                        ->schema([
                            Section::make('')->schema([
                                Repeater::make('aktor')

                                    ->label('Aktor')
                                    ->relationship()
                                    ->cloneable()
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
                                    ->defaultItems(0)
                                    ->deleteAction(
                                        fn(Action $action) => $action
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
                                    ->addActionLabel('Tambah RACI')
                                    ->schema([
                                        Group::make()->schema([
                                            Hidden::make('is_locked2'),
                                            Hidden::make('is_locked'),
                                            Select::make('id_employee')
                                                ->relationship('employee', 'nama')
                                                ->label('Nama')
                                                ->searchable()
                                                ->disabled(fn($get) => $get('is_locked') == true)
                                                ->dehydrated(true)
                                                ->preload(),
                                            Select::make('id_darci')
                                                ->options(function ($get) {
                                                    $isLocked = $get('is_locked');
                                                    static $allDarci = null;
                                                    static $accountableId = null;

                                                    $allDarci ??= Darci::pluck('darci', 'id')->toArray();
                                                    $accountableId ??= Darci::where('darci', 'Accountable')->value('id');

                                                    if ($isLocked) {
                                                        return $allDarci;
                                                    }

                                                    return array_filter($allDarci, fn($k) => $k != $accountableId, ARRAY_FILTER_USE_KEY);
                                                })
                                                ->label('RACI')
                                                ->searchable()
                                                ->disabled(fn($get) => $get('is_locked') == true || $get('is_locked2') == true)
                                                ->dehydrated(true)
                                                ->preload(),

                                            TextInput::make('unit_bagian_terkait')
                                                ->label('Unit/Division terkait')
                                                ->disabled(fn($get) => $get('is_locked') == true)
                                                ->dehydrated(true)
                                                ->suffixAction(
                                                    Action::make('pickOrganization')
                                                        ->icon('heroicon-o-building-office-2')
                                                        ->modalHeading('Pilih unit/division')
                                                        ->modalSubmitActionLabel('Pilih')
                                                        ->modalWidth('lg')
                                                        ->schema([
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
                                            ->disabled(fn($get) => $get('is_locked') == true || $get('is_locked2') == true)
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
                                            ->disabled(fn($get) => $get('is_locked') == true)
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
