<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Pages\Event\ListFrekuensiPelaksanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\BiWeeklyDates;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\OutputKunciFrekuensiKegiatanRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\TujuanEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranPesertaRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranPanitiaRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranSdmRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiRundownRelationManager;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Filament\Notifications\Notification;
use Filament\Forms\Components\TextInput;

class ViewPelaksanaan extends ViewRecord
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    protected $listeners = [
        'linimasaUpdated' => 'refreshData',
    ];

    public function refreshData()
    {
        $this->record->refresh();
        $this->record->load('linimasaProgramKerja');
    }

    public function getAllRelationManagers(): array
    {
        return [
            'linimasa' => LinimasaEventFrekuensiRelationManager::class,
            'output_kunci' => OutputKunciFrekuensiKegiatanRelationManager::class,
            'tujuan_event' => TujuanEventFrekuensiRelationManager::class,
            'kehadiran_peserta' => KehadiranPesertaRelationManager::class,
            'kehadiran_panitia' => KehadiranPanitiaRelationManager::class,
            'kehadiran_sdm' => KehadiranSdmRelationManager::class,
            'realisasi_rundown' => RealisasiRundownRelationManager::class,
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
            Action::make('go_to_persiapan')
                ->label('Persiapan Event')
                ->color('success')
                ->icon('heroicon-m-arrow-left')
                ->url(fn(Model $record): string => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-persiapan', ['record' => $record->id])),

            Action::make('submit_pelaksanaan')
                ->label('Submit Pelaksanaan Event')
                ->color('info')
                ->icon('heroicon-o-check-circle')
                ->visible(fn() => ! auth()->user()?->hasRole('PENGURUS_YAYASAN'))
                ->disabled(function (Model $record) {
                    if ($record->pelaksanaan_submitted_at !== null) {
                        return true;
                    }

                    $tasks = $record->linimasaProgramKerja()
                        ->where('input_phase', 'Implementation and Monitoring')
                        ->get();

                    if ($tasks->isEmpty()) {
                        return true;
                    }

                    return $tasks->contains(fn($task) => $task->status != 1 || $task->aktual_selesai === null);
                })
                ->tooltip(function (Model $record) {
                    if ($record->pelaksanaan_submitted_at !== null) {
                        return 'Pelaksanaan event sudah disubmit.';
                    }

                    $unfinishedCount = $record->linimasaProgramKerja()
                        ->where('input_phase', 'Implementation and Monitoring')
                        ->where(function ($query) {
                            $query->where('status', '!=', 1)
                                ->orWhereNull('aktual_selesai');
                        })
                        ->count();

                    if ($unfinishedCount > 0) {
                        return "Masih ada {$unfinishedCount} tugas pelaksanaan yang belum selesai.";
                    }

                    return "Submit pelaksanaan event";
                })
                ->requiresConfirmation()
                ->action(function (Model $record) {
                    if (auth()->user()?->hasRole('PENGURUS_YAYASAN')) {
                        return;
                    }

                    $record->update([
                        'pelaksanaan_submitted_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Berhasil!')
                        ->body('Pelaksanaan event berhasil disubmit.')
                        ->success()
                        ->send();
                }),

            Action::make('go_to_lpj')
                ->label(fn(Model $record) => $record->pelaksanaan_submitted_at !== null ? 'LPJ Event' : 'LPJ Event (Cicil)')
                ->color(fn(Model $record) => $record->pelaksanaan_submitted_at !== null ? 'success' : 'warning')
                ->icon('heroicon-m-arrow-right')
                ->url(fn(Model $record): string => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id]))
                ->tooltip(fn(Model $record) => $record->pelaksanaan_submitted_at !== null
                    ? 'Buka halaman LPJ event'
                    : 'Anda bisa mencicil input realisasi budget di halaman LPJ. Submit LPJ hanya bisa dilakukan setelah pelaksanaan event disubmit.'),

            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(fn(Model $record): string => ListFrekuensiPelaksanaan::getUrl(['record' => $record->id_tanggal_pelaksanaan_kegiatan]))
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
                                            ->visible(fn() => ! auth()->user()?->hasRole('PENGURUS_YAYASAN'))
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
                                TextEntry::make('pelaksanaan_submitted_at')
                                    ->label('Pelaksanaan disubmit pada')
                                    ->dateTime('d F Y H:i')
                                    ->placeholder('Belum disubmit')
                                    ->color('success')
                                    ->weight('bold')
                                    ->visible(fn($record) => $record->pelaksanaan_submitted_at !== null),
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
                        RepeatableEntry::make('outputKunciFrekuensiKegiatan')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Output kunci'),
                                TableColumn::make('Target'),
                                TableColumn::make('Aktual'),
                            ])
                            ->schema([
                                TextEntry::make('output_kunci')->label('Output kunci'),
                                TextEntry::make('target')->label('Target'),
                                TextEntry::make('aktual')->label('Aktual')->placeholder('-'),
                            ]),
                        RepeatableEntry::make('sasaranPeserta')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Peserta event'),
                                TableColumn::make('Target peserta'),
                                TableColumn::make('Realisasi peserta'),
                            ])
                            ->schema([
                                TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                                TextEntry::make('jumlah_peserta')->label('Target peserta')->formatStateUsing(fn($state) => $state !== null ? "{$state} Peserta" : '-'),
                                TextEntry::make('realisasi_peserta')->label('Realisasi peserta')->placeholder('Belum diisi')->formatStateUsing(fn($state) => $state !== null ? "{$state} Peserta" : '-'),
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
                        RepeatableEntry::make('tujuanEventFrekuensi')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Target')
                                    ->width('50px'),
                                TableColumn::make('Tujuan event'),
                                TableColumn::make('Aktual'),
                            ])
                            ->schema([
                                TextEntry::make('target')
                                    ->placeholder('-'),
                                TextEntry::make('tujuan_event')
                                    ->hiddenLabel(),
                                TextEntry::make('aktual')
                                    ->placeholder('-'),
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
                Section::make('Rekap Pelaksanaan')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                ViewEntry::make('rekap_peserta')
                                    ->label('')
                                    ->view('filament.components.kehadiran-rekap')
                                    ->columnSpan(1),
                                ViewEntry::make('rekap_panitia')
                                    ->label('')
                                    ->view('filament.components.kehadiran-panitia-rekap')
                                    ->columnSpan(1),
                                ViewEntry::make('rekap_sdm')
                                    ->label('')
                                    ->view('filament.components.kehadiran-sdm-rekap')
                                    ->columnSpan(1),
                                ViewEntry::make('rekap_rundown')
                                    ->label('')
                                    ->view('filament.components.realisasi-rundown-rekap')
                                    ->columnSpan(1),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
