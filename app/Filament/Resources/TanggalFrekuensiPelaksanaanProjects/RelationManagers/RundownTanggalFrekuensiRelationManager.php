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
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;

class RundownTanggalFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'rundownPersiapan';

    protected static ?string $title = 'Rundown Event';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $linimasa = $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar rundown')
            ->first();
        $isValidated = $linimasa?->status === 1;

        $hasPlanningData = $ownerRecord->rundownTanggal()->exists();

        return Tab::make('Rundown Event')
            ->badge($hasPlanningData ? '✓' : '✗')
            ->badgeColor($hasPlanningData ? 'success' : 'gray')
            ->badgeTooltip($isValidated 
                ? 'Data sudah divalidasi' 
                : ($hasPlanningData ? 'Data diisi di fase Planning (Belum divalidasi)' : 'Belum ada data di fase Planning (Belum divalidasi)'))
            ->icon($isValidated ? 'heroicon-o-check-badge' : 'heroicon-o-clock');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar rundown')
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
            ->where('kegiatan', 'Validasi daftar rundown')
            ->first();

        return $linimasa?->status === 1;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->native(false)
                    ->columnSpanFull()
                    ->required(),
                Textarea::make('keterangan')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('rundownEventPersiapan')
                    ->relationship('rundownEventPersiapan')
                    ->collapsible()
                    ->collapsed()
                    ->itemLabel(function (array $state): string {
                        $aktivitas = $state['aktivitas'] ?? null;

                        return $aktivitas ?? '';
                    })
                    ->schema([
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
                            ->required(),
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
                                                    ->preload(),
                                            ])
                                            ->action(function (array $data, Set $set) {
                                                $employee = Employee::find($data['id_employee']);
                                                if ($employee) {
                                                    $set('PIC', $employee->nama);
                                                }
                                            })
                                    ),
                            ]),
                        TextInput::make('lokasi'),
                    ])
                    ->columnSpanFull()
                    ->addActionLabel('Tambah Aktivitas'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('tanggal')
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data rundown')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->action(function () {
                        $record = $this->getOwnerRecord();

                        DB::transaction(function () use ($record) {
                            $currentRundowns = $record->rundownTanggal()->with('rundownEvent')->get();

                            foreach ($currentRundowns as $current) {
                                $persiapan = RundownTanggalFrekuensiPersiapan::create([
                                    'id_tgl_frekuensi' => $record->id,
                                    'id_original' => $current->id,
                                    'tanggal' => $current->tanggal,
                                    'keterangan' => $current->keterangan,
                                ]);

                                foreach ($current->rundownEvent as $event) {
                                    $idMateriPersiapan = null;
                                    if ($event->id_daftar_materi) {
                                        $idMateriPersiapan = DaftarMateriEventFrekuensiPersiapan::where('id_original', $event->id_daftar_materi)
                                            ->where('id_tgl_frekuensi', $record->id)
                                            ->first()?->id;
                                    }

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
                // 1. Baris Atas (Informasi Parent - Data Hari/Tanggal)
                Split::make([
                    TextColumn::make('tanggal')
                        ->label('Tanggal')
                        ->date('l, d F Y') // Format ramah: Senin, 15 April 2026
                        ->weight('bold')
                        ->icon('heroicon-o-calendar-days'),

                    TextColumn::make('keterangan')
                        ->label('Keterangan')
                        ->placeholder('Tanpa keterangan')
                        ->color('gray')
                ]), // Memberi sedikit spasi di sekitar header parent

                // 2. Panel Bawah yang Bisa Dilipat (Tampilan Looping Child View)
                Panel::make([
                    Stack::make([
                        ViewColumn::make('rundown_detail')
                            // Merujuk ke file view yang baru kita buat
                            ->view('filament.tables.looping-rundown-events')
                    ])
                ])
                    ->collapsible() // Panel bisa dilipat
                    ->collapsed(false), // Terbuka secara default agar langsung terlihat
            ])
            ->contentGrid([
                'md' => 1, // Memastikan tampilannya 1 baris penuh per record
            ])
            ->headerActions([
                Action::make('validate_data')
                    ->label('Validasi Data')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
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
                    ->after(fn() => $this->updateLinimasa()),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(fn() => $this->updateLinimasa()),
                DeleteAction::make()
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
