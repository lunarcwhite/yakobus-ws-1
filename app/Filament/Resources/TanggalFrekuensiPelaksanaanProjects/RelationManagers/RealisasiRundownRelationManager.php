<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\DaftarMateriEventFrekuensiPersiapan;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Checkbox;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Grouping\Group;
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
        if ($user->hasRole('SUPER_ADMIN')) {
            return false;
        }

        if ($user->employee && $user->employee->id == $this->ownerRecord->id_employee) {
            return false;
        }

        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                DatePicker::make('rundownTanggalPersiapan.tanggal')
                    ->label('Tanggal')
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
                TextInputColumn::make('aktual_tanggal')
                    ->alignCenter()
                    ->label('Aktual Tanggal')
                    ->type('date')
                    ->getStateUsing(fn ($record) => $record->aktual_tanggal ?? $record->tanggal_rundown)
                    ->disabled(fn() => $this->isReadOnly())
                    ->afterStateUpdated(function () {
                        $this->updateLinimasa();
                    }),
                TextInputColumn::make('aktual_mulai')
                    ->alignCenter()
                    ->label('Aktual Mulai')
                    ->type('time')
                    ->disabled(fn() => $this->isReadOnly())
                    ->afterStateUpdated(function () {
                        $this->updateLinimasa();
                    }),
                TextInputColumn::make('aktual_selesai')
                    ->alignCenter()
                    ->label('Aktual Selesai')
                    ->type('time')
                    ->disabled(fn() => $this->isReadOnly())
                    ->afterStateUpdated(function () {
                        $this->updateLinimasa();
                    }),
                CheckboxColumn::make('materi_tersampaikan')
                    ->label('Materi Tersampaikan')
                    ->alignCenter()
                    ->disabled(fn() => $this->isReadOnly())
                    ->afterStateUpdated(function () {
                        $this->updateLinimasa();
                    }),
            ])
            ->groups([
                Group::make('tanggal_rundown')
                    ->label('Tanggal')
                    ->getTitleFromRecordUsing(fn($record) => \Carbon\Carbon::parse($record->tanggal_rundown)->format('l, d F Y') . ($record->keterangan_rundown ? " ({$record->keterangan_rundown})" : ""))
                    ->collapsible(),
            ])
            ->defaultGroup('tanggal_rundown')
            ->headerActions([])
            ->recordActions([
                EditAction::make()
                    ->label('Edit Realisasi')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->disabled(fn() => $this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
            ]);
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
