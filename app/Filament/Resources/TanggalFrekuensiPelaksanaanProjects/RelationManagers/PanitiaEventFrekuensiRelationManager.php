<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\PanitiaEventFrekuensi;
use App\Models\PanitiaEventFrekuensiPersiapan;
use App\Models\AktorPanitiaFrekuensiPersiapan;
use App\Models\Employee;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;

class PanitiaEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'panitiaEventPersiapan';

    protected static ?string $title = 'Susunan Panitia';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $linimasa = $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar panitia')
            ->first();
        $isValidated = $linimasa?->status === 1;

        $hasPlanningData = $ownerRecord->panitiaEvent()->exists();

        return Tab::make('Susunan Panitia')
            ->badge($hasPlanningData ? '✓' : 'i')
            ->badgeColor($hasPlanningData ? 'success' : 'gray')
            ->badgeTooltip($isValidated
                ? 'Data sudah divalidasi'
                : ($hasPlanningData ? 'Data diisi di fase Planning (Belum divalidasi)' : 'Belum ada data di fase Planning (Belum divalidasi)'))
            ->icon($isValidated ? 'heroicon-o-check-badge' : 'heroicon-o-identification');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->panitiaEventPersiapan()->exists()
            || $ownerRecord->panitiaEvent()->exists()
            || $ownerRecord->linimasaProgramKerja()
                ->where('kegiatan', 'Validasi daftar panitia')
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
            ->components([
                Select::make('id_peran_panitia')
                    ->label('Peran panitia')
                    ->relationship('peranPanitia', 'peran_panitia')
                    ->preload()
                    ->searchable()
                    ->createOptionModalHeading('Tambah peran baru')
                    ->createOptionForm([
                        TextInput::make('peran_panitia')
                            ->label('Peran panitia')
                            ->required(),
                    ])
                    ->live(onBlur: true)
                    ->required()
                    ->columnSpanFull(),
                Repeater::make('aktorPanitiaPersiapan')
                    ->relationship('aktorPanitiaPersiapan')
                    ->label('Anggota / Aktor')
                    ->addActionLabel('Tambah Anggota')
                    ->itemLabel(function (array $state): string {
                        if (! empty($state['id_employee'])) {
                            return Employee::find($state['id_employee'])?->nama ?? 'Nama anggota';
                        }
                        return 'Nama anggota';
                    })
                    ->defaultItems(1) // UX: Otomatis sediakan 1 form kosong
                    ->table([
                        TableColumn::make('Nama anggota')
                    ])
                    ->schema([
                        Select::make('id_employee')
                            ->hiddenLabel() // UX: Sembunyikan label karena sudah diwakili label Repeater
                            ->placeholder('Pilih anggota tim...')
                            ->required()
                            ->searchable()
                            ->relationship('employee', 'nama')
                            ->preload(),
                    ])
                    ->columnSpanFull(),
                Textarea::make('tugas')
                    ->label('Deskripsi Tugas')
                    ->rows(5)
                    ->columnSpanFull(), // UX: Kurangi baris agar sejajar dengan tinggi repeater di sebelahnya
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data panitia')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->action(function (): void {
                        $record = $this->getOwnerRecord();

                        DB::transaction(function () use ($record) {

                            // Copy current data
                            $currentPanitias = $record->panitiaEvent()->with('aktorPanitiaProgramKerja')->get();

                            foreach ($currentPanitias as $current) {
                                $persiapan = PanitiaEventFrekuensiPersiapan::create([
                                    'id_tgl_frekuensi' => $record->id,
                                    'id_original' => $current->id,
                                    'id_peran_panitia' => $current->id_peran_panitia,
                                    'tugas' => $current->tugas,
                                ]);

                                foreach ($current->aktorPanitiaProgramKerja as $aktor) {
                                    AktorPanitiaFrekuensiPersiapan::create([
                                        'id_panitia_frekuensi_persiapan' => $persiapan->id,
                                        'id_employee' => $aktor->id_employee,
                                        'sumber' => $aktor->sumber,
                                    ]);
                                }
                            }
                        });

                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Berhasil disinkronkan')
                            ->success()
                            ->send();
                    }),
            ])
            ->recordTitleAttribute('tugas')
            ->modifyQueryUsing(fn(Builder $query) => $query->with([
                'peranPanitia',
                'aktorPanitiaPersiapan.employee',
            ]))
            ->columns([
                TextColumn::make('peranPanitia.peran_panitia')
                    ->label('Peran')
                    ->sortable(),
                TextColumn::make('aktorPanitiaPersiapan.employee.nama')
                    ->label('Anggota')
                    ->listWithLineBreaks()
                    ->bulleted(),
                TextColumn::make('tugas')
                    ->multiLineFormat()
                    ->label('Tugas'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'peranPanitia.peran_panitia',
                    'aktorPanitiaPersiapan.employee.nama',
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
                    ->modalHeading('Validasi data panitia?')
                    ->modalDescription('Validasi data ini untuk menyelesaikan kegiatan di linimasa.')
                    ->action(function () {
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Data panitia berhasil divalidasi')
                            ->success()
                            ->send();
                    }),
                Action::make('cetak_panitia')
                    ->label('Cetak Susunan Panitia')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->modalHeading('Opsi Cetak Susunan Panitia')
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
                        $url = route('cetak.panitia', [
                            'id' => $this->getOwnerRecord()->id,
                            'format_kehadiran' => $data['format_kehadiran'] ?? 'none',
                        ]);

                        $this->js("window.open('{$url}', '_blank')");
                    }),
                CreateAction::make()
                    ->label('Tambah panitia')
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
            ->where('kegiatan', 'Validasi daftar panitia')
            ->update([
                'aktual_selesai' => now(),
                'status' => 1,
            ]);

        $this->dispatch('linimasaUpdated');
    }
}
