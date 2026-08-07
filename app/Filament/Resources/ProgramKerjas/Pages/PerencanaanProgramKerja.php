<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Components\Tabs\ProgramKerjaTabs;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\DaftarKebutuhan;
use App\Models\DaftarMateri;
use App\Models\FaseProgramKerja;
use App\Models\LinimasaProgramKerja;
use App\Models\OutputOutcome;
use App\Models\PanitiaProgramKerja;
use App\Utils\Budget\BudgetItemCounter;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Utilities\Get;
use App\Models\TanggalPelaksanaanKegiatan;

class PerencanaanProgramKerja extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idProgram = $record->id;

        $result = app(BudgetItemCounter::class)->count($idProgram);

        $record->budgetGroupedTanggalPelaksanaanKegiatan = $result['tanggalPelaksanaanGrouped'];
        $record->total_budget = $result['total_budget'];

        $resultDesain = app(BudgetItemCounter::class)->count($idProgram, true);

        $record->budgetGroupedTanggalPelaksanaanKegiatanDesain = $resultDesain['tanggalPelaksanaanGrouped'];
        $events = $record->tanggalPelaksanaanKegiatan()
            ->with([
                'sasaranPeserta',
                'biWeeklyDates',
                'tanggalPelaksanaanKegiatanDesain.sasaranPeserta',
                'tanggalPelaksanaanKegiatanDesain.biWeeklyDates',
            ])
            ->get();

        $record->designTanggalPelaksanaanKegiatan = $events->map(function ($event) {
            return $event->tanggalPelaksanaanKegiatanDesain ?? $event;
        });

        $record->syncOriginal();

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat_project')
                ->label('Lihat project')
                ->color('info')
                ->url(function () {
                    return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
                }),
        ];
    }

    /**
     * Helper menentukan status, icon, dan URL (Dipindahkan dari Widget)
     */
    private function getStatusUrlAndIcon(string $resourceName, int $count, int $programKerjaId, string $modelClass): array
    {
        $isDataFound = $count > 0;

        // Status
        $data = $isDataFound ? 'Terdata' : 'Belum terdata';
        $icon = $isDataFound ? 'heroicon-s-check-badge' : 'heroicon-s-x-mark';
        $statColor = $isDataFound ? 'info' : 'primary';

        // Logika pencarian record dan URL
        if ($isDataFound) {
            if ($modelClass == FaseProgramKerja::class) {
                $record = LinimasaProgramKerja::query()
                    ->select('linimasa_program_kerjas.id')
                    ->join('aktivitas_kunci', 'aktivitas_kunci.id', '=', 'linimasa_program_kerjas.id_aktivitas_kunci')
                    ->join('fase_program_kerja', 'fase_program_kerja.id', '=', 'aktivitas_kunci.id_fase_program_kerja')
                    ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
                    ->first();
            } else {
                $record = $modelClass::where('id_program_kerja', $programKerjaId)->first();
            }

            if ($record) {
                $url = route("filament.admin.resources.{$resourceName}.edit", [
                    'record' => $record->id,
                ]);
            } else {
                $url = route("filament.admin.resources.{$resourceName}.create", [
                    'record' => $programKerjaId,
                ]);
            }
        } else {
            $url = route("filament.admin.resources.{$resourceName}.create", [
                'record' => $programKerjaId,
            ]);
        }

        return [
            'data' => $data,
            'icon' => $icon,
            'url' => $url,
            'color' => $statColor,
            'is_found' => $isDataFound, // Tambahan flag agar mudah mengecek di infolist
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        // 1. Ambil record saat ini
        $currentRecord = $this->getRecord();
        $programKerjaId = $currentRecord->id;

        // 2. Hitung jumlah relasi
        $countPanitia = $currentRecord->panitiaProgramKerja()->count();
        $countLinimasa = LinimasaProgramKerja::query()
            ->join('aktivitas_kunci', 'aktivitas_kunci.id', '=', 'linimasa_program_kerjas.id_aktivitas_kunci')
            ->join('fase_program_kerja', 'fase_program_kerja.id', '=', 'aktivitas_kunci.id_fase_program_kerja')
            ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
            ->count();
        $countMateri = $currentRecord->daftarMateri()->count();
        $countKebutuhan = $currentRecord->daftarKebutuhan()->count();

        // 3. Dapatkan Status & URL
        $statusPanitia = $this->getStatusUrlAndIcon('panitia-program-kerjas', $countPanitia, $programKerjaId, PanitiaProgramKerja::class);
        $statusLinimasa = $this->getStatusUrlAndIcon('linimasa-program-kerjas', $countLinimasa, $programKerjaId, FaseProgramKerja::class);
        $statusMateri = $this->getStatusUrlAndIcon('daftar-materis', $countMateri, $programKerjaId, DaftarMateri::class);
        $statusKebutuhan = $this->getStatusUrlAndIcon('daftar-kebutuhans', $countKebutuhan, $programKerjaId, DaftarKebutuhan::class);

        // 4. Return Schema dengan Tabs
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        ProgramKerjaTabs::only('tanggal', edit: true),
                        ProgramKerjaTabs::only('budget', edit: true),
                        Tab::make('Daftar Panitia')
                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('panitia_state')
                                    ->heading($statusPanitia['data'])
                                    ->description($statusPanitia['is_found'] ? 'Data kepanitiaan sudah dikonfigurasi.' : 'Mulai dengan menambahkan data panitia baru.')
                                    ->icon($statusPanitia['icon'])
                                    ->visible(fn() => ! $statusPanitia['is_found'])
                                    ->footer([
                                        Action::make('actionPanitia')
                                            ->label($statusPanitia['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url($statusPanitia['url'])
                                            ->color($statusPanitia['color'])
                                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ]),
                                Section::make('Informasi Panitia & Jadwal')
                                    ->visible(fn() => $statusPanitia['is_found'])
                                    ->description('Daftar kepanitiaan berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_panitia')
                                            ->label('Edit Kepanitiaan')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function () use ($programKerjaId) {
                                                return TanggalPelaksanaanKegiatan::where('id_program_kerja', $programKerjaId)->doesntHave('panitiaEvent')->exists();
                                            })
                                            ->url(function () use ($programKerjaId) {
                                                return route("filament.admin.resources.panitia-program-kerjas.create", [
                                                    'record' => $programKerjaId,
                                                ]);
                                            }),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('susunanKepanitiaan') // Nama virtual
                                            ->hiddenLabel()
                                            ->contained(false)
                                            ->state(function ($record) {
                                                // LOGIKA DARI getRecord() DIPINDAHKAN KE SINI
                                                $panitias = PanitiaProgramKerja::where('id_program_kerja', $record->id)
                                                    ->with([
                                                        'aktorPanitiaProgramKerja.employee',
                                                        'tugasPanitiaProgramKerja',
                                                        'tanggalPelaksanaanKegiatan',
                                                        'peranPanitia',
                                                    ])
                                                    ->get();

                                                $groupedPanitias = $panitias->groupBy('id_tanggal_pelaksanaan_kegiatan');
                                                $hasilArray = [];

                                                foreach ($groupedPanitias as $idTanggal => $panitiaGroup) {
                                                    $hasilArray[] = [
                                                        'id_panitia' => $panitiaGroup[0]->id,
                                                        'id_tanggal_pelaksanaan_kegiatan' => $idTanggal,
                                                        'nama_event' => $panitiaGroup[0]->tanggalPelaksanaanKegiatan->nama_event_dengan_tanggal ?? 'Tanpa Tanggal',
                                                        'panitiaDetail' => $panitiaGroup->map(fn($item) => [
                                                            'peran' => $item->peranPanitia->peran_panitia ?? 'Tidak ada peran',
                                                            'aktor' => $item->aktorPanitiaProgramKerja->toArray(),
                                                            'tugas' => $item->tugasPanitiaProgramKerja->toArray(),
                                                        ])->toArray(),
                                                    ];
                                                }

                                                return $hasilArray;
                                            })
                                            ->schema([
                                                // Level 1: Tanggal Pelaksanaan
                                                TextEntry::make('id_panitia')
                                                    ->label('Peran')
                                                    ->hidden(),
                                                TextEntry::make('id_tanggal_pelaksanaan_kegiatan')
                                                    ->label('Peran')
                                                    ->hidden(),
                                                TextEntry::make('nama_event') // Sesuai key array di state()
                                                    ->label('Event')
                                                    ->badge()
                                                    ->color('success')
                                                    ->icon('heroicon-m-calendar')
                                                    ->suffixAction(
                                                        Action::make('edit_panitia')
                                                            ->label('Edit Kepanitiaan')
                                                            ->icon('heroicon-m-pencil-square')
                                                            ->url(function (Get $get) {
                                                                $idPanitia = $get('id_panitia');
                                                                return route("filament.admin.resources.panitia-program-kerjas.edit", [
                                                                    'record' => $idPanitia,
                                                                ]);
                                                            }),
                                                    )
                                                    ->suffixAction(
                                                        Action::make('delete_panitia')
                                                            ->label(function (Get $get) {
                                                                $namaEvent = $get('nama_event');
                                                                return 'Hapus Semua Panitia event ' . $namaEvent;
                                                            })
                                                            ->color('danger')
                                                            ->icon('heroicon-m-trash')
                                                            ->requiresConfirmation()
                                                            ->action(function (Get $get) {
                                                                $idEvent = $get('id_tanggal_pelaksanaan_kegiatan');
                                                                PanitiaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)->delete();
                                                            })
                                                            ->after(fn() => redirect(request()->header('Referer')))
                                                            ->successNotificationTitle('Semua panitia berhasil dihapus')
                                                    ),

                                                // Level 2: Kepanitiaan di dalam tanggal tersebut
                                                RepeatableEntry::make('panitiaDetail') // Sesuai key array di state()
                                                    ->hiddenLabel()
                                                    ->contained(true)
                                                    ->schema([
                                                        TextEntry::make('peran') // Sesuai key array
                                                            ->label('Peran')
                                                            ->weight('bold')
                                                            ->icon('heroicon-m-identification'),

                                                        Grid::make(2)->schema([
                                                            // Level 3: Aktor
                                                            RepeatableEntry::make('aktor')
                                                                ->label('Anggota Tim')
                                                                ->schema([
                                                                    TextEntry::make('employee.nama')
                                                                        ->hiddenLabel()
                                                                        ->icon('heroicon-m-user'),
                                                                ])->grid(1)->columnSpan(1),

                                                            // Level 3: Tugas
                                                            RepeatableEntry::make('tugas')
                                                                ->label('Tugas')
                                                                ->schema([
                                                                    TextEntry::make('tugas')
                                                                        ->hiddenLabel()
                                                                        ->icon('heroicon-m-check-circle'),
                                                                ])->grid(1)->columnSpan(1),
                                                        ]),
                                                    ]),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Daftar Materi')
                            ->icon($statusMateri['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                // Tampilkan EmptyState jika data TIDAK ditemukan
                                EmptyState::make('materi_state')
                                    ->heading($statusMateri['data'])
                                    ->description($statusMateri['is_found'] ? 'Data materi sudah tersedia.' : 'Belum ada materi untuk program ini.')
                                    ->icon($statusMateri['icon'])
                                    ->visible(fn() => ! $statusMateri['is_found'])
                                    ->footer([
                                        Action::make('actionMateri')
                                            ->label('Tambah Data')
                                            ->url($statusMateri['url'])
                                            ->color($statusMateri['color'])
                                            ->icon('heroicon-m-plus'),
                                    ]),

                                // Section Data Materi (Hanya tampil jika data ditemukan)
                                Section::make('Informasi Materi')
                                    ->visible(fn() => $statusMateri['is_found'])
                                    ->schema([
                                        // Level 1: Tanggal Pelaksanaan Kegiatan
                                        RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                                            ->label('Jadwal Pelaksanaan')
                                            ->hiddenLabel() // Disembunyikan karena sudah ada judul Section
                                            ->contained(false)
                                            ->state(function ($record) {
                                                // 1. Ambil data materi beserta relasi tujuanMateri
                                                $materis = DaftarMateri::with('tujuanMateri', 'outputOutcome')
                                                    ->where('id_program_kerja', $record->id)
                                                    ->get();

                                                // Jika kosong, kembalikan array kosong
                                                if ($materis->isEmpty()) {
                                                    return [];
                                                }

                                                // 2. Ambil OutputOutcome untuk accessor
                                                $outputIds = $materis->pluck('id_output_outcome')->unique();
                                                $outputOutcomes = OutputOutcome::whereIn('id', $outputIds)->get()->keyBy('id');

                                                // 3. Susun Data
                                                $tanggalPelaksanaanKegiatan = [];
                                                $groupedByTanggal = $materis->groupBy('id_tanggal_pelaksanaan_kegiatan');

                                                foreach ($groupedByTanggal as $idTanggal => $itemsByTanggal) {
                                                    $outputKunciList = [];
                                                    $groupedByOutput = $itemsByTanggal->groupBy('id_output_outcome');

                                                    foreach ($groupedByOutput as $idOutput => $itemsByOutput) {
                                                        $daftarMateriList = [];

                                                        foreach ($itemsByOutput as $row) {
                                                            $tujuanMateriList = [];

                                                            if ($row->tujuanMateri) {
                                                                foreach ($row->tujuanMateri as $tujuan) {
                                                                    $tujuanMateriList[] = [
                                                                        'tujuan' => $tujuan->tujuan,
                                                                        'karakter' => $tujuan->karakter,
                                                                        'indikator' => $tujuan->indikator,
                                                                    ];
                                                                }
                                                            }

                                                            $daftarMateriList[] = [
                                                                'materi' => $row->materi,
                                                                'tujuanMateri' => $tujuanMateriList,
                                                            ];
                                                        }

                                                        $outputString = $outputOutcomes->get($idOutput)?->output_kunci ?? 'Output Tidak Ditemukan';

                                                        $outputKunciList[] = [
                                                            'id_output_outcome' => $outputString,
                                                            'daftarMateri' => $daftarMateriList,
                                                        ];
                                                    }

                                                    // Untuk mendapatkan nama Event/Tanggal aslinya, kamu mungkin perlu
                                                    // meload relasi TanggalPelaksanaanKegiatan di awal jika tersedia.
                                                    // Sementara kita tampilkan ID-nya sesuai kode awalmu.
                                                    $tanggalPelaksanaanKegiatan[] = [
                                                        'id_tanggal_pelaksanaan_kegiatan' => $idTanggal,
                                                        'id_materi' => $itemsByTanggal[0]->id,
                                                        'nama_event' => $itemsByTanggal[0]->tanggalPelaksanaanKegiatan->nama_event_dengan_tanggal,
                                                        'outputKunci' => $outputKunciList,
                                                    ];
                                                }

                                                return $tanggalPelaksanaanKegiatan;
                                            })
                                            ->schema([
                                                TextEntry::make('id_materi') // Sesuai key array
                                                    ->label('Peran')
                                                    ->hidden(),
                                                TextEntry::make('id_tanggal_pelaksanaan_kegiatan') // Sesuai key array
                                                    ->label('Peran')
                                                    ->hidden(),
                                                TextEntry::make('nama_event')
                                                    ->label('Event')
                                                    ->badge()
                                                    ->color('success')
                                                    ->icon('heroicon-m-calendar')
                                                    ->suffixAction(
                                                        Action::make('edit_panitia')
                                                            ->label('Edit Kepanitiaan')
                                                            ->icon('heroicon-m-pencil-square')
                                                            ->url(function (Get $get) {
                                                                $idMateri = $get('id_materi');
                                                                return route("filament.admin.resources.daftar-materis.edit", [
                                                                    'record' => $idMateri,
                                                                ]);
                                                            }),
                                                    )
                                                    ->suffixAction(
                                                        Action::make('delete_panitia')
                                                            ->label(function (Get $get) {
                                                                $namaEvent = $get('nama_event');
                                                                return 'Hapus Semua Panitia event ' . $namaEvent;
                                                            })
                                                            ->color('danger')
                                                            ->icon('heroicon-m-trash')
                                                            ->requiresConfirmation()
                                                            ->action(function (Get $get) {
                                                                $idEvent = $get('id_tanggal_pelaksanaan_kegiatan');
                                                                DaftarMateri::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)->delete();
                                                            })
                                                            ->after(fn() => redirect(request()->header('Referer')))
                                                            ->successNotificationTitle('Semua panitia berhasil dihapus')
                                                    ),

                                                // Level 2: Output Kunci
                                                RepeatableEntry::make('outputKunci')
                                                    ->hiddenLabel()
                                                    ->contained(false)
                                                    ->schema([
                                                        TextEntry::make('id_output_outcome')
                                                            ->label('Output Kunci')
                                                            ->color('primary')
                                                            ->weight('bold')
                                                            ->icon('heroicon-m-flag'),

                                                        // Level 3: Daftar Materi
                                                        RepeatableEntry::make('daftarMateri')
                                                            ->hiddenLabel()
                                                            ->contained(true)
                                                            ->schema([
                                                                TextEntry::make('materi')
                                                                    ->label('Materi')
                                                                    ->weight('bold')
                                                                    ->columnSpanFull(),

                                                                // Level 4: Tujuan Materi
                                                                RepeatableEntry::make('tujuanMateri')
                                                                    ->label('Tujuan & Indikator')
                                                                    ->table([
                                                                        TableColumn::make('Tujuan'),
                                                                        TableColumn::make('Karakter'),
                                                                        TableColumn::make('Indikator'),
                                                                    ])
                                                                    ->schema([
                                                                        TextEntry::make('tujuan')->label('Tujuan'),
                                                                        TextEntry::make('karakter')->label('Karakter'),
                                                                        TextEntry::make('indikator')->label('Indikator'),
                                                                    ])
                                                                    ->columns(3)
                                                                    ->columnSpanFull(),
                                                            ]),
                                                    ]),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Daftar Kebutuhan')
                            ->icon($statusKebutuhan['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('kebutuhan_state')
                                    ->heading($statusKebutuhan['data'])
                                    ->description($statusKebutuhan['is_found'] ? 'Daftar kebutuhan sudah tercatat.' : 'Belum ada kebutuhan yang dicatat.')
                                    ->icon($statusKebutuhan['icon'])
                                    ->footer([
                                        Action::make('actionKebutuhan')
                                            ->label($statusKebutuhan['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url($statusKebutuhan['url'])
                                            ->color($statusKebutuhan['color'])
                                            ->icon($statusKebutuhan['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ]),
                            ]),
                        Tab::make('Daftar SDM Non Panitia')
                            ->schema([
                                // Sesuaikan dengan logika SDM Non Panitia jika sudah ada modelnya nanti
                            ]),

                        Tab::make('Daftar Peserta')
                            ->schema([
                                // Sesuaikan dengan logika peserta jika sudah ada modelnya nanti
                            ]),
                        Tab::make('Linimasa Project')
                            ->icon($statusLinimasa['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('linimasa_state')
                                    ->heading($statusLinimasa['data'])
                                    ->description($statusLinimasa['is_found'] ? 'Linimasa project sudah tersedia.' : 'Belum ada linimasa yang dibuat.')
                                    ->icon($statusLinimasa['icon'])
                                    ->footer([
                                        Action::make('actionLinimasa')
                                            ->label($statusLinimasa['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url($statusLinimasa['url'])
                                            ->color($statusLinimasa['color'])
                                            ->icon($statusLinimasa['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
