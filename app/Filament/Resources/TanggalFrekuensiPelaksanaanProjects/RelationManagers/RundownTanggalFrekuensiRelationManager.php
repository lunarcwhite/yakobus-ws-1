<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\RundownTanggalFrekuensi;
use App\Models\RundownTanggalFrekuensiPersiapan;
use App\Models\RundownEventFrekuensiPersiapan;
use App\Models\DaftarMateriEventFrekuensiPersiapan;
use App\Models\Employee;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Grouping\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;

class RundownTanggalFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'rundownEventPersiapan';

    protected static ?string $title = 'Rundown Event';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $linimasa = $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar rundown')
            ->first();
        $isValidated = $linimasa?->status === 1;

        $hasPlanningData = $ownerRecord->rundownTanggal()->exists();

        return Tab::make('Rundown Event')
            ->badge($hasPlanningData ? '✓' : 'i')
            ->badgeColor($hasPlanningData ? 'success' : 'gray')
            ->badgeTooltip($isValidated
                ? 'Data sudah divalidasi'
                : ($hasPlanningData ? 'Data diisi di fase Planning (Belum divalidasi)' : 'Belum ada data di fase Planning (Belum divalidasi)'))
            ->icon($isValidated ? 'heroicon-o-check-badge' : 'heroicon-o-clock');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->rundownPersiapan()->exists()
            || $ownerRecord->rundownTanggal()->exists()
            || $ownerRecord->linimasaProgramKerja()
                ->where('kegiatan', 'Validasi daftar rundown')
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
            ->where('kegiatan', 'Validasi daftar rundown')
            ->first();

        return $linimasa?->status === 1;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('id_tanggal_rundown_persiapan')
                    ->label('Tanggal Rundown')
                    ->options(function () {
                        return \App\Models\RundownTanggalFrekuensiPersiapan::where('id_tgl_frekuensi', $this->getOwnerRecord()->id)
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
                    ->createOptionModalHeading('Tambah Hari/Tanggal Rundown')
                    ->createOptionForm([
                        DatePicker::make('tanggal')
                            ->label('Tanggal')
                            ->native(false)
                            ->required(),
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(2),
                    ])
                    ->createOptionUsing(function (array $data) {
                        $data['id_tgl_frekuensi'] = $this->getOwnerRecord()->id;
                        return \App\Models\RundownTanggalFrekuensiPersiapan::create($data)->id;
                    })
                    ->columnSpanFull(),
                Grid::make(2)
                    ->schema([
                        TimePicker::make('jam_mulai')
                            ->seconds(false)
                            ->required(),
                        TimePicker::make('jam_selesai')
                            ->seconds(false)
                            ->required(),
                    ]),
                Textarea::make('aktivitas')
                    ->rows(3)
                    ->required()
                    ->columnSpanFull(),
                Grid::make(2)
                    ->schema([
                        Select::make('id_daftar_materi_persiapan')
                            ->label('Materi')
                            ->options(function () {
                                return DaftarMateriEventFrekuensiPersiapan::where('id_tgl_frekuensi', $this->getOwnerRecord()->id)
                                    ->pluck('materi', 'id');
                            })
                            ->searchable()
                            ->preload(),
                        TextInput::make('PIC')
                            ->suffixAction(
                                Action::make('pickEmployee')
                                    ->icon('heroicon-o-users')
                                    ->modalHeading('Pilih PIC')
                                    ->modalSubmitActionLabel('Pilih')
                                    ->modalWidth('lg')
                                    ->schema([
                                        Select::make('id_employee')
                                            ->options(Employee::pluck('nama', 'id')->toArray())
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Set $set) {
                                        $employee = Employee::find($data['id_employee']);
                                        if ($employee) {
                                            $set('PIC', $employee->nama);
                                        }
                                    })
                            ),
                    ]),
                TextInput::make('lokasi')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('aktivitas')
            ->modifyQueryUsing(fn(\Illuminate\Database\Eloquent\Builder $query) => $query
                ->with(['daftarMateriPersiapan'])
                ->select('rundown_event_frekuensi_persiapans.*')
                ->selectRaw('rundown_tanggal_frekuensi_persiapans.tanggal as tanggal_rundown')
                ->selectRaw('rundown_tanggal_frekuensi_persiapans.keterangan as keterangan_rundown')
                ->orderBy('tanggal_rundown')
                ->orderBy('jam_mulai')
            )
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data rundown')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->hidden(fn() => $this->isReadOnly())
                    ->action(function () {
                        $record = $this->getOwnerRecord();

                        DB::transaction(function () use ($record) {
                            $currentRundowns = $record->rundownTanggal()->with('rundownEvent')->get();
                            $materiMap = DaftarMateriEventFrekuensiPersiapan::where('id_tgl_frekuensi', $record->id)
                                ->whereNotNull('id_original')
                                ->pluck('id', 'id_original')
                                ->toArray();

                            foreach ($currentRundowns as $current) {
                                $persiapan = RundownTanggalFrekuensiPersiapan::create([
                                    'id_tgl_frekuensi' => $record->id,
                                    'id_original' => $current->id,
                                    'tanggal' => $current->tanggal,
                                    'keterangan' => $current->keterangan,
                                ]);

                                foreach ($current->rundownEvent as $event) {
                                    $idMateriPersiapan = $event->id_daftar_materi ? ($materiMap[$event->id_daftar_materi] ?? null) : null;

                                    RundownEventFrekuensiPersiapan::create([
                                        'id_tanggal_rundown_persiapan' => $persiapan->id,
                                        'jam_mulai' => $event->jam_mulai,
                                        'jam_selesai' => $event->jam_selesai,
                                        'id_daftar_materi_persiapan' => $idMateriPersiapan,
                                        'aktivitas' => $event->aktivitas,
                                        'PIC' => $event->PIC,
                                        'lokasi' => $event->lokasi,
                                    ]);
                                }
                            }
                        });

                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Rundown berhasil disinkronkan')
                            ->success()
                            ->send();
                    }),
            ])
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
                    ->searchable(),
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
                Action::make('validate_data')
                    ->label('Validasi Data')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn() => !$this->isReadOnly())
                    ->requiresConfirmation()
                    ->modalHeading('Validasi data rundown?')
                    ->modalDescription('Validasi data ini untuk menyelesaikan kegiatan di linimasa.')
                    ->action(function () {
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Data rundown berhasil divalidasi')
                            ->success()
                            ->send();
                    }),
                Action::make('cetak_rundown')
                    ->label('Cetak Rundown')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn() => route('cetak.rundown', $this->getOwnerRecord()->id))
                    ->openUrlInNewTab(),
                CreateAction::make()
                    ->label('Tambah rundown')
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
                DeleteAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
            ]);
    }

    protected function updateLinimasa(): void
    {
        $this->getOwnerRecord()->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar rundown')
            ->update([
                'aktual_selesai' => now(),
                'status' => 1,
            ]);

        $this->dispatch('linimasaUpdated');
    }
}
