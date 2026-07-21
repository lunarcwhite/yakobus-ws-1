<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusInputProject;
use App\Models\Aktor;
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
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanStrategis;
use App\Services\CreateUserForEmployee;
use App\Services\SyncLinimasa;
use App\Utils\Event\GenerateOccuranceDatesProject;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class InputProjectManajemen extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PlusCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Input Project Manajemen';

    protected static ?string $title = 'Input Project Manajemen';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.program-kerja.input-project-manajemen';

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        return $user->hasRole(['MANAJEMEN', 'SUPER_ADMIN']);
    }

    // Form states
    public ?string $nama_program_kerja = null;
    public ?int $id_tahun_pelajaran = null;
    public ?int $id_tujuan_strategis = null;
    public ?int $id_kategori_outcome = null;
    public ?int $id_kategori_program_kerja = null;
    public bool $proker_investasi = false;
    public bool $proker_pembinaan = false;

    // Event states
    public ?string $nama_kegiatan = null;
    public ?string $nama_sub_kegiatan = null;
    public ?string $tanggal_mulai_kegiatan = null;
    public ?string $tanggal_selesai_kegiatan = null;
    public ?string $jam_mulai = null;
    public ?string $jam_selesai = null;
    public ?int $frekuensi = 0;
    public bool $pelaksanaan_termasuk_hari_weekend = false;
    public ?string $lokasi_kegiatan = null;

    // Targets
    // public array $sasaran_peserta = [];
    public array $anggaran = [];

    public function mount(): void
    {
        $this->form->fill([
            'id_tahun_pelajaran' => TahunPelajaran::where('is_active', true)->value('id') ?? TahunPelajaran::latest()->value('id'),
            'id_tujuan_strategis' => TujuanStrategis::value('id'),
            'id_kategori_outcome' => KategoriOutcome::value('id'),
            'frekuensi' => 0, // Sekali
            // 'sasaran_peserta' => [],
            'anggaran' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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
                        Checkbox::make('pelaksanaan_termasuk_hari_weekend')
                            ->label('Termasuk Weekend'),
                        TextInput::make('lokasi_kegiatan')
                            ->label('Lokasi Kegiatan'),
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

                Section::make('Anggaran Program Kerja')
                    ->schema([
                        Repeater::make('anggaran')
                            ->label('Daftar Anggaran')
                            ->schema([
                                Select::make('id_item_anggaran')
                                    ->label('Item Anggaran')
                                    ->options(ItemAnggaran::orderBy('nama_item_anggaran')->pluck('nama_item_anggaran', 'id'))
                                    ->required()
                                    ->searchable()
                                    ->preload(),
                                Select::make('id_sumber_dana')
                                    ->label('Sumber Dana')
                                    ->options(SumberDana::pluck('sumber_dana', 'id'))
                                    ->required(),
                                TextInput::make('harga_satuan')
                                    ->label('Harga Satuan')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required(),
                                TextInput::make('q1_kuantitas')
                                    ->label('Quantity (Q1)')
                                    ->numeric()
                                    ->default(1)
                                    ->required(),
                                Select::make('id_satuan_kuantitas')
                                    ->label('Satuan Q1')
                                    ->options(SatuanKuantitas::pluck('satuan_kuantitas', 'id'))
                                    ->required(),
                                TextInput::make('q2_frekuensi')
                                    ->label('Frekuensi (Q2)')
                                    ->numeric()
                                    ->default(1)
                                    ->required(),
                                Select::make('id_satuan_frekuensi')
                                    ->label('Satuan Q2')
                                    ->options(SatuanFrekuensi::pluck('satuan_frekuensi', 'id'))
                                    ->required(),
                                TextInput::make('q3_volume')
                                    ->label('Volume (Q3)')
                                    ->numeric()
                                    ->default(1)
                                    ->required(),
                                Select::make('id_satuan_volume')
                                    ->label('Satuan Q3')
                                    ->options(SatuanVolume::pluck('satuan_volume', 'id'))
                                    ->required(),
                                TextInput::make('keterangan')
                                    ->label('Keterangan'),
                            ])->columns(2)->defaultItems(1)->addActionLabel('Tambah Item Anggaran')
                    ])
            ]);
    }

    public function submit()
    {
        $data = $this->form->getState();

        $user = Auth::user();
        $idOrganization = $user?->id_organization;

        if (!$idOrganization) {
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
            if (!empty($data['anggaran'])) {
                foreach ($data['anggaran'] as $anggaranData) {
                    AnggaranProgramKerja::create([
                        'id_program_kerja' => $programKerja->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                        'id_item_anggaran' => $anggaranData['id_item_anggaran'],
                        'id_sumber_dana' => $anggaranData['id_sumber_dana'],
                        'harga_satuan' => $anggaranData['harga_satuan'],
                        'q1_kuantitas' => $anggaranData['q1_kuantitas'] ?? 1,
                        'id_satuan_kuantitas' => $anggaranData['id_satuan_kuantitas'],
                        'q2_frekuensi' => $anggaranData['q2_frekuensi'] ?? 1,
                        'id_satuan_frekuensi' => $anggaranData['id_satuan_frekuensi'],
                        'q3_volume' => $anggaranData['q3_volume'] ?? 1,
                        'id_satuan_volume' => $anggaranData['id_satuan_volume'],
                        'keterangan' => $anggaranData['keterangan'] ?? null,
                        'input_phase' => 'Planning',
                    ]);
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
            $employeeId = $user->employee?->id;
            if (!$employeeId) {
                $employeeId = Employee::value('id');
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

            DB::commit();

            Notification::make()
                ->title('Berhasil')
                ->body('Project Manajemen berhasil diinput dan langsung menuju Fase Perencanaan.')
                ->success()
                ->send();

            return redirect(\App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $programKerja->id]));
        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->title('Gagal')
                ->body('Terjadi kesalahan: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
}
