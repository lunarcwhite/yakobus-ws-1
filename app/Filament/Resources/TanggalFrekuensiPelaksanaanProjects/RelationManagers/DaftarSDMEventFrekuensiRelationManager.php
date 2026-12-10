<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\DaftarSDMEventFrekuensi;
use App\Models\DaftarSDMEventFrekuensiPersiapan;
use App\Models\AktorSdmEventFrekuensiPersiapan;
use App\Models\Employee;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;

class DaftarSDMEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'daftarSdmPersiapan';

    protected static ?string $title = 'Daftar SDM Bukan Panitia';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $linimasa = $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar SDM non panitia')
            ->first();
        $isValidated = $linimasa?->status === 1;

        $hasPlanningData = $ownerRecord->daftarSdmNonPanitia()->exists();

        return Tab::make('Daftar SDM Bukan Panitia')
            ->badge($hasPlanningData ? '✓' : 'i')
            ->badgeColor($hasPlanningData ? 'success' : 'gray')
            ->badgeTooltip($isValidated
                ? 'Data sudah divalidasi'
                : ($hasPlanningData ? 'Data diisi di fase Planning (Belum divalidasi)' : 'Belum ada data di fase Planning (Belum divalidasi)'))
            ->icon($isValidated ? 'heroicon-o-check-badge' : 'heroicon-o-users');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->daftarSdmPersiapan()->exists()
            || $ownerRecord->daftarSdmNonPanitia()->exists()
            || $ownerRecord->linimasaProgramKerja()
                ->where('kegiatan', 'Validasi daftar SDM non panitia')
                ->exists();
    }

    public function isReadOnly(): bool
    {
        if (auth()->user()?->employee?->id == $this->ownerRecord->id_employee || auth()->user()?->hasRole('SUPER_ADMIN')) {
            return false;
        }

        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Group::make()
                    ->schema([
                        TextInput::make('peran')
                            ->label('Peran SDM')
                            ->live(true)
                            ->required(),
                        Repeater::make('aktorSdmPersiapan')
                            ->relationship('aktorSdmPersiapan')
                            ->reorderable(false)
                            ->hiddenLabel()
                            ->label('Aktor')
                            ->addActionLabel('Tambah aktor')
                            ->table([
                                TableColumn::make('Nama aktor'),
                            ])
                            ->schema([
                                TextInput::make('nama')
                                    ->label('Nama aktor')
                                    ->suffixAction(
                                        Action::make('pickEmployee')
                                            ->icon('heroicon-o-users')
                                            ->tooltip('Pilih guru')
                                            ->modalHeading('Pilih aktor')
                                            ->modalSubmitActionLabel('Pilih')
                                            ->modalWidth('lg')
                                            ->schema([
                                                Select::make('id_employee')
                                                    ->label('Pilih aktor')
                                                    ->options(
                                                        Employee::pluck('nama', 'id')
                                                            ->toArray()
                                                    )
                                                    ->preload()
                                                    ->searchable()
                                                    ->required(),
                                            ])
                                            ->action(function (array $data, Set $set) {
                                                $employee = Employee::find($data['id_employee']);
                                                if ($employee) {
                                                    $set('nama', $employee->nama);
                                                }
                                            })
                                    ),
                            ]),
                        Textarea::make('tugas')
                            ->label('Deskripsi Tugas')
                            ->rows(5), // UX: Kurangi baris agar sejajar dengan tinggi repeater di sebelahnya
                    ])->columnSpanFull(),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('peran')
            ->modifyQueryUsing(fn(Builder $query) => $query->with('aktorSdmPersiapan'))
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data SDM')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->action(function () {
                        $record = $this->getOwnerRecord();

                        DB::transaction(function () use ($record) {

                            //Copy current data
                            $currentSdms = $record->daftarSdmNonPanitia()->with('aktorSdmBukanPanitia')->get();

                            foreach ($currentSdms as $current) {
                                $persiapan = DaftarSDMEventFrekuensiPersiapan::create([
                                    'id_tgl_frekuensi' => $record->id,
                                    'id_original' => $current->id,
                                    'peran' => $current->peran,
                                    'tugas' => $current->tugas,
                                ]);

                                foreach ($current->aktorSdmBukanPanitia as $aktor) {
                                    AktorSdmEventFrekuensiPersiapan::create([
                                        'id_daftar_sdm_frekuensi_persiapan' => $persiapan->id,
                                        'nama' => $aktor->nama,
                                        'sumber' => $aktor->sumber,
                                    ]);
                                }
                            }
                        });

                        $this->updateLinimasa();

                        Notification::make()
                            ->title('SDM berhasil disinkronkan')
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                TextColumn::make('peran')
                    ->label('Peran')
                    ->sortable(),
                TextColumn::make('aktorSdmPersiapan.nama')
                    ->label('Aktor')
                    ->listWithLineBreaks()
                    ->bulleted(),
                TextColumn::make('tugas')
                    ->multiLineFormat()
                    ->label('Tugas')
                    ->placeholder('-'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'peran',
                    'aktorSdmPersiapan.nama',
                    'tugas',
                ],
            ))
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('validate_data')
                    ->label('Validasi Data')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi data SDM?')
                    ->modalDescription('Validasi data ini untuk menyelesaikan kegiatan di linimasa.')
                    ->action(function () {
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Data SDM berhasil divalidasi')
                            ->success()
                            ->send();
                    }),
                Action::make('cetak_sdm')
                    ->label('Cetak Daftar SDM')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->modalHeading('Opsi Cetak Daftar SDM')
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
                        $url = route('cetak.sdm', [
                            'id' => $this->getOwnerRecord()->id,
                            'format_kehadiran' => $data['format_kehadiran'] ?? 'none',
                        ]);

                        $this->js("window.open('{$url}', '_blank')");
                    }),
                CreateAction::make()
                    ->label('Tambah SDM')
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
            ->where('kegiatan', 'Validasi daftar SDM non panitia')
            ->update([
                'aktual_selesai' => now(),
                'status' => 1,
            ]);

        $this->dispatch('linimasaUpdated');
    }
}
