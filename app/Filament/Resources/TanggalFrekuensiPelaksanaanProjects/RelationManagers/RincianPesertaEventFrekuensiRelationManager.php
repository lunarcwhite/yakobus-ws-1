<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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

class RincianPesertaEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'rincianPeserta';

    protected static ?string $title = 'Rincian Peserta';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Membuat daftar rincian daftar peserta')
            ->exists();
    }

    public function isReadOnly(): bool
    {
        if ($this->getOwnerRecord()->submitted_at !== null) {
            return true;
        }

        $linimasa = $this->getOwnerRecord()->linimasaProgramKerja()
            ->where('kegiatan', 'Membuat daftar rincian daftar peserta')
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
                    ->modalDescription('Setelah divalidasi, data tidak dapat diubah lagi.')
                    ->hidden(fn() => $this->isReadOnly())
                    ->action(function () {
                        $this->getOwnerRecord()->linimasaProgramKerja()
                            ->where('kegiatan', 'Membuat daftar rincian daftar peserta')
                            ->update([
                                'aktual_selesai' => now(),
                                'status' => 1,
                            ]);

                        Notification::make()
                            ->title('Data peserta berhasil divalidasi')
                            ->success()
                            ->send();
                    })
                    ->after(fn() => $this->dispatch('linimasaUpdated')),
                Action::make('tarikDataSiswa')
                    ->label('Tarik Data Siswa')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('info')
                    ->closeModalByClickingAway(false)
                    ->hidden(fn() => $this->isReadOnly())
                    ->schema([
                        Select::make('id_sasaran_peserta')
                            ->label('Sasaran Peserta')
                            ->options(function () {
                                return SasaranPesertaEventFrekuensi::where('id_tgl_event_frekuensi', $this->getOwnerRecord()->id)
                                    ->with('jenjang')
                                    ->get()
                                    ->mapWithKeys(function ($item) {
                                        return [$item->id => $item->jenjang->jenjang ?? 'Unknown Jenjang'];
                                    });
                             })
                             ->required(),
                    ])
                    ->action(function (array $data) {
                        $sasaran = SasaranPesertaEventFrekuensi::find($data['id_sasaran_peserta']);
                        if (!$sasaran) return;

                        $jenjang = $sasaran->jenjang;
                        if (!$jenjang) return;

                        $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

                        // Get all Siswa in this Jenjang
                        $siswas = Siswa::whereIn('id_kelas', function ($query) use ($jenjang) {
                            $query->select('id')->from('kelas')->where('id_jenjang', $jenjang->id);
                        })->get();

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
                                ]);
                                $countAdded++;
                            }
                        }

                        if ($countAdded > 0) {
                            Notification::make()
                                ->title('Berhasil menarik data')
                                ->body($countAdded . " data siswa baru telah ditambahkan.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Tidak ada data baru')
                                ->body("Semua data siswa dari jenjang ini sudah ada.")
                                ->info()
                                ->send();
                        }
                    }),
                Action::make('tarikDataGuru')
                    ->label('Tarik Data Guru')
                    ->icon('heroicon-m-user-group')
                    ->color('success')
                    ->closeModalByClickingAway(false)
                    ->hidden(fn() => $this->isReadOnly())
                    ->schema([
                        Select::make('id_employees')
                            ->label('Pilih Guru / Karyawan')
                            ->multiple()
                            ->options(Employee::pluck('nama', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Guru']);
                        $employees = Employee::whereIn('id', $data['id_employees'])->get();

                        $countAdded = 0;
                        foreach ($employees as $employee) {
                            $exists = RincianPesertaEventFrekuensi::where([
                                'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                'id_kategori_aktor' => $kategoriAktor->id,
                                'nama_peserta' => $employee->nama,
                            ])->exists();

                            if (!$exists) {
                                RincianPesertaEventFrekuensi::create([
                                    'id_tgl_frekuensi' => $this->getOwnerRecord()->id,
                                    'id_kategori_aktor' => $kategoriAktor->id,
                                    'jenjang' => 'Guru',
                                    'nama_peserta' => $employee->nama,
                                ]);
                                $countAdded++;
                            }
                        }

                        if ($countAdded > 0) {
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
                                ]);
                                $countAdded++;
                            }
                        }

                        if ($countAdded > 0) {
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
                    ->label('Tambah peserta'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
