<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Pages\PICEvent\ListFrekuensiPersiapan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\BiWeeklyDates;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\PanitiaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarMateriEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarSDMEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KebutuhanEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RundownTanggalFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RincianPesertaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Filament\Notifications\Notification;
use Filament\Forms\Components\TextInput;

class ViewPersiapan extends ViewRecord
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    // public ?string $activeRelationManager = null;

    // public function mount(int | string $record): void
    // {
    //     // 1. Jalankan mount bawaan untuk mengisi $this->record
    //     parent::mount($record);

    //     // 2. Jalankan logika penentuan tab aktif
    //     $this->aktifRelation();
    // }

    // public function aktifRelation(): void
    // {
    //     if (! $this->record->linimasaProgramKerja()->exists()) {
    //         $this->activeRelationManager = 'linimasa';
    //     } else {
    //         $this->activeRelationManager = null; // Default Filament
    //     }
    // }

    protected $listeners = [
        'linimasaUpdated' => 'refreshData',
    ];

    public function refreshData()
    {
        $this->record->refresh();
    }

    public function getAllRelationManagers(): array
    {
        return [
            'linimasa' => LinimasaEventFrekuensiRelationManager::class,
            'peserta' => RincianPesertaEventFrekuensiRelationManager::class,
            'panitia' => PanitiaEventFrekuensiRelationManager::class,
            'materi' => DaftarMateriEventFrekuensiRelationManager::class,
            'sdm' => DaftarSDMEventFrekuensiRelationManager::class,
            'kebutuhan' => KebutuhanEventFrekuensiRelationManager::class,
            'rundown' => RundownTanggalFrekuensiRelationManager::class,
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Data Event';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            // Action::make('submit_persiapan')
            //     ->label('Submit Persiapan Event')
            //     ->color('success')
            //     ->icon('heroicon-o-check-circle')
            //     ->button()
            //     ->requiresConfirmation()
            //     ->modalHeading('Submit Persiapan Event?')
            //     ->modalDescription('Pastikan semua tugas persiapan telah selesai divalidasi. Setelah disubmit, persiapan dianggap selesai.')
            //     ->disabled(fn(Model $record) => $record->getSubmitBlockReason() !== null)
            //     ->tooltip(fn(Model $record) => $record->getSubmitBlockReason() ?? 'Semua tugas persiapan selesai. Klik untuk mensubmit.')
            //     ->action(function (Model $record) {
            //         $record->update([
            //             'submitted_at' => now(),
            //         ]);

            //         Notification::make()
            //             ->title('Persiapan event berhasil disubmit')
            //             ->success()
            //             ->send();
            //     })
            //     ->visible(fn(Model $record) => $record->submitted_at === null),

            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(fn(Model $record): string => ListFrekuensiPersiapan::getUrl(['record' => $record->id_tanggal_pelaksanaan_kegiatan]))
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Event')
                    ->heading(fn($record) => $record->tanggalPelaksanaanKegiatan->nama_kegiatan)
                    ->collapsible()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('id')->hidden(),
                                TextEntry::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                                    ->belowContent(function ($record) {
                                        return $record->nama_sub_kegiatan ?? null;
                                    })
                                    ->label('Event'),
                                TextEntry::make('employee.nama')
                                    ->placeholder('Tidak diset')
                                    ->label('PIC Event'),
                                TextEntry::make('lokasi_kegiatan')
                                    ->placeholder('Tidak diset')
                                    ->label('Lokasi event')
                                    ->hintAction(
                                        Action::make('edit_lokasi')
                                            ->icon('heroicon-m-pencil-square')
                                            ->schema([
                                                TextInput::make('lokasi_kegiatan')
                                                    ->required()
                                                    ->placeholder('Lokasi event'),
                                            ])
                                            ->action(function (Model $record, array $data): void {
                                                $record->update($data);

                                                Notification::make()
                                                    ->title('Lokasi kegiatan berhasil diupdate')
                                                    ->success()
                                                    ->send();
                                            })
                                            ->visible(fn($record) => auth()->user()->employee?->id === $record->id_employee)
                                    ),
                                TextEntry::make('tanggalPelaksanaanKegiatan.frekuensi')
                                    ->label('Frekuensi pelaksanaan event')
                                    ->belowContent(function ($state, $record) {
                                        $idEvent = $record->id_tanggal_pelaksanaan_kegiatan;
                                        if ($state?->value == 4) {
                                            $biWeeklyDate = BiWeeklyDates::where('id_tgl_event', $idEvent)->first();
                                            if ($biWeeklyDate) {
                                                return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                            }
                                        }
                                        return null;
                                    }),
                                TextEntry::make('submitted_at')
                                    ->label('Perencanaan disubmit pada')
                                    ->dateTime('d F Y H:i')
                                    ->placeholder('Belum disubmit')
                                    ->color('success')
                                    ->weight('bold')
                                    ->visible(fn($record) => $record->submitted_at !== null),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('tanggalPelaksanaanKegiatan.pelaksanaan_termasuk_hari_weekend')
                                    ->hiddenLabel()
                                    ->formatStateUsing(fn() => 'Pelaksanaan event termasuk di hari weekend')
                                    ->visible(fn($state) => $state === 1)
                                    ->color('info')
                                    ->icon('heroicon-o-check-circle'),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('tanggal_mulai')
                                    ->label('Event start date')
                                    ->date('d F Y'),
                                TextEntry::make('tanggal_selesai')
                                    ->label('Event end date')
                                    ->date('d F Y'),
                                TextEntry::make('jam_mulai')
                                    ->label('Jam mulai event'),
                                TextEntry::make('jam_selesai')
                                    ->label('Jam selesai event'),
                            ]),
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan.kegiatanOutputKunci')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Output kunci'),
                            ])
                            ->schema([
                                TextEntry::make('outputOutcome.output_kunci')->label('Output kunci'),
                            ]),
                        RepeatableEntry::make('sasaranPeserta')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Peserta event'),
                                TableColumn::make('Jumlah peserta'),
                            ])
                            ->schema([
                                TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                                TextEntry::make('jumlah_peserta')->label('Jumlah peserta'),
                            ])
                            ->placeholder('Event tidak memiliki peserta'),
                    ])
                    ->columnSpanFull(),
                Section::make('Tujuan event')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan.programKerja.outcome')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Outcome'),
                            ])
                            ->schema([
                                TextEntry::make('outcome')->label('Outcome project'),
                            ])
                            ->placeholder('Project tidak memiliki outcome'),
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan.tujuanEvent')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Target')
                                    ->width('50px'),
                                TableColumn::make('Tujuan event'),
                            ])
                            ->schema([
                                TextEntry::make('target')
                                    ->placeholder('-'),
                                TextEntry::make('tujuan_event')
                                    ->hiddenLabel(),
                            ]),
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan.karakterSpiritualEvent')
                            ->hiddenLabel()
                            ->visible(function ($record) {
                                return $record->tanggalPelaksanaanKegiatan->karakterSpiritualEvent()->exists();
                            })
                            ->table([
                                TableColumn::make('Karakter yang dituju'),
                            ])
                            ->schema([
                                TextEntry::make('tujuanKarakterSpiritual.tujuan')
                                    ->hiddenLabel(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
