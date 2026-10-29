<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Filament\Tables\HeaderActionGroup;
use App\Models\BranchKelas;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Radio;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Schemas\Schema;
use App\Models\Siswa;
use App\Models\SasaranPesertaEventFrekuensi;
use App\Models\KategoriAktor;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\Kelas;
use App\Models\Employee;
use App\Models\Jenjang;
use App\Models\KepalaUnit;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;

class RincianPesertaEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'rincianPeserta';

    protected static ?string $title = 'Rincian Peserta';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $linimasa = $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Membuat rincian daftar peserta')
            ->first();

        $hasPlanningData = $linimasa?->status === 1;

        return Tab::make('Rincian Peserta')
            ->badge($hasPlanningData ? '✓' : 'i')
            ->badgeColor($hasPlanningData ? 'success' : 'gray')
            ->badgeTooltip($hasPlanningData ? 'Data peserta sudah diisi' : 'Belum ada data peserta')
            ->icon('heroicon-o-users');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->rincianPeserta()->exists()
            || $ownerRecord->sasaranPeserta()->exists()
            || $ownerRecord->linimasaProgramKerja()
                ->where('kegiatan', 'Membuat rincian daftar peserta')
                ->exists();
    }

    public function isReadOnly(): bool
    {
        $user = auth()->user();
        if ($user->hasRole('SUPER_ADMIN')) {
            return false;
        }

        if ($user->employee && $user->employee->id == $this->ownerRecord->id_employee) {
            return false;
        }

        if ($this->getOwnerRecord()->submitted_at !== null) {
            return true;
        }

        $linimasa = $this->getOwnerRecord()->linimasaProgramKerja()
            ->where('kegiatan', 'Membuat rincian daftar peserta')
            ->first();

        return $linimasa?->status === 1;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_kategori_aktor')
                    ->label('Kategori Aktor')
                    ->relationship('kategoriAktor', 'kategori')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->createOptionModalHeading('Tambah kategori aktor')
                    ->createOptionForm([
                        TextInput::make('kategori')
                            ->label('Kategori aktor')
                            ->required(),
                    ])
                    ->columnSpanFull(),
                TextInput::make('jenjang')
                    ->label('Jenjang')
                    ->placeholder('Contoh: SMP, SMA, atau biarkan kosong jika tidak relevan')
                    ->columnSpanFull(),
                TextInput::make('nama_peserta')
                    ->label('Nama Peserta')
                    ->placeholder('Nama lengkap peserta')
                    ->columnSpanFull(),
                TextInput::make('unit')
                    ->label('Unit / Rombongan Belajar')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn(\Illuminate\Database\Eloquent\Builder $query) => $query->with('kategoriAktor'))
            ->recordTitleAttribute('nama_peserta')
            ->columns([
                TextColumn::make('kategoriAktor.kategori')
                    ->label('Kategori Peserta')
                    ->sortable(),
                TextColumn::make('jenjang')
                    ->label('Jenjang')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('unit')
                    ->label('Unit / Rombel')
                    ->alignCenter()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('nama_peserta')
                    ->label('Nama Peserta')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'kategoriAktor.kategori',
                    'jenjang',
                    'unit',
                    'nama_peserta',
                ],
            ))
            ->groups([
                Group::make('kategoriAktor.kategori')
                    ->label('Kategori Aktor')
                    ->collapsible(),
                Group::make('jenjang')
                    ->label('Jenjang')
                    ->collapsible(),
            ])
            ->defaultGroup('kategoriAktor.kategori')
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('validate_data')
                    ->label('Validasi Data')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi data peserta?')
                    ->modalDescription('Validasi data ini untuk menyelesaikan kegiatan di linimasa.')
                    ->action(function () {
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Data peserta berhasil divalidasi')
                            ->success()
                            ->send();
                    }),
                Action::make('cetak_peserta')
                    ->label('Cetak Daftar Peserta')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->modalHeading('Opsi Cetak Daftar Peserta')
                    ->modalDescription('Pilih format kolom kehadiran yang ingin ditampilkan pada dokumen cetak PDF.')
                    ->modalSubmitActionLabel('Cetak PDF')
                    ->form([
                        Radio::make('format_kehadiran')
                            ->label('Format Kolom Kehadiran')
                            ->options([
                                'none' => 'Tanpa Kolom Kehadiran',
                                'checklist' => 'Kolom Ceklis Kehadiran (Kotak Centang / Checklist)',
                                'ttd' => 'Kolom Tanda Tangan / Paraf Kehadiran',
                            ])
                            ->default('none')
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $url = route('cetak.peserta', [
                            'id' => $this->getOwnerRecord()->id,
                            'format_kehadiran' => $data['format_kehadiran'] ?? 'none',
                        ]);

                        $this->js("window.open('{$url}', '_blank')");
                    }),
                HeaderActionGroup::make('Tarik Data', [
                    Action::make('tarikDataSiswa')
                        ->label('Tarik Data Siswa')
                        ->icon('heroicon-m-arrow-down-tray')
                        ->color('info')
                        ->closeModalByClickingAway(false)
                        ->hidden(fn() => $this->isReadOnly())
                        ->modalHeading('Tarik Data Peserta Didik (Siswa)')
                        ->modalDescription('Pilih satu atau beberapa kelas, atau langsung tarik seluruh siswa sekaligus.')
                        ->modalSubmitActionLabel('Tarik Data')
                        ->schema([
                            Select::make('id_sasaran_peserta')
                                ->label('Pilih Kelas')
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->live()
                                ->hidden(fn(callable $get) => !empty($get('tarik_semua_kelas')))
                                ->options(function () {
                                    return Kelas::with('jenjang')
                                        ->get()
                                        ->mapWithKeys(function ($k) {
                                            $prefix = $k->jenjang?->jenjang ? "[{$k->jenjang->jenjang}] " : '';
                                            return [$k->id => $prefix . $k->nama_kelas];
                                        });
                                })
                                ->helperText('Pilih satu atau beberapa kelas, atau centang opsi di bawah untuk menarik seluruh kelas.'),
                            Checkbox::make('tarik_semua_kelas')
                                ->label('Tarik Semua Kelas (Seluruh Siswa)')
                                ->helperText('Jika dicentang, seluruh siswa dari seluruh kelas akan ditarik sekaligus.')
                                ->live(),
                            Select::make('nama_rombongan_belajar')
                                ->label('Rombongan Belajar (Opsional)')
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->hidden(fn(callable $get) => !empty($get('tarik_semua_kelas')))
                                ->options(function (callable $get) {
                                    $idKelas = $get('id_sasaran_peserta');
                                    if (!empty($idKelas)) {
                                        $idKelas = is_array($idKelas) ? $idKelas : [$idKelas];
                                        return BranchKelas::with('kelas')
                                            ->whereIn('id_kelas', $idKelas)
                                            ->get()
                                            ->mapWithKeys(function ($b) {
                                                $suffix = $b->kelas?->nama_kelas ? " ({$b->kelas->nama_kelas})" : '';
                                                return [$b->id => $b->nama_branch . $suffix];
                                            });
                                    }
                                    return [];
                                })
                                ->helperText('Kosongkan untuk menarik semua rombongan belajar pada kelas yang dipilih.'),
                        ])
                        ->action(function (array $data) {
                            $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

                            $kelasQuery = Kelas::with('jenjang');

                            if (!empty($data['tarik_semua_kelas'])) {
                                $kelasList = $kelasQuery->get();
                            } elseif (!empty($data['id_sasaran_peserta'])) {
                                $kelasIds = is_array($data['id_sasaran_peserta']) ? $data['id_sasaran_peserta'] : [$data['id_sasaran_peserta']];
                                $kelasList = $kelasQuery->whereIn('id', $kelasIds)->get();
                            } else {
                                Notification::make()
                                    ->title('Peringatan')
                                    ->body('Pilih setidaknya satu kelas atau aktifkan opsi tarik semua kelas.')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            if ($kelasList->isEmpty()) {
                                Notification::make()
                                    ->title('Data kelas tidak ditemukan')
                                    ->body('Tidak ada data kelas yang sesuai dengan pilihan.')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            $targetKelasIds = $kelasList->pluck('id')->toArray();
                            $kelastMap = $kelasList->keyBy('id');

                            $siswaQuery = Siswa::whereIn('id_kelas', $targetKelasIds);

                            if (empty($data['tarik_semua_kelas']) && !empty($data['nama_rombongan_belajar'])) {
                                $branchIds = is_array($data['nama_rombongan_belajar']) ? $data['nama_rombongan_belajar'] : [$data['nama_rombongan_belajar']];
                                $siswaQuery->whereIn('id_branch_kelas', $branchIds);
                            }

                            $siswas = $siswaQuery->get();

                            if ($siswas->isEmpty()) {
                                Notification::make()
                                    ->title('Data siswa kosong')
                                    ->body('Tidak ditemukan data siswa pada kelas/rombongan belajar yang dipilih.')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            $existingPeserta = RincianPesertaEventFrekuensi::where([
                                'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                'id_kategori_aktor' => $kategoriAktor->id,
                            ])->pluck('nama_peserta')->flip();

                            $countAdded = 0;
                            foreach ($siswas as $siswa) {
                                if (!isset($existingPeserta[$siswa->nama_lengkap])) {
                                    $kelas = $kelastMap->get($siswa->id_kelas);
                                    $jenjangNama = $kelas?->jenjang?->jenjang ?? '-';

                                    RincianPesertaEventFrekuensi::create([
                                        'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                        'id_kategori_aktor' => $kategoriAktor->id,
                                        'jenjang' => $jenjangNama,
                                        'nama_peserta' => $siswa->nama_lengkap,
                                        'unit' => $siswa->nama_rombongan_belajar ?? ($kelas?->nama_kelas ?? '-'),
                                    ]);

                                    $existingPeserta[$siswa->nama_lengkap] = true;
                                    $countAdded++;
                                }
                            }

                            if ($countAdded > 0) {
                                $this->updateLinimasa();

                                Notification::make()
                                    ->title('Berhasil menarik data')
                                    ->body("{$countAdded} data siswa baru telah berhasil ditambahkan.")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Tidak ada data baru')
                                    ->body('Semua data siswa dari pilihan ini sudah ada dalam rincian peserta.')
                                    ->info()
                                    ->send();
                            }
                        }),
                    Action::make('tarikDataGuru')
                        ->label('Tarik Data Guru/Karyawan')
                        ->icon('heroicon-m-user-group')
                        ->color('success')
                        ->closeModalByClickingAway(false)
                        ->hidden(fn() => $this->isReadOnly())
                        ->schema([
                            Select::make('unit')
                                ->label('Unit')
                                ->options(Employee::whereNotNull('unit')->distinct()->pluck('unit', 'unit'))
                                ->searchable()
                                ->preload()
                                ->live(),
                            Select::make('job_positions')
                                ->label('Pilih Kategori')
                                ->multiple()
                                ->options(function (callable $get) {
                                    $unit = $get('unit');
                                    $query = Employee::whereNotNull('job_position')->distinct();
                                    if ($unit) {
                                        $query->where('unit', $unit);
                                    }
                                    return $query->pluck('job_position', 'job_position');
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->required(fn(callable $get) => empty($get('employee_ids'))),
                            Select::make('employee_ids')
                                ->label('Pilih Guru/Karyawan Secara Langsung')
                                ->multiple()
                                ->options(function (callable $get) {
                                    $unit = $get('unit');
                                    $jobPositions = $get('job_positions');
                                    $query = Employee::query();
                                    if ($unit) {
                                        $query->where('unit', $unit);
                                    }
                                    if (!empty($jobPositions)) {
                                        $query->whereIn('job_position', $jobPositions);
                                    }
                                    return $query->pluck('nama', 'id');
                                })
                                ->searchable()
                                ->preload()
                                ->required(fn(callable $get) => empty($get('job_positions'))),
                        ])
                        ->action(function (array $data) {
                            $employees = collect();
                            if (!empty($data['employee_ids'])) {
                                $employees = Employee::whereIn('id', $data['employee_ids'])->get();
                            } elseif (!empty($data['job_positions'])) {
                                $query = Employee::whereIn('job_position', $data['job_positions']);
                                if (!empty($data['unit'])) {
                                    $query->where('unit', $data['unit']);
                                }
                                $employees = $query->get();
                            }

                            $existingPeserta = RincianPesertaEventFrekuensi::where('id_tgl_frekuensi', $this->getOwnerRecord()->id)
                                ->pluck('nama_peserta')
                                ->flip();

                            $kategoriMap = [];
                            $countAdded = 0;
                            foreach ($employees as $employee) {
                                if (!isset($existingPeserta[$employee->nama])) {
                                    $katName = $employee->job_position ?? 'Guru';
                                    if (!isset($kategoriMap[$katName])) {
                                        $kategoriMap[$katName] = KategoriAktor::firstOrCreate(['kategori' => $katName])->id;
                                    }

                                    RincianPesertaEventFrekuensi::create([
                                        'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                        'id_kategori_aktor' => $kategoriMap[$katName],
                                        'jenjang' => $employee->job_level ?? 'Guru',
                                        'nama_peserta' => $employee->nama,
                                        'unit' => $employee->unit,
                                    ]);
                                    $existingPeserta[$employee->nama] = true;
                                    $countAdded++;
                                }
                            }

                            if ($countAdded > 0) {
                                $this->updateLinimasa();

                                Notification::make()
                                    ->title('Berhasil menarik data guru')
                                    ->body($countAdded . " data guru baru telah ditambahkan.")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Tidak ada data baru')
                                    ->body("Semua guru yang dipilih sudah ada dalam rincian peserta.")
                                    ->info()
                                    ->send();
                            }
                        }),
                    Action::make('tarikDataKepalaUnit')
                        ->label('Tarik Data Head Division')
                        ->icon('heroicon-m-user-circle')
                        ->color('gray')
                        ->schema([
                            Select::make('id_kepala_units')
                                ->label('Pilih Head Division')
                                ->multiple()
                                ->options(KepalaUnit::with(['employee', 'organization'])->get()->mapWithKeys(function ($item) {
                                    return [$item->id => ($item->employee->nama ?? 'Unknown') . ' - ' . ($item->organization->nama_organization ?? 'Unknown')];
                                }))
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        ->closeModalByClickingAway(false)
                        ->hidden(fn() => $this->isReadOnly())
                        ->action(function (array $data) {
                            $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Head division']);
                            $kepalaUnits = KepalaUnit::whereIn('id', $data['id_kepala_units'])->with(['employee', 'organization'])->get();

                            $existingPeserta = RincianPesertaEventFrekuensi::where([
                                'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                'id_kategori_aktor' => $kategoriAktor->id,
                            ])->pluck('nama_peserta')->flip();

                            $countAdded = 0;
                            foreach ($kepalaUnits as $item) {
                                $namaPeserta = $item->employee->nama ?? 'Unknown';
                                $namaOrg = $item->organization->nama_organization ?? 'Unknown';

                                if (!isset($existingPeserta[$namaPeserta])) {
                                    RincianPesertaEventFrekuensi::create([
                                        'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                        'id_kategori_aktor' => $kategoriAktor->id,
                                        'jenjang' => $namaOrg,
                                        'nama_peserta' => $namaPeserta,
                                        'unit' => $namaOrg
                                    ]);
                                    $existingPeserta[$namaPeserta] = true;
                                    $countAdded++;
                                }
                            }

                            if ($countAdded > 0) {
                                $this->updateLinimasa();

                                Notification::make()
                                    ->title('Berhasil menarik data Head Division')
                                    ->body($countAdded . " data Head Division baru telah ditambahkan.")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Tidak ada data baru')
                                    ->body("Semua Head Division yang dipilih sudah ada dalam rincian peserta.")
                                    ->info()
                                    ->send();
                            }
                        }),
                ]),
                CreateAction::make()
                    ->label('Tambah peserta')
                    ->after(fn() => $this->updateLinimasa()),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(fn() => $this->updateLinimasa()),
                DeleteAction::make()
                    ->after(fn() => $this->updateLinimasa()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(fn() => $this->updateLinimasa()),
                ]),
            ]);
    }

    protected function updateLinimasa(): void
    {
        $this->getOwnerRecord()->linimasaProgramKerja()
            ->where('kegiatan', 'Membuat rincian daftar peserta')
            ->update([
                'aktual_selesai' => now(),
                'status' => 1,
            ]);

        $this->dispatch('linimasaUpdated');
    }
}
