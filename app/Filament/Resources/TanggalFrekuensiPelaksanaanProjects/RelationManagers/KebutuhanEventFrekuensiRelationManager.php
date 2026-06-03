<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\KebutuhanEventFrekuensiPersiapan;
use App\Models\RincianKebutuhanEventFrekuensiPersiapan;
use App\Models\Organization;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Forms\Components\Checkbox;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Grouping\Group;
use Illuminate\Database\Eloquent\Builder;
use Filament\Schemas\Components\Tabs\Tab;

class KebutuhanEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'kebutuhanEventPersiapan';

    protected static ?string $title = 'Daftar Kebutuhan';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $linimasa = $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar kebutuhan')
            ->first();
        $isValidated = $linimasa?->status === 1;

        $hasPlanningData = $ownerRecord->kebutuhanEvent()->exists();

        return Tab::make('Daftar Kebutuhan')
            ->badge($hasPlanningData ? '✓' : 'i')
            ->badgeColor($hasPlanningData ? 'success' : 'gray')
            ->badgeTooltip($isValidated
                ? 'Data sudah divalidasi'
                : ($hasPlanningData ? 'Data diisi di fase Planning (Belum divalidasi)' : 'Belum ada data di fase Planning (Belum divalidasi)'))
            ->icon($isValidated ? 'heroicon-o-check-badge' : 'heroicon-o-shopping-bag');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar kebutuhan')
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
            ->where('kegiatan', 'Validasi daftar kebutuhan')
            ->first();

        return $linimasa?->status === 1;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Grid::make()
                    ->schema([
                        TextInput::make('penyedia_kebutuhan')
                            ->label('Nama Penyedia')
                            ->required()
                            ->suffixAction(
                                Action::make('pickOrganization')
                                    ->icon('heroicon-o-building-office-2')
                                    ->modalHeading('Pilih Unit Organisasi')
                                    ->modalSubmitActionLabel('Gunakan')
                                    ->modalWidth('lg')
                                    ->schema([
                                        Select::make('id_unit')
                                            ->label('Unit')
                                            ->options(Organization::yangPerluDitampilkan()->pluck('nama_organization', 'id')->toArray())
                                            ->searchable()
                                            ->preload(),
                                    ])
                                    ->action(function (array $data, Set $set) {
                                        $unit = Organization::find($data['id_unit']);
                                        if ($unit) {
                                            $set('penyedia_kebutuhan', $unit->nama_organization);
                                        }
                                    })
                            ),
                        DatePicker::make('tanggal_mulai_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->native(false),
                    ])
                    ->columnSpanFull(),
                Repeater::make('rincianKebutuhanEventPersiapan')
                    ->relationship('rincianKebutuhanEventPersiapan')
                    ->table([
                        TableColumn::make('Jumlah')
                            ->width('100px'),
                        TableColumn::make('Kebutuhan'),
                        TableColumn::make('Durasi dibutuhkan (Hari)')
                            ->wrapHeader()
                            ->width('50px'),
                        TableColumn::make('Status kesiapan')
                            ->alignCenter()
                            ->wrapHeader()
                            ->width('50px')
                    ])
                    ->schema([
                        TextInput::make('jumlah')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->label('Jumlah')
                            ->required(),

                        Textarea::make('item_kebutuhan')
                            ->rows(4)
                            ->label('Kebutuhan')
                            ->placeholder('Contoh: ATK / Konsumsi')
                            ->required(),
                        TextInput::make('durasi')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->label('Durasi dibutuhkan (Hari)')
                            ->required(),
                        Checkbox::make('status_kesiapan')

                    ])
                    ->columnSpanFull()
                    ->addActionLabel('Tambah Item'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data kebutuhan')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->action(function () {
                        $record = $this->getOwnerRecord();

                        DB::transaction(function () use ($record) {
                            $currentKebutuhans = $record->kebutuhanEvent()->with('rincianKebutuhanEvent')->get();

                            foreach ($currentKebutuhans as $current) {
                                $persiapan = KebutuhanEventFrekuensiPersiapan::create([
                                    'id_tgl_frekuensi' => $record->id,
                                    'id_original' => $current->id,
                                    'penyedia_kebutuhan' => $current->penyedia_kebutuhan,
                                    'tanggal_mulai_dibutuhkan' => $current->tanggal_mulai_dibutuhkan,
                                ]);

                                foreach ($current->rincianKebutuhanEvent as $rincian) {
                                    RincianKebutuhanEventFrekuensiPersiapan::create([
                                        'id_kebutuhan_event_persiapan' => $persiapan->id,
                                        'item_kebutuhan' => $rincian->item_kebutuhan,
                                        'jumlah' => $rincian->jumlah,
                                        'durasi' => $rincian->durasi,
                                    ]);
                                }
                            }
                        });

                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Kebutuhan berhasil disinkronkan')
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                // 1. Baris Atas (Data Parent)
                Split::make([
                    TextColumn::make('penyedia_kebutuhan')
                        ->weight('bold')
                        ->icon('heroicon-o-building-office-2'),

                    TextColumn::make('tanggal_mulai_dibutuhkan')
                        ->date('d F Y')
                        ->badge()
                        ->color('success'),
                ]),

                // 2. Baris Bawah (Data Child)
                Panel::make([
                    Stack::make([
                        ViewColumn::make('rincian')
                            ->view('filament.tables.looping-rincian')
                    ])
                ])
                    ->collapsible()
                    ->collapsed(false), // Terbuka secara default agar langsung terlihat
            ])
            // ->contentGrid([
            //     'md' => 1, // Memastikan tampilannya 1 baris penuh per record
            // ])
            ->headerActions([
                Action::make('validate_data')
                    ->label('Validasi Data')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi data kebutuhan?')
                    ->modalDescription('Validasi data ini untuk menyelesaikan kegiatan di linimasa.')
                    ->action(function () {
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Data kebutuhan berhasil divalidasi')
                            ->success()
                            ->send();
                    }),
                Action::make('cetak_kebutuhan')
                    ->label('Cetak Kebutuhan')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn() => route('cetak.kebutuhan', $this->getOwnerRecord()->id))
                    ->openUrlInNewTab(),
                CreateAction::make()
                    ->label('Tambah kebutuhan')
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
            ->where('kegiatan', 'Validasi daftar kebutuhan')
            ->update([
                'aktual_selesai' => now(),
                'status' => 1,
            ]);

        $this->dispatch('linimasaUpdated');
    }
}
