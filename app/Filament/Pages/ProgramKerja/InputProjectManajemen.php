<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusInputProject;
use App\Models\AnggaranProgramKerja;
use App\Models\Darci;
use App\Models\Employee;
use App\Models\FaseAktifitas;
use App\Models\ItemAnggaran;
use App\Models\Jenjang;
use App\Models\KategoriOutcome;
use App\Models\KategoriProgramKerja;
use App\Models\Organization;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\ProgramKerjaInvestasi;
use App\Models\ProkerIsPembinaanPengembanganHR;
use App\Models\SasaranPesertaProgramKerja;
use App\Models\SatuanFrekuensi;
use App\Models\SatuanKuantitas;
use App\Models\SatuanPeserta;
use App\Models\SatuanVolume;
use App\Models\SumberDana;
use App\Models\TahunPelajaran;
use App\Models\KategoriItemAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Models\TujuanStrategis;
use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalProposal;
use App\Services\CreateUserForEmployee;
use App\Services\SyncLinimasa;
use App\Utils\Budget\BudgetCalculation;
use App\Utils\Budget\DisplayBudgetWithJustifyContentHelper;
use App\Utils\Event\GenerateOccuranceDatesProject;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;
use App\Traits\drafting;

class InputProjectManajemen extends Page implements HasForms
{
    use InteractsWithForms;
    use drafting;

    public static function getResource(): string
    {
        return \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::class;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PlusCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Input Project';

    protected static ?string $title = 'Input Project';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.program-kerja.input-project-manajemen';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        return $user->hasRole(['MANAJEMEN', 'SUPER_ADMIN']);
    }

    // Form states
    public ?array $data = [];
    public bool $isSubmitting = false;

    public function mount(): void
    {
        $this->form->fill([
            'id_tahun_pelajaran' => TahunPelajaran::where('is_active', true)->value('id') ?? TahunPelajaran::latest()->value('id'),
            'id_tujuan_strategis' => TujuanStrategis::value('id'),
            'id_kategori_outcome' => KategoriOutcome::value('id'),
            'frekuensi' => 0, // Sekali
            // 'sasaran_peserta' => [],
            'budgetCategory' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Placeholder::make('draft_manager')
                    ->view('filament.components.draft-manager-v1')
                    ->columnSpanFull()
                    ->hiddenLabel(),
                Section::make('Informasi Utama Project')
                    ->schema([
                        TextInput::make('nama_program_kerja')
                            ->label('Nama Project')
                            ->required(),
                        Select::make('id_tahun_pelajaran')
                            ->label('Tahun Pelajaran')
                            ->options(TahunPelajaran::pluck('tahun_pelajaran', 'id'))
                            ->required(),
                        Select::make('id_tujuan_strategis')
                            ->label('Tujuan Strategis')
                            ->options(TujuanStrategis::pluck('tujuan_strategis', 'id'))
                            ->required(),
                        Select::make('id_kategori_outcome')
                            ->label('Kategori Outcome')
                            ->options(KategoriOutcome::pluck('kategori_outcome', 'id'))
                            ->required(),
                        Select::make('id_kategori_program_kerja')
                            ->label('Kategori / Kelompok Project')
                            ->options(KategoriProgramKerja::pluck('kategori_program_kerja', 'id')),
                        Group::make()
                            ->schema([
                                Checkbox::make('proker_investasi')
                                    ->label('Project Investasi'),
                                Checkbox::make('proker_pembinaan')
                                    ->label('Project Pembinaan & Pengembangan HR'),
                            ])->columns(2)->columnSpanFull(),
                    ])->columns(2),

                Section::make('Informasi Kegiatan (Event)')
                    ->schema([
                        TextInput::make('nama_kegiatan')
                            ->label('Nama Event')
                            ->required(),
                        TextInput::make('nama_sub_kegiatan')
                            ->label('Nama Sub Kegiatan'),
                        Select::make('id_employee')
                            ->required()
                            ->columnSpanFull()
                            ->searchable()
                            ->preload()
                            ->label('PIC')
                            ->options(Employee::pluck('nama', 'id')),
                        DatePicker::make('tanggal_mulai_kegiatan')
                            ->label('Tanggal Mulai')
                            ->required()
                            ->native(false),
                        DatePicker::make('tanggal_selesai_kegiatan')
                            ->label('Tanggal Selesai')
                            ->required()
                            ->native(false)
                            ->afterOrEqual('tanggal_mulai_kegiatan'),
                        TimePicker::make('jam_mulai')
                            ->label('Jam Mulai')
                            ->required()
                            ->seconds(false),
                        TimePicker::make('jam_selesai')
                            ->label('Jam Selesai')
                            ->required()
                            ->seconds(false),
                        Select::make('frekuensi')
                            ->label('Frekuensi Pelaksanaan')
                            ->options(StatusFrekuensi::getOptions())
                            ->required(),
                        TextInput::make('lokasi_kegiatan')
                            ->label('Lokasi Kegiatan'),
                        Checkbox::make('pelaksanaan_termasuk_hari_weekend')
                            ->label('Termasuk Weekend'),
                    ])->columns(2),

                // Section::make('Target Peserta Event')
                //     ->schema([
                //         Repeater::make('sasaran_peserta')
                //             ->label('Target Peserta')
                //             ->schema([
                //                 Select::make('id_jenjang')
                //                     ->label('Peserta Event')
                //                     ->options(Jenjang::pluck('jenjang', 'id'))
                //                     ->required(),
                //                 TextInput::make('jumlah_peserta')
                //                     ->label('Jumlah Peserta')
                //                     ->numeric()
                //                     ->required(),
                //                 Select::make('id_satuan_peserta')
                //                     ->label('Satuan Peserta')
                //                     ->options(SatuanPeserta::pluck('satuan_peserta', 'id'))
                //                     ->required(),
                //             ])->columns(3)->defaultItems(1)->addActionLabel('Tambah Target Peserta'),
                //     ]),

                Section::make('Project budget')
                    ->schema([
                        Repeater::make('budgetCategory')
                            ->hiddenLabel(true)
                            ->reorderable(false)
                            ->collapsible()
                            ->live(onBlur: true)
                            ->addActionLabel('🟠 Tambah Category')
                            ->itemLabel(function (array $state): ?string {
                                $kategoriName = null;
                                if (! empty($state['id_kategori_item_anggaran'])) {
                                    $kategori = KategoriItemAnggaran::find($state['id_kategori_item_anggaran']);
                                    $kategoriName = $kategori?->nama_kategori_item_anggaran;
                                }

                                $total = BudgetCalculation::calculateCategory($state);

                                $labelName = $kategoriName ?? 'Kategori';
                                $formattedTotal = 'Rp ' . number_format($total, 0, ',', '.');

                                return "🟠 Total budget {$labelName} : {$formattedTotal}";
                            })
                            ->schema([
                                Select::make('id_kategori_item_anggaran')
                                    ->label('Budget category')
                                    ->options(function () {
                                        return KategoriItemAnggaran::orderBy('nama_kategori_item_anggaran')->pluck('nama_kategori_item_anggaran', 'id');
                                    })
                                    ->live(onBlur: true)
                                    ->required(),
                                Repeater::make('items')
                                    ->hiddenLabel(true)
                                    ->reorderable(false)
                                    ->live(onBlur: true)
                                    ->itemLabel(function (array $state): ?string {
                                        $itemName = null;
                                        if (! empty($state['id_item_anggaran'])) {
                                            $item = ItemAnggaran::where('id', $state['id_item_anggaran'])->first();
                                            $itemName = $item?->nama_item_anggaran;
                                        }

                                        $total = BudgetCalculation::calculateItem($state);
                                        $labelName = $itemName ?? 'Item';
                                        $formattedTotal = 'Rp ' . number_format($total, 0, ',', '.');

                                        return "🟢 Total budget {$labelName} : {$formattedTotal}";
                                    })
                                    ->defaultItems(1)
                                    ->collapsible()
                                    ->addActionLabel('🟢 Tambah budget item')
                                    ->schema([
                                        Group::make()->schema([
                                            Select::make('id_item_anggaran')
                                                ->label('Budget item')
                                                ->options(function (Get $get) {
                                                    $idKategori = $get('../../id_kategori_item_anggaran');
                                                    if (! $idKategori) {
                                                        return [];
                                                    }

                                                    return ItemAnggaran::where('kategori_item_anggaran_id', $idKategori)->orderBy('nama_item_anggaran')->pluck('nama_item_anggaran', 'id');
                                                })
                                                ->required()
                                                ->live(onBlur: true)
                                                ->afterStateUpdated(function ($state, Set $set) {
                                                    $item = ItemAnggaran::find($state);
                                                    if ($item) {
                                                        $defaultKuantitas = $item->kategoriItemAnggaran->id_satuan_kuantitas ?? null;
                                                        $defaultFrekuensi = $item->kategoriItemAnggaran->id_satuan_frekuensi ?? null;
                                                        $defaultVolume = $item->kategoriItemAnggaran->id_satuan_volume ?? null;

                                                        $harga = $item?->budget_item_anggaran ?? 0;

                                                        $set('budgetLine', [[
                                                            'harga_satuan' => $harga,
                                                            'q1_kuantitas' => 1,
                                                            'id_satuan_kuantitas' => $defaultKuantitas,
                                                            'q2_frekuensi' => 1,
                                                            'id_satuan_frekuensi' => $defaultFrekuensi,
                                                            'q3_volume' => 1,
                                                            'id_satuan_volume' => $defaultVolume,
                                                        ]]);
                                                    }
                                                }),
                                            Select::make('id_sumber_dana')
                                                ->label('Sumber Dana')
                                                ->options(function () {
                                                    return SumberDana::pluck('sumber_dana', 'id');
                                                })
                                                ->required(),
                                        ])->columns(2),
                                        Repeater::make('budgetLine')
                                            ->hiddenLabel(true)
                                            ->reorderable(false)
                                            ->addActionLabel('🔴 Tambah budget line')
                                            ->live(onBlur: true)
                                            ->table([
                                                TableColumn::make('🔴 Rate')->width('150px'),
                                                TableColumn::make('Notes'),
                                                TableColumn::make('Qty')->width('65px'),
                                                TableColumn::make('Sat. Qty'),
                                                TableColumn::make('Freq')->width('65px'),
                                                TableColumn::make('Sat. Freq'),
                                                TableColumn::make('Vol')->width('65px'),
                                                TableColumn::make('Sat. Vol'),
                                                TableColumn::make('🔴 Total'),
                                            ])
                                            ->compact()
                                            ->schema([
                                                TextInput::make('harga_satuan')
                                                    ->label('Harga Satuan')
                                                    ->moneyInput()
                                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                                        $itemId = $get('../../id_item_anggaran');
                                                        if (! $itemId) {
                                                            return;
                                                        }

                                                        $item = ItemAnggaran::find($itemId);
                                                        if (! $item || $item->budget_item_anggaran == 0) {
                                                            return;
                                                        }

                                                        $maxPerubahan = $item->kategoriItemAnggaran->max_perubahan_persen ?? 0;

                                                        $originalPrice = (float) $item->budget_item_anggaran;

                                                        $maxAllowed = $originalPrice * (1 + ($maxPerubahan / 100));

                                                        $cleanState = is_string($state) ? str_replace(',', '', $state) : $state;
                                                        $currentInput = (float) $cleanState;

                                                        if ($currentInput > $maxAllowed) {
                                                            $set('harga_satuan', $maxAllowed);

                                                            Notification::make()
                                                                ->title('Batas Perubahan Terlampaui')
                                                                ->body(
                                                                    'Budget rate tidak boleh melebihi ' . $maxPerubahan . '% dari Standar Rate. '
                                                                        . 'Budget rate otomatis disesuaikan ke Rp ' . number_format($maxAllowed, 0, ',', '.')
                                                                )
                                                                ->warning()
                                                                ->persistent()
                                                                ->send();
                                                        }
                                                    })
                                                    ->belowContent(function (Get $get) {
                                                        $itemId = $get('../../id_item_anggaran');
                                                        if (! $itemId) {
                                                            return null;
                                                        }

                                                        $item = ItemAnggaran::find($itemId);
                                                        if ($item) {
                                                            $satuan = $item->satuan_item_anggaran;

                                                            return " 💡rate per {$satuan}";
                                                        }

                                                        return null;
                                                    })
                                                    ->required()
                                                    ->default(function (callable $get) {
                                                        $itemId = $get('../../id_item_anggaran');
                                                        if ($itemId) {
                                                            return ItemAnggaran::find($itemId)?->budget_item_anggaran;
                                                        }

                                                        return 0;
                                                    })
                                                    ->live(onBlur: true)
                                                    ->disabled(function (Get $get) {
                                                        $itemId = $get('../../id_item_anggaran');
                                                        if (! $itemId) {
                                                            return false;
                                                        }

                                                        $item = ItemAnggaran::find($itemId);

                                                        return $item ? ! $item->isEditable->value : false;
                                                    })
                                                    ->hint(function (Get $get) {
                                                        $itemId = $get('../../id_item_anggaran');
                                                        if (! $itemId) {
                                                            return null;
                                                        }

                                                        $item = ItemAnggaran::find($itemId);
                                                        if ($item && $item->isEditable->value) {
                                                            $hargaRaw = $get('harga_satuan');
                                                            $cleanState = is_string($hargaRaw) ? str_replace(',', '', $hargaRaw) : $hargaRaw;
                                                            $currentValue = (float) $cleanState;
                                                            $originalValue = (float) $item->budget_item_anggaran;

                                                            if ($currentValue != $originalValue) {
                                                                $original = number_format($originalValue, 0, ',', '.');

                                                                return "Customized rate. Standard rate: Rp. {$original}";
                                                            }
                                                        }

                                                        return null;
                                                    })
                                                    ->dehydrated(true),
                                                Textarea::make('keterangan')
                                                    ->label('Keterangan')
                                                    ->placeholder('Perlu diisi jika budget line lebih dari 1.')
                                                    ->rows(2)
                                                    ->live(onBlur: true),

                                                TextInput::make('q1_kuantitas')
                                                    ->label('Qty')
                                                    ->default(1)
                                                    ->numeric()
                                                    ->live(onBlur: true)
                                                    ->required(),

                                                Select::make('id_satuan_kuantitas')
                                                    ->label('Sat. Q1')
                                                    ->options(SatuanKuantitas::pluck('satuan_kuantitas', 'id'))
                                                    ->searchable()
                                                    ->preload()
                                                    ->live(onBlur: true)
                                                    ->required(),

                                                TextInput::make('q2_frekuensi')
                                                    ->label('Fre')
                                                    ->default(1)
                                                    ->numeric()
                                                    ->live(onBlur: true)
                                                    ->required(),

                                                Select::make('id_satuan_frekuensi')
                                                    ->label('Sat. Q2')
                                                    ->options(SatuanFrekuensi::pluck('satuan_frekuensi', 'id'))
                                                    ->searchable()
                                                    ->preload()
                                                    ->required(),

                                                TextInput::make('q3_volume')
                                                    ->label('Vol')
                                                    ->default(1)
                                                    ->numeric()
                                                    ->live(onBlur: true)
                                                    ->required(),

                                                Select::make('id_satuan_volume')
                                                    ->label('Sat. Q3')
                                                    ->options(SatuanVolume::pluck('satuan_volume', 'id'))
                                                    ->searchable()
                                                    ->preload()
                                                    ->required(),
                                                Placeholder::make('total_line')
                                                    ->content(function (Get $get) {
                                                        $hargaRaw = $get('harga_satuan');
                                                        $harga = (float) (is_string($hargaRaw) ? str_replace(',', '', $hargaRaw) : $hargaRaw);
                                                        $total = $harga * (float) $get('q1_kuantitas') * (float) ($get('q2_frekuensi') ?: 1) * (float) ($get('q3_volume') ?: 1);
                                                        return 'Rp ' . number_format($total, 0, ',', '.');
                                                    }),
                                            ])
                                            ->cloneable()
                                            ->columnSpanFull(),
                                        Placeholder::make('total_item')
                                            ->hiddenLabel()
                                            ->content(function (Get $get) {
                                                $itemId = $get('id_item_anggaran');
                                                $itemName = '';
                                                if ($itemId) {
                                                    $item = ItemAnggaran::find($itemId);
                                                    $itemName = $item?->nama_item_anggaran ?? '';
                                                }

                                                $total = BudgetCalculation::calculateItem($get());

                                                $display = "Total budget {$itemName} : Rp " . number_format($total, 0, ',', '.');

                                                return DisplayBudgetWithJustifyContentHelper::render($display, 'end');
                                            }),
                                    ])
                                    ->columnSpanFull(),
                                Placeholder::make('total_kategori')
                                    ->hiddenLabel()
                                    ->extraAttributes(['class' => 'text-amber-600'])
                                    ->content(function (Get $get) {
                                        $kategoriId = $get('id_kategori_item_anggaran');

                                        $kategoriName = '';
                                        if ($kategoriId) {
                                            $kategori = KategoriItemAnggaran::find($kategoriId);
                                            $kategoriName = $kategori?->nama_kategori_item_anggaran ?? '';
                                        }

                                        $total = BudgetCalculation::calculateCategory($get());

                                        $display = "Total budget {$kategoriName} : Rp " . number_format($total, 0, ',', '.');

                                        return DisplayBudgetWithJustifyContentHelper::render($display, 'end');
                                    }),
                            ])
                            ->cloneable()
                            ->columnSpanFull(),
                        Section::make('Total project budget')
                            ->schema([
                                Placeholder::make('grand_total_display')
                                    ->live()
                                    ->hiddenLabel()
                                    ->content(function (Get $get) {
                                        $categories = $get('budgetCategory') ?? $get('../budgetCategory') ?? [];
                                        $total = BudgetCalculation::calculateGrandTotal($categories);
                                        return 'Rp ' . number_format($total, 0, ',', '.');
                                    }),
                            ])->columnSpanFull(),
                    ])
            ]);
    }

    public function submitAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('submitAction')
            ->label('Simpan & Langsung ke Perencanaan')
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Peringatan: Pembuatan Proposal')
            ->modalDescription('Proposal event ini akan langsung dibuat dan langsung diajukan ke Finance sehingga event akan di kunci dan tidak bisa diperbarui. Apakah anda yakin ingin melanjutkan?')
            ->modalSubmitActionLabel('Ya, Simpan')
            ->modalCancelActionLabel('Batal')
            ->action(fn() => $this->submit());
    }

    public function submit()
    {
        if ($this->isSubmitting) {
            return;
        }

        $this->isSubmitting = true;

        $data = $this->form->getState();

        $user = Auth::user();
        $idOrganization = $user?->id_organization;

        $employeeId = $data['id_employee'] ?? null;

        if (!$idOrganization) {
            $this->isSubmitting = false;
            Notification::make()
                ->title('Gagal')
                ->body('Pengguna tidak memiliki organisasi / unit yang terasosiasi.')
                ->danger()
                ->send();
            return;
        }

        DB::beginTransaction();

        try {
            // 1. Create ProgramKerja (Project)
            $programKerja = ProgramKerja::create([
                'nama_program_kerja' => $data['nama_program_kerja'],
                'id_tahun_pelajaran' => $data['id_tahun_pelajaran'],
                'id_organization' => $idOrganization,
                'status_approval' => StatusApproval::DIAPPROVE_PLH,
                'status_input_project' => StatusInputProject::Utama,
                'status_phase' => 'Planning', // bypass design phase
                'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen',
                'latar_belakang_konteks' => 'Kebutuhan khusus dari peran Manajemen',
                'kriteria_sasaran_peserta' => 'Peserta sesuai sasaran',
                'id_tujuan_strategis' => $data['id_tujuan_strategis'],
                'id_kategori_outcome' => $data['id_kategori_outcome'],
                'id_kategori_program_kerja' => $data['id_kategori_program_kerja'] ?? null,
                'tanggal_mulai_rentang_program' => $data['tanggal_mulai_kegiatan'],
                'tanggal_selesai_rentang_program' => $data['tanggal_selesai_kegiatan'],
            ]);

            // Add programInvestasi if checked
            if ($data['proker_investasi'] ?? false) {
                ProgramKerjaInvestasi::create([
                    'id_program_kerja' => $programKerja->id,
                ]);
            }

            // Add prokerPembinaan if checked
            if ($data['proker_pembinaan'] ?? false) {
                ProkerIsPembinaanPengembanganHR::create([
                    'id_program_kerja' => $programKerja->id,
                ]);
            }

            // Add default outcome structure to satisfy completed validation rules
            $outcome = $programKerja->outcome()->create([
                'outcome' => 'Terlaksananya kegiatan project dengan baik.',
            ]);

            $outcome->indikatorOutcome()->create([
                'indikator_outcome' => 'Persentase keterlaksanaan program kerja.',
            ]);

            $outcome->outputOutcome()->create([
                'output_outcome' => 'Laporan evaluasi program kerja.',
                'target' => '100%',
            ]);

            // 2. Create TanggalPelaksanaanKegiatan (Event)
            $event = TanggalPelaksanaanKegiatan::create([
                'id_program_kerja' => $programKerja->id,
                'id_employee' => $employeeId,
                'nama_kegiatan' => $data['nama_kegiatan'],
                'tanggal_mulai_kegiatan' => $data['tanggal_mulai_kegiatan'],
                'tanggal_selesai_kegiatan' => $data['tanggal_selesai_kegiatan'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'frekuensi' => $data['frekuensi'],
                'pelaksanaan_termasuk_hari_weekend' => $data['pelaksanaan_termasuk_hari_weekend'] ?? false,
                'lokasi_kegiatan' => $data['lokasi_kegiatan'] ?? null,
                'nama_sub_kegiatan' => $data['nama_sub_kegiatan'] ?? null,
                'is_active' => StatusActiveEvent::ACTIVE,
            ]);

            // Create ApprovalProposal
            ApprovalProposal::create([
                'id_program_kerja' => $programKerja->id,
                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE,
                // 'stamp_waktu_approved' => now(),
                'stamp_diajukan_ke_kepala_unit' => now(),
                'stamp_diapprove_kepala_unit' => now(),
            ]);

            // // Create target/sasaran peserta
            // if (!empty($data['sasaran_peserta'])) {
            //     foreach ($data['sasaran_peserta'] as $sp) {
            //         SasaranPesertaProgramKerja::create([
            //             'id_tgl_event' => $event->id,
            //             'id_jenjang' => $sp['id_jenjang'],
            //             'jumlah_peserta' => $sp['jumlah_peserta'],
            //             'id_satuan_peserta' => $sp['id_satuan_peserta'],
            //         ]);
            //     }
            // }

            // Execute synchronous frequency occurance dates generation
            app(GenerateOccuranceDatesProject::class)->execute($event);

            // 3. Create AnggaranProgramKerja (Budget)
            if (!empty($data['budgetCategory'])) {
                foreach ($data['budgetCategory'] as $categoryData) {
                    if (empty($categoryData['items'])) {
                        continue;
                    }
                    foreach ($categoryData['items'] as $itemData) {
                        if (empty($itemData['budgetLine'])) {
                            continue;
                        }
                        foreach ($itemData['budgetLine'] as $lineData) {
                            $rawHarga = $lineData['harga_satuan'] ?? 0;
                            $cleanHarga = is_string($rawHarga) ? (float) str_replace(',', '', $rawHarga) : (float) $rawHarga;

                            AnggaranProgramKerja::create([
                                'id_program_kerja' => $programKerja->id,
                                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                                'id_item_anggaran' => $itemData['id_item_anggaran'],
                                'id_sumber_dana' => $itemData['id_sumber_dana'],
                                'harga_satuan' => $cleanHarga,
                                'q1_kuantitas' => $lineData['q1_kuantitas'] ?? 1,
                                'id_satuan_kuantitas' => $lineData['id_satuan_kuantitas'],
                                'q2_frekuensi' => $lineData['q2_frekuensi'] ?? 1,
                                'id_satuan_frekuensi' => $lineData['id_satuan_frekuensi'],
                                'q3_volume' => $lineData['q3_volume'] ?? 1,
                                'id_satuan_volume' => $lineData['id_satuan_volume'],
                                'keterangan' => $lineData['keterangan'] ?? null,
                                'input_phase' => 'Planning',
                            ]);
                        }
                    }
                }
            }

            // 4. Create default FaseProgramKerja & AktivitasKunci
            $phases = [
                'Design' => [
                    'kegiatan' => 'Penyusunan Desain Project',
                    'output' => 'Desain Project',
                ],
                'Planning' => [
                    'kegiatan' => 'Penyusunan Perencanaan Project',
                    'output' => 'Dokumen Perencanaan',
                ],
                'Preparation' => [
                    'kegiatan' => 'Persiapan Pelaksanaan Project',
                    'output' => 'Kesiapan Pelaksanaan',
                ],
                'Implementation and Monitoring' => [
                    'kegiatan' => 'Pelaksanaan dan Monitoring Project',
                    'output' => 'Laporan Pelaksanaan',
                ],
                'Reporting and Evaluation' => [
                    'kegiatan' => 'Pelaporan dan Evaluasi Project',
                    'output' => 'Dokumen LPJ',
                ],
            ];

            foreach ($phases as $phaseName => $pInfo) {
                $faseAktifitas = FaseAktifitas::where('fase', $phaseName)->first();
                if ($faseAktifitas) {
                    $faseProgram = $programKerja->faseProgramKerja()->create([
                        'id_fase_aktifitas' => $faseAktifitas->id,
                    ]);
                    $faseProgram->aktivitasKunci()->create([
                        'aktivitas_kunci' => $pInfo['kegiatan'],
                        'output_kunci' => $pInfo['output'],
                        'id_fase_aktifitas' => $faseAktifitas->id,
                    ]);
                }
            }

            // Create RACI / Aktor
            if (!$employeeId) {
                $employeeId = $user->employee?->id;
            }

            if ($employeeId) {
                $picPeranId = Peran::where('peran', 'PIC Project')->value('id');
                $accountablePeranId = Peran::where('peran', 'Memastikan seluruh kegiatan berjalan sesuai desain, mengawasi pelaksanaan, serta menyetujui laporan akhir')->value('id');
                $darciId = Darci::where('darci', 'Accountable')->value('id');
                $darci2Id = Darci::where('darci', 'Responsible')->value('id');

                $orgName = optional($user->organization)->nama_organization ?? 'MANAJEMEN';

                $programKerja->aktor()->create([
                    'id_employee' => $employeeId,
                    'id_darci' => $darciId,
                    'unit_bagian_terkait' => $orgName,
                    'id_peran' => $accountablePeranId,
                ]);

                $programKerja->aktor()->create([
                    'id_employee' => $employeeId,
                    'id_darci' => $darci2Id,
                    'unit_bagian_terkait' => $orgName,
                    'id_peran' => $picPeranId,
                ]);

                // Register default user roles for actors if needed
                app(CreateUserForEmployee::class)->execute($employeeId);

                // Run SyncLinimasa to satisfy isDataSyncComplete() and build linimasa tasks
                app(SyncLinimasa::class)->execute($event, $employeeId);
            }

            // Sync budget to UpdateAnggaranProgramKerja (matching AnggaranProgramKerjaRelationManager sync mechanism)
            $anggarans = $event->anggaranProgramKerja;
            if (count($anggarans) > 0) {
                foreach ($anggarans as $anggaran) {
                    $dataToInsert = $anggaran->toArray();
                    $dataToInsert['id_anggaran_program_kerja'] = $anggaran->id;
                    $dataToInsert['id_tgl_event'] = $event->id;

                    unset($dataToInsert['total_budget_line']);
                    unset($dataToInsert['id']);

                    $event->updateAnggaranProgramKerja()
                        ->where('id_anggaran_program_kerja', $anggaran->id)
                        ->delete();

                    $event->updateAnggaranProgramKerja()->create($dataToInsert);
                }

                $event->linimasaProgramKerja()->firstOrCreate(
                    ['kegiatan' => 'Sinkronisasi budget event'],
                    [
                        'id_employee' => $employeeId ?? auth()->user()?->employee?->id,
                        'rencana_mulai' => now(),
                        'rencana_selesai' => now(),
                        'output' => 'Budget event tersinkronisasi',
                        'status' => 0,
                        'input_phase' => 'Planning',
                        'slug' => "{$event->id}?relation=budget"
                    ]
                );

                $event->linimasaProgramKerja()
                    ->where('kegiatan', 'Sinkronisasi budget event')
                    ->update([
                        'status' => 1,
                        'aktual_selesai' => now()
                    ]);
            } else {
                $event->linimasaProgramKerja()->firstOrCreate(
                    ['kegiatan' => 'Sinkronisasi budget event'],
                    [
                        'id_employee' => $employeeId ?? auth()->user()?->employee?->id,
                        'rencana_mulai' => now(),
                        'rencana_selesai' => now(),
                        'output' => 'Budget event tersinkronisasi',
                        'status' => 0,
                        'input_phase' => 'Planning',
                        'slug' => "{$event->id}?relation=budget"
                    ]
                );

                $event->linimasaProgramKerja()
                    ->where('kegiatan', 'Sinkronisasi budget event')
                    ->update([
                        'status' => 1,
                        'aktual_selesai' => now()
                    ]);
            }

            DB::commit();

            $this->clearDraftScript();

            Notification::make()
                ->title('Berhasil')
                ->body('Project berhasil diinput dan langsung menuju Fase Perencanaan.')
                ->success()
                ->send();

            return redirect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view-project-manajemen', ['record' => $event->id]));
        } catch (\Exception $e) {
            $this->isSubmitting = false;
            DB::rollBack();

            Notification::make()
                ->title('Gagal')
                ->body('Terjadi kesalahan: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
}
