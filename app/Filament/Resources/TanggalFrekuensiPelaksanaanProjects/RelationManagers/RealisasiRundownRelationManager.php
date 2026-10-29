<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Filament\Tables\HeaderActionGroup;
use App\Models\DaftarMateriEventFrekuensiPersiapan;
use App\Models\RundownTanggalFrekuensiPersiapan;
use App\Models\RundownEventFrekuensiPersiapan;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Grouping\Group;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;

class RealisasiRundownRelationManager extends RelationManager
{
    protected static string $relationship = 'rundownEventPersiapan';

    protected static ?string $title = 'Realisasi Rundown';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $hasPlanningData = $ownerRecord->rundownTanggal()->exists();

        return Tab::make('Realisasi Rundown')
            ->badge($hasPlanningData ? '✓' : 'i')
            ->badgeColor($hasPlanningData ? 'success' : 'gray')
            ->icon('heroicon-o-clock');
    }

    public function isReadOnly(): bool
    {
        $user = auth()->user();
        if ($user?->hasRole('SUPER_ADMIN')) {
            return false;
        }

        if ($user?->employee && $user->employee->id == $this->ownerRecord->id_employee) {
            return false;
        }

        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                DatePicker::make('rundownTanggalPersiapan.tanggal')
                    ->label('Tanggal Jadwal')
                    ->disabled()
                    ->native(false)
                    ->dehydrated(false)
                    ->columnSpanFull(),
                Textarea::make('aktivitas')
                    ->disabled()
                    ->rows(3)
                    ->columnSpanFull(),
                Grid::make(2)
                    ->schema([
                        TimePicker::make('jam_mulai')
                            ->label('Target Mulai')
                            ->seconds(false)
                            ->disabled(),
                        TimePicker::make('jam_selesai')
                            ->label('Target Selesai')
                            ->seconds(false)
                            ->disabled(),
                    ]),
                Grid::make(2)
                    ->schema([
                        Select::make('id_daftar_materi_persiapan')
                            ->label('Materi')
                            ->options(function () {
                                return DaftarMateriEventFrekuensiPersiapan::where('id_tgl_frekuensi', $this->getOwnerRecord()->id)
                                    ->pluck('materi', 'id');
                            })
                            ->disabled()
                            ->searchable()
                            ->preload(),
                        TextInput::make('PIC')
                            ->disabled(),
                    ]),
                TextInput::make('lokasi')
                    ->disabled(),
                Grid::make(3)
                    ->schema([
                        DatePicker::make('aktual_tanggal')
                            ->label('Aktual Tanggal')
                            ->native(false)
                            ->placeholder(fn($record) => $record?->rundownTanggalPersiapan?->tanggal ? \Carbon\Carbon::parse($record->rundownTanggalPersiapan->tanggal)->format('Y-m-d') : null)
                            ->afterStateHydrated(function ($state, $record, Forms\Components\DatePicker $component) {
                                if (!$state && $record?->rundownTanggalPersiapan?->tanggal) {
                                    $component->state(\Carbon\Carbon::parse($record->rundownTanggalPersiapan->tanggal)->format('Y-m-d'));
                                }
                            }),
                        TimePicker::make('aktual_mulai')
                            ->label('Aktual Mulai')
                            ->seconds(false)
                            ->placeholder(fn($record) => $record?->jam_mulai ? \Carbon\Carbon::parse($record->jam_mulai)->format('H:i') : null)
                            ->afterStateHydrated(function ($state, $record, Forms\Components\TimePicker $component) {
                                if (!$state && $record?->jam_mulai) {
                                    $component->state(\Carbon\Carbon::parse($record->jam_mulai)->format('H:i:s'));
                                }
                            }),
                        TimePicker::make('aktual_selesai')
                            ->label('Aktual Selesai')
                            ->seconds(false)
                            ->placeholder(fn($record) => $record?->jam_selesai ? \Carbon\Carbon::parse($record->jam_selesai)->format('H:i') : null)
                            ->afterStateHydrated(function ($state, $record, Forms\Components\TimePicker $component) {
                                if (!$state && $record?->jam_selesai) {
                                    $component->state(\Carbon\Carbon::parse($record->jam_selesai)->format('H:i:s'));
                                }
                            }),
                    ]),
                Checkbox::make('materi_tersampaikan')
                    ->label('Ceklis Materi Tersampaikan'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('aktivitas')
            ->modifyQueryUsing(
                fn(\Illuminate\Database\Eloquent\Builder $query) => $query
                    ->with(['daftarMateriPersiapan', 'rundownTanggalPersiapan'])
                    ->select('rundown_event_frekuensi_persiapans.*')
                    ->selectRaw('rundown_tanggal_frekuensi_persiapans.tanggal as tanggal_rundown')
                    ->selectRaw('rundown_tanggal_frekuensi_persiapans.keterangan as keterangan_rundown')
                    ->orderBy('tanggal_rundown')
                    ->orderBy('jam_mulai')
            )
            ->columns([
                TextColumn::make('jam_mulai')
                    ->alignCenter()
                    ->label('Target Mulai')
                    ->time('H:i')
                    ->sortable(),
                TextColumn::make('jam_selesai')
                    ->alignCenter()
                    ->label('Target Selesai')
                    ->time('H:i')
                    ->sortable(),
                TextColumn::make('aktivitas')
                    ->label('Aktivitas')
                    ->wrap()
                    ->searchable()
                    ->description(function ($record) {
                        if (!empty($record->aktual_tanggal) && !empty($record->tanggal_rundown) && $record->aktual_tanggal !== $record->tanggal_rundown) {
                            return '⚠️ Pelaksanaan geser: ' . \Carbon\Carbon::parse($record->aktual_tanggal)->format('d M Y');
                        }
                        return null;
                    }),
                TextColumn::make('daftarMateriPersiapan.materi')
                    ->label('Materi')
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('PIC')
                    ->label('PIC')
                    ->placeholder('-'),
                TextColumn::make('lokasi')
                    ->label('Lokasi')
                    ->placeholder('-'),
                TextColumn::make('aktual_tanggal')
                    ->label('Tgl Aktual')
                    ->alignCenter()
                    ->date('d M Y')
                    ->placeholder(fn ($record) => $record->tanggal_rundown ? \Carbon\Carbon::parse($record->tanggal_rundown)->format('d M Y') . ' (Sesuai)' : '-')
                    ->badge()
                    ->color(fn ($record) => (!empty($record->aktual_tanggal) && $record->aktual_tanggal !== $record->tanggal_rundown) ? 'warning' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('aktual_mulai')
                    ->alignCenter()
                    ->label('Aktual Mulai')
                    ->time('H:i'),
                TextColumn::make('aktual_selesai')
                    ->alignCenter()
                    ->label('Aktual Selesai')
                    ->time('H:i'),
                CheckboxColumn::make('materi_tersampaikan')
                    ->label('Materi Tersampaikan')
                    ->alignCenter()
                    ->disabled(fn() => $this->isReadOnly())
                    ->afterStateUpdated(function ($record) {
                        $this->autoFillAktualTanggalIfEmpty($record);
                        $this->updateLinimasa();
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'aktivitas',
                    'daftarMateriPersiapan.materi',
                    'PIC',
                    'lokasi',
                ],
            ))
            ->groups([
                Group::make('tanggal_rundown')
                    ->label('Tanggal')
                    ->getTitleFromRecordUsing(fn($record) => \Carbon\Carbon::parse($record->tanggal_rundown)->format('l, d F Y') . ($record->keterangan_rundown ? " ({$record->keterangan_rundown})" : ""))
                    ->scopeQueryByKeyUsing(fn($query, ?string $key) => blank($key) ? $query->whereNull('rundown_tanggal_frekuensi_persiapans.tanggal') : $query->where('rundown_tanggal_frekuensi_persiapans.tanggal', $key))
                    ->orderQueryUsing(fn($query, string $direction) => $query->orderBy('rundown_tanggal_frekuensi_persiapans.tanggal', $direction))
                    ->groupQueryUsing(fn($query) => $query->groupBy('rundown_tanggal_frekuensi_persiapans.tanggal'))
                    ->collapsible(),
            ])
            ->defaultGroup('tanggal_rundown')
            ->headerActions([
                HeaderActionGroup::make('Pengisian Realisasi', [
                    Action::make('salin_target_ke_realisasi')
                        ->label('Salin Target ke Realisasi')
                        ->icon('heroicon-m-bolt')
                        ->color('success')
                        ->hidden(fn() => $this->isReadOnly())
                        ->modalHeading('Salin Target Rencana ke Realisasi')
                        ->modalDescription('Salin jadwal target rencana ke realisasi aktual secara otomatis. Anda tetap dapat menyesuaikan jam sesudahnya.')
                        ->modalSubmitActionLabel('Salin Target')
                        ->form([
                            Select::make('target_scope')
                                ->label('Pilih Cakupan Hari')
                                ->options(function () {
                                    $options = ['all' => 'Semua Hari (Seluruh Rundown)'];
                                    $hariList = RundownTanggalFrekuensiPersiapan::where('id_tgl_frekuensi', $this->getOwnerRecord()->id)
                                        ->orderBy('tanggal')
                                        ->get();
                                    foreach ($hariList as $h) {
                                        $tgl = \Carbon\Carbon::parse($h->tanggal)->format('l, d F Y');
                                        $options[$h->id] = $h->keterangan ? "$tgl ({$h->keterangan})" : $tgl;
                                    }
                                    return $options;
                                })
                                ->default('all')
                                ->required(),
                            Grid::make(2)
                                ->schema([
                                    Checkbox::make('isi_tanggal')
                                        ->label('Set Tanggal Aktual = Tanggal Jadwal')
                                        ->helperText('Otomatis mengisi tanggal aktual dengan tanggal rencana.')
                                        ->default(true),
                                    Checkbox::make('tandai_tersampaikan')
                                        ->label('Tandai Materi Tersampaikan')
                                        ->helperText('Otomatis mencentang materi tersampaikan.')
                                        ->default(true),
                                    Checkbox::make('isi_jam')
                                        ->label('Set Jam Mulai & Selesai = Target')
                                        ->helperText('Menyalin jam mulai & jam selesai dari target.')
                                        ->default(true),
                                    Checkbox::make('overwrite_existing')
                                        ->label('Timpa Data yang Sudah Diisi')
                                        ->helperText('Jika tidak dicentang, hanya baris kosong yang diperbarui.')
                                        ->default(false),
                                ]),
                        ])
                        ->action(function (array $data) {
                            $owner = $this->getOwnerRecord();
                            $query = RundownEventFrekuensiPersiapan::query()
                                ->whereHas('rundownTanggalPersiapan', function ($q) use ($owner) {
                                    $q->where('id_tgl_frekuensi', $owner->id);
                                })
                                ->with('rundownTanggalPersiapan');

                            if ($data['target_scope'] !== 'all') {
                                $query->where('id_tanggal_rundown_persiapan', $data['target_scope']);
                            }

                            $items = $query->get();
                            $count = 0;

                            foreach ($items as $item) {
                                $update = [];

                                if ($data['isi_tanggal'] && (empty($item->aktual_tanggal) || $data['overwrite_existing'])) {
                                    $jadwalTgl = $item->rundownTanggalPersiapan?->tanggal;
                                    if ($jadwalTgl) {
                                        $update['aktual_tanggal'] = $jadwalTgl;
                                    }
                                }

                                if ($data['isi_jam']) {
                                    if (empty($item->aktual_mulai) || $data['overwrite_existing']) {
                                        $update['aktual_mulai'] = $item->jam_mulai;
                                    }
                                    if (empty($item->aktual_selesai) || $data['overwrite_existing']) {
                                        $update['aktual_selesai'] = $item->jam_selesai;
                                    }
                                }

                                if ($data['tandai_tersampaikan'] && (!$item->materi_tersampaikan || $data['overwrite_existing'])) {
                                    $update['materi_tersampaikan'] = true;
                                }

                                if (!empty($update)) {
                                    $item->update($update);
                                    $count++;
                                }
                            }

                            $this->updateLinimasa();

                            Notification::make()
                                ->title("Target rencana berhasil disalin untuk {$count} aktivitas.")
                                ->success()
                                ->send();
                        }),

                    Action::make('set_tanggal_aktual')
                        ->label('Set Tanggal Aktual per Hari')
                        ->icon('heroicon-m-calendar-days')
                        ->color('warning')
                        ->hidden(fn() => $this->isReadOnly())
                        ->modalHeading('Sesuaikan Tanggal Aktual Pelaksanaan')
                        ->modalDescription('Pilih hari rundown rencana dan tentukan tanggal pelaksanaan aktual untuk seluruh sesi/aktivitas pada hari tersebut.')
                        ->modalSubmitActionLabel('Perbarui Tanggal')
                        ->form([
                            Select::make('id_tanggal_rundown_persiapan')
                                ->label('Hari / Tanggal Rundown Rencana')
                                ->options(function () {
                                    return RundownTanggalFrekuensiPersiapan::where('id_tgl_frekuensi', $this->getOwnerRecord()->id)
                                        ->orderBy('tanggal')
                                        ->get()
                                        ->mapWithKeys(function ($item) {
                                            $dateStr = \Carbon\Carbon::parse($item->tanggal)->format('l, d F Y');
                                            $label = $item->keterangan ? "$dateStr ({$item->keterangan})" : $dateStr;
                                            return [$item->id => $label];
                                        });
                                })
                                ->required()
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set) {
                                    $tglRecord = RundownTanggalFrekuensiPersiapan::find($state);
                                    if ($tglRecord) {
                                        $set('tanggal_aktual', $tglRecord->tanggal);
                                    }
                                }),
                            DatePicker::make('tanggal_aktual')
                                ->label('Tanggal Pelaksanaan Aktual Baru')
                                ->native(false)
                                ->required()
                                ->helperText('Seluruh sesi/aktivitas pada hari yang dipilih akan diset tanggal aktualnya ke tanggal ini.'),
                        ])
                        ->action(function (array $data) {
                            $idTanggal = $data['id_tanggal_rundown_persiapan'];
                            $tanggalAktual = $data['tanggal_aktual'];

                            $updated = RundownEventFrekuensiPersiapan::where('id_tanggal_rundown_persiapan', $idTanggal)
                                ->update(['aktual_tanggal' => $tanggalAktual]);

                            $this->updateLinimasa();

                            Notification::make()
                                ->title("Tanggal aktual berhasil diperbarui untuk {$updated} aktivitas.")
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_salin_target')
                        ->label('Salin Target ke Aktual')
                        ->icon('heroicon-m-bolt')
                        ->color('success')
                        ->hidden(fn() => $this->isReadOnly())
                        ->requiresConfirmation()
                        ->modalHeading('Salin Target Rencana untuk Baris Terpilih?')
                        ->modalDescription('Menyalin target jam dan tanggal ke realisasi aktual bagi baris-baris terpilih.')
                        ->action(function (Collection $records) {
                            foreach ($records as $record) {
                                $record->loadMissing('rundownTanggalPersiapan');
                                $record->update([
                                    'aktual_tanggal' => $record->rundownTanggalPersiapan?->tanggal ?? $record->aktual_tanggal,
                                    'aktual_mulai' => $record->jam_mulai,
                                    'aktual_selesai' => $record->jam_selesai,
                                    'materi_tersampaikan' => true,
                                ]);
                            }
                            $this->updateLinimasa();
                            Notification::make()
                                ->title('Target rencana berhasil disalin untuk ' . $records->count() . ' aktivitas.')
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulk_set_tanggal')
                        ->label('Set Tanggal Aktual')
                        ->icon('heroicon-m-calendar-days')
                        ->color('warning')
                        ->hidden(fn() => $this->isReadOnly())
                        ->form([
                            DatePicker::make('aktual_tanggal')
                                ->label('Tanggal Pelaksanaan Aktual')
                                ->native(false)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $records->each->update(['aktual_tanggal' => $data['aktual_tanggal']]);
                            $this->updateLinimasa();
                            Notification::make()
                                ->title('Tanggal aktual berhasil diperbarui untuk ' . $records->count() . ' aktivitas.')
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit Realisasi')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->disabled(fn() => $this->isReadOnly())
                    ->modalSubmitActionLabel('Simpan')
                    ->before(function (Model $record): void {
                        abort_unless(auth()->check(), 403);
                        $this->getOwnerRecord()->refresh();
                        abort_if($this->isReadOnly(), 403);
                        $record->refresh();
                        abort_unless($this->getRelationship()->whereKey($record->getKey())->exists(), 403);
                    })
                    ->after(function (Model $record, array $data): void {
                        if (!array_key_exists('aktual_tanggal', $data)) {
                            $this->autoFillAktualTanggalIfEmpty($record);
                        }
                        $this->updateLinimasa();
                    }),
            ]);
    }

    protected function autoFillAktualTanggalIfEmpty(?Model $record): void
    {
        if (!$record) {
            return;
        }

        if (empty($record->aktual_tanggal)) {
            $defaultDate = $record->tanggal_rundown ?? $record->rundownTanggalPersiapan?->tanggal;
            if ($defaultDate) {
                $record->newQuery()->whereKey($record->getKey())->update(['aktual_tanggal' => $defaultDate]);
                $record->aktual_tanggal = $defaultDate;
            }
        }
    }

    protected function updateLinimasa(): void
    {
        $record = $this->getOwnerRecord();
        $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;
        $minTanggal = $tanggalMulai ? \Illuminate\Support\Carbon::parse($tanggalMulai)->subMonth() : null;
        $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->subWeeks() : null;

        \App\Models\LinimasaEventFrekuensi::updateOrCreate(
            [
                'id_tgl_frekuensi' => $record->id,
                'kegiatan' => 'Update realisasi rundown',
                'input_phase' => 'Implementation and Monitoring',
            ],
            [
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => 'Realisasi rundown terupdate',
                'status' => 1,
                'aktual_selesai' => now(),
                'slug' => "{$record->id}/pelaksanaan?relation=realisasi_rundown",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}

