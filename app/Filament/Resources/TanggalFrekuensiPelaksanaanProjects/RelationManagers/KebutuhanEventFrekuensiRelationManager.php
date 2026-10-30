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
    protected static string $relationship = 'rincianKebutuhanEventPersiapan';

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
        return $ownerRecord->kebutuhanEventPersiapan()->exists()
            || $ownerRecord->kebutuhanEvent()->exists()
            || $ownerRecord->linimasaProgramKerja()
                ->where('kegiatan', 'Validasi daftar kebutuhan')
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
                Select::make('id_kebutuhan_event_persiapan')
                    ->label('Penyedia Kebutuhan')
                    ->options(function () {
                        return \App\Models\KebutuhanEventFrekuensiPersiapan::where('id_tgl_frekuensi', $this->getOwnerRecord()->id)
                            ->pluck('penyedia_kebutuhan', 'id');
                    })
                    ->required()
                    ->searchable()
                    ->preload()
                    ->createOptionModalHeading('Tambah Penyedia Kebutuhan')
                    ->createOptionForm([
                        TextInput::make('penyedia_kebutuhan')
                            ->label('Nama Penyedia')
                            ->required(),
                        DatePicker::make('tanggal_mulai_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->native(false),
                    ])
                    ->createOptionUsing(function (array $data) {
                        $data['id_tgl_frekuensi'] = $this->getOwnerRecord()->id;
                        return \App\Models\KebutuhanEventFrekuensiPersiapan::create($data)->id;
                    })
                    ->columnSpanFull(),
                TextInput::make('jumlah')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->label('Jumlah')
                    ->required(),
                TextInput::make('durasi')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->label('Durasi dibutuhkan (Hari)')
                    ->required(),
                Textarea::make('item_kebutuhan')
                    ->rows(4)
                    ->label('Kebutuhan')
                    ->placeholder('Contoh: ATK / Konsumsi')
                    ->required()
                    ->columnSpanFull(),
                Checkbox::make('status_kesiapan')
                    ->label('Siap')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('item_kebutuhan')
            ->modifyQueryUsing(fn(Builder $query) => $query
                ->select('rincian_kebutuhan_event_frekuensi_persiapans.*')
                ->selectRaw('kebutuhan_event_frekuensi_persiapans.penyedia_kebutuhan as nama_penyedia')
                ->selectRaw('kebutuhan_event_frekuensi_persiapans.tanggal_mulai_dibutuhkan as tanggal_kebutuhan')
            )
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
                TextColumn::make('item_kebutuhan')
                    ->label('Kebutuhan')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->alignCenter(),
                TextColumn::make('durasi')
                    ->label('Durasi (Hari)')
                    ->alignCenter(),
                CheckboxColumn::make('status_kesiapan')
                    ->label('Ceklis Kesiapan')
                    ->alignCenter()
                    ->disabled(fn() => $this->isReadOnly())
                    ->afterStateUpdated(function () {
                        $this->updateLinimasa();
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'item_kebutuhan',
                ],
            ))
            ->groups([
                Group::make('nama_penyedia')
                    ->label('Penyedia')
                    ->getTitleFromRecordUsing(fn($record) => $record->nama_penyedia . ($record->tanggal_kebutuhan ? " (Dibutuhkan: " . \Carbon\Carbon::parse($record->tanggal_kebutuhan)->format('d F Y') . ")" : ""))
                    ->collapsible(),
            ])
            ->defaultGroup('nama_penyedia')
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
