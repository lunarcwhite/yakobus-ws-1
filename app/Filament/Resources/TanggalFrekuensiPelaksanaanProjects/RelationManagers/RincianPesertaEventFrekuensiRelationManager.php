<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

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
use App\Models\KepalaUnit;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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
        return $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Membuat rincian daftar peserta')
            ->exists();
    }

    public function isReadOnly(): bool
    {
        if (auth()->user()->employee->id == $this->ownerRecord->id_employee) {
            return false;
        }
        return true;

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
                Action::make('tarikDataSiswa')
                    ->label('Tarik Data Siswa')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('info')
                    ->closeModalByClickingAway(false)
                    ->hidden(fn() => $this->isReadOnly())
                    ->schema([
                        Select::make('id_sasaran_peserta')
                            ->label('Kelas')
                            ->options(function () {
                                return Kelas::pluck('nama_kelas', 'id');
                            })
                            ->required()
                            ->live(),
                        Select::make('nama_rombongan_belajar')
                            ->label('Rombongan Belajar')
                            ->multiple()
                            ->preload()
                            ->options(function (callable $get) {
                                $idKelas = $get('id_sasaran_peserta');
                                if ($idKelas) {
                                    return \App\Models\BranchKelas::where('id_kelas', $idKelas)
                                        ->pluck('nama_branch', 'id');
                                }
                                return [];
                            }),
                    ])
                    ->action(function (array $data) {
                        $kelas = Kelas::with('jenjang')->find($data['id_sasaran_peserta']);
                        if (!$kelas) return;

                        $jenjang = $kelas->jenjang;
                        if (!$jenjang) return;

                        $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

                        // Get Siswa in this Kelas
                        $query = Siswa::where('id_kelas', $kelas->id);

                        // Filter by rombongan belajar if selected
                        if (!empty($data['nama_rombongan_belajar'])) {
                            $query->whereIn('id_branch_kelas', $data['nama_rombongan_belajar']);
                        }

                        $siswas = $query->get();

                        $countAdded = 0;
                        foreach ($siswas as $siswa) {
                            $exists = RincianPesertaEventFrekuensi::where([
                                'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                'id_kategori_aktor' => $kategoriAktor->id,
                                'nama_peserta' => $siswa->nama_lengkap,
                            ])->exists();

                            if (!$exists) {
                                RincianPesertaEventFrekuensi::create([
                                    'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                    'id_kategori_aktor' => $kategoriAktor->id,
                                    'jenjang' => $jenjang->jenjang,
                                    'nama_peserta' => $siswa->nama_lengkap,
                                    'unit' => $siswa->nama_rombongan_belajar,
                                ]);
                                $countAdded++;
                            }
                        }

                        if ($countAdded > 0) {
                            $this->updateLinimasa();

                            Notification::make()
                                ->title('Berhasil menarik data')
                                ->body($countAdded . " data siswa baru telah ditambahkan.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Tidak ada data baru')
                                ->body("Semua data siswa dari pilihan ini sudah ada.")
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

                        $countAdded = 0;
                        foreach ($employees as $employee) {
                            $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => $employee->job_position ?? 'Guru']);

                            $exists = RincianPesertaEventFrekuensi::where([
                                'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                'id_kategori_aktor' => $kategoriAktor->id,
                                'nama_peserta' => $employee->nama,
                            ])->exists();

                            if (!$exists) {
                                RincianPesertaEventFrekuensi::create([
                                    'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                    'id_kategori_aktor' => $kategoriAktor->id,
                                    'jenjang' => $employee->job_level ?? 'Guru',
                                    'nama_peserta' => $employee->nama,
                                    'unit' => $employee->unit,
                                ]);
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

                        $countAdded = 0;
                        foreach ($kepalaUnits as $item) {
                            $namaPeserta = $item->employee->nama ?? 'Unknown';
                            $namaOrg = $item->organization->nama_organization ?? 'Unknown';

                            $exists = RincianPesertaEventFrekuensi::where([
                                'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                'id_kategori_aktor' => $kategoriAktor->id,
                                'nama_peserta' => $namaPeserta,
                            ])->exists();

                            if (!$exists) {
                                RincianPesertaEventFrekuensi::create([
                                    'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                    'id_kategori_aktor' => $kategoriAktor->id,
                                    'jenjang' => $namaOrg,
                                    'nama_peserta' => $namaPeserta,
                                    'unit' => $namaOrg
                                ]);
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
