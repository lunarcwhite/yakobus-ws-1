<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Pages\Event\ListFrekuensiLpj;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\BiWeeklyDates;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiAnggaranRelationManager;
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

class ViewLpj extends ViewRecord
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
            'realisasi_anggaran' => RealisasiAnggaranRelationManager::class,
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
            Action::make('go_to_pelaksanaan')
                ->label('Pelaksanaan Event')
                ->color('success')
                ->icon('heroicon-m-arrow-left')
                ->url(fn(Model $record): string => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $record->id])),

            Action::make('submit_lpj')
                ->label('Submit LPJ Event')
                ->color('info')
                ->icon('heroicon-o-check-circle')
                ->disabled(function (Model $record) {
                    return $record->lpj_submitted_at !== null;
                })
                ->tooltip(function (Model $record) {
                    if ($record->lpj_submitted_at !== null) {
                        return 'LPJ event sudah disubmit.';
                    }

                    return 'Submit Laporan Pertanggungjawaban (LPJ) Event';
                })
                ->requiresConfirmation()
                ->action(function (Model $record) {
                    $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;
                    $tanggalSelesai = $record->tanggal_selesai;
                    $minTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->addDay() : null;
                    $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->addWeeks(2) : null;

                    $record->update([
                        'lpj_submitted_at' => now(),
                    ]);
                    $this->record->refresh();

                    \App\Models\LinimasaEventFrekuensi::updateOrCreate(
                        [
                            'id_tgl_frekuensi' => $record->id,
                            'kegiatan' => 'Submit LPJ Event',
                            'input_phase' => 'Reporting and Evaluation',
                        ],
                        [
                            'id_employee' => $employeeId,
                            'rencana_mulai' => $minTanggal,
                            'rencana_selesai' => $maxTanggal,
                            'output' => 'LPJ Event terupdate',
                            'status' => 1,
                            'aktual_selesai' => now(),
                            'slug' => "{$record->id}/lpj",
                        ]
                    );

                    Notification::make()
                        ->title('Berhasil!')
                        ->body('LPJ event berhasil disubmit.')
                        ->success()
                        ->send();

                    $this->dispatch('lpjSubmitted');
                }),

            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(fn(Model $record): string => ListFrekuensiLpj::getUrl(['record' => $record->id_tanggal_pelaksanaan_kegiatan]))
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
                                TextEntry::make('pelaksanaan_submitted_at')
                                    ->label('Pelaksanaan disubmit pada')
                                    ->dateTime('d F Y H:i')
                                    ->placeholder('Belum disubmit')
                                    ->color('success')
                                    ->weight('bold')
                                    ->visible(fn($record) => $record->pelaksanaan_submitted_at !== null),
                                TextEntry::make('lpj_submitted_at')
                                    ->label('LPJ disubmit pada')
                                    ->dateTime('d F Y H:i')
                                    ->placeholder('Belum disubmit')
                                    ->color('success')
                                    ->weight('bold')
                                    ->visible(fn($record) => $record->lpj_submitted_at !== null),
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
                        Grid::make(3)
                            ->schema([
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
