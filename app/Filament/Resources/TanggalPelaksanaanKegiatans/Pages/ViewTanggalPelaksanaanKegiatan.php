<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Components\ProgramKerjaTabs;
use App\Filament\Helpers\AnggaranLinkHelper;
use App\Filament\Helpers\DisplayBudgetWithJustifyContentHelper;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\BiWeeklyDates;
use App\Models\DaftarKebutuhan;
use App\Models\DaftarMateri;
use App\Models\FaseProgramKerja;
use App\Models\LinimasaProgramKerja;
use App\Models\OutputOutcome;
use App\Models\PanitiaProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\BudgetItemCounter;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class ViewTanggalPelaksanaanKegiatan extends ViewRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idEvent = $record->id;

        $result = BudgetItemCounter::countByEvent($idEvent);

        $record->budgetGroupedTanggalPelaksanaanKegiatan = $result['tanggalPelaksanaanGrouped'];
        $record->total_budget = $result['total_budget'];

        $resultDesain = BudgetItemCounter::countByEvent($idEvent, true);

        // dd($result);
        $record->syncOriginal();

        return $record;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make("Event")
                            ->schema([
                                Tabs::make('Tabs')
                                    ->tabs([
                                        Tab::make('Perencanaan')
                                            ->label(function ($record) {
                                                $isDesainEmpty = empty($record->tanggalPelaksanaanKegiatanDesain);

                                                return $isDesainEmpty ? 'Desain' : 'Perencanaan';
                                            })
                                            ->schema([
                                                Section::make('Event')
                                                    ->heading(function ($record) {
                                                        return $record->nama_kegiatan;
                                                    })
                                                    ->collapsible()
                                                    ->headerActions([
                                                        Action::make('edit_event')
                                                            ->label('Edit event')
                                                            ->button()

                                                            ->url(function () {
                                                                return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
                                                            }),

                                                        Action::make('submit_event')
                                                            ->color('info')
                                                            ->label('Submit event')
                                                            ->button()
                                                            ->requiresConfirmation()
                                                            ->modalHeading('Hapus Catatan?')
                                                            ->action(function ($state) {
                                                                dd($state);
                                                            }),
                                                    ])
                                                    ->schema([
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('id')
                                                                    ->hidden(),
                                                                TextEntry::make('nama_kegiatan')
                                                                    ->label('Event'),
                                                                TextEntry::make('employee.nama')
                                                                    ->hidden(function ($record) {
                                                                        return $record->id_employee == null;
                                                                    })
                                                                    ->label('PIC Event'),
                                                                TextEntry::make('lokasi_kegiatan')
                                                                    ->hidden(function ($record) {
                                                                        return $record->lokasi_kegiatan == null;
                                                                    })
                                                                    ->label('PIC Event'),
                                                                TextEntry::make('frekuensi')
                                                                    ->label('Frekuensi pelaksanaan event')
                                                                    ->belowContent(function ($state, Get $get) {
                                                                        $idEvent = $get('id');
                                                                        if ($state->value == 4) {
                                                                            $biWeeklyDate = BiWeeklyDates::where('id_tgl_event', $idEvent)->first();
                                                                            if ($biWeeklyDate) {
                                                                                return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                                                            }
                                                                        }

                                                                        return null;
                                                                    })
                                                            ])->columns(2),
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('pelaksanaan_termasuk_hari_weekend')
                                                                    ->hiddenLabel()
                                                                    ->formatStateUsing(
                                                                        fn() => 'Pelaksanaan event termasuk di hari weekend'
                                                                    )
                                                                    ->visible(
                                                                        function ($state) {
                                                                            if ($state === 1) {
                                                                                return true;
                                                                            } else {
                                                                                return false;
                                                                            }
                                                                        }
                                                                    )
                                                                    ->color('info')
                                                                    ->icon('heroicon-o-check-circle'),
                                                            ])->columns(2),
                                                        Group::make()->schema([
                                                            TextEntry::make('tanggal_mulai_kegiatan')
                                                                ->label('Event start date')
                                                                ->date('d F Y'),
                                                            TextEntry::make('tanggal_selesai_kegiatan')
                                                                ->label('Event end date')
                                                                ->date('d F Y'),
                                                        ])->columns(2),
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('jam_mulai')
                                                                    ->label('Jam mulai event'),
                                                                TextEntry::make('jam_selesai')
                                                                    ->label('Jam selesai event'),
                                                            ])->columns(2),
                                                        RepeatableEntry::make('kegiatanOutputKunci')
                                                            ->hiddenLabel()
                                                            ->table([
                                                                TableColumn::make('Output kunci'),
                                                            ])
                                                            ->schema([
                                                                TextEntry::make('outputOutcome.output_kunci')->label('Output kunci'),
                                                            ])
                                                            ->placeholder('Event tidak memiliki peserta'),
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
                                            ]),
                                        Tab::make('Desain_Asli')
                                            ->label('Desain')
                                            ->visible(function ($record) {
                                                return ! empty($record->tanggalPelaksanaanKegiatanDesain);
                                            })
                                            ->schema([
                                                Section::make('Event')
                                                    ->heading(function ($record) {
                                                        // Ambil heading dari tabel desain
                                                        return $record->tanggalPelaksanaanKegiatanDesain?->nama_kegiatan;
                                                    })
                                                    ->collapsible()
                                                    ->schema([
                                                        Group::make()
                                                            ->schema([
                                                                // Gunakan dot notation: nama_relasi.nama_kolom
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.id')
                                                                    ->hidden(),
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.nama_kegiatan')
                                                                    ->label('Event'),
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.frekuensi')
                                                                    ->label('Frekuensi pelaksanaan event')
                                                                    ->belowContent(function ($state, $record) {
                                                                        // Pengecekan frekuensi untuk data desain
                                                                        // Asumsi state berupa enum atau angka
                                                                        $val = is_object($state) ? $state->value : $state;

                                                                        if ($val == 4) {
                                                                            // Query biweekly dates khusus milik desain
                                                                            $biWeeklyDate = $record->tanggalPelaksanaanKegiatanDesain->biWeeklyDates()->first();

                                                                            if ($biWeeklyDate) {
                                                                                return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                                                            }
                                                                        }

                                                                        return null;
                                                                    })
                                                            ])->columns(2),
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.pelaksanaan_termasuk_hari_weekend')
                                                                    ->hiddenLabel()
                                                                    ->formatStateUsing(
                                                                        fn() => 'Pelaksanaan event termasuk di hari weekend'
                                                                    )
                                                                    ->visible(function ($state) {
                                                                        return $state === 1;
                                                                    })
                                                                    ->color('info')
                                                                    ->icon('heroicon-o-check-circle'),
                                                            ])->columns(2),
                                                        Group::make()->schema([
                                                            TextEntry::make('tanggalPelaksanaanKegiatanDesain.tanggal_mulai_kegiatan')
                                                                ->label('Event start date')
                                                                ->date('d F Y'),
                                                            TextEntry::make('tanggalPelaksanaanKegiatanDesain.tanggal_selesai_kegiatan')
                                                                ->label('Event end date')
                                                                ->date('d F Y'),
                                                        ])->columns(2),
                                                        Group::make()
                                                            ->schema([
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.jam_mulai')
                                                                    ->label('Jam mulai event'),
                                                                TextEntry::make('tanggalPelaksanaanKegiatanDesain.jam_selesai')
                                                                    ->label('Jam selesai event'),
                                                            ])->columns(2),

                                                        // Gunakan dot notation juga untuk mengambil relasi berantai (sasaran peserta dari tabel desain)
                                                        RepeatableEntry::make('tanggalPelaksanaanKegiatanDesain.sasaranPeserta')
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
                                            ]),
                                    ]),
                            ]),
                        // Tab::make("Budget event")
                        //     ->schema([
                        //         Tabs::make('Tabs')
                        //             ->tabs([
                        //                 Tab::make('Perencanaan')
                        //                     ->label(function ($record) {
                        //                         $isDesainEmpty = empty($record->budgetGroupedTanggalPelaksanaanKegiatanDesain);

                        //                         return $isDesainEmpty ? 'Desain' : 'Perencanaan';
                        //                     })
                        //                     ->schema([
                        //                         Group::make()
                        //                             ->schema([
                        //                                 TextEntry::make('total_budget')
                        //                                     ->label('Total budget')
                        //                                     ->weight('bold')
                        //                                     ->default('Rp 0')
                        //                                     ->color('primary'),
                        //                             ])
                        //                             ->columns(2),
                        //                         RepeatableEntry::make('budgetGroupedTanggalPelaksanaanKegiatan')
                        //                             ->hiddenLabel()
                        //                             ->schema([
                        //                                 Section::make(function ($get) {

                        //                                     $fullString = $get('nama_kegiatan') ?? 'Event';

                        //                                     return DisplayBudgetWithJustifyContentHelper::render($fullString);
                        //                                 })
                        //                                     ->collapsed()
                        //                                     ->collapsible()
                        //                                     ->schema([
                        //                                         TextEntry::make('nama_kegiatan')
                        //                                             ->hiddenLabel()
                        //                                             // ->hidden()
                        //                                             ->weight('bold')
                        //                                             ->color('primary')
                        //                                             ->suffixAction(
                        //                                                 Action::make('edit_budget')
                        //                                                     ->label('Edit budget event ini')
                        //                                                     ->button()
                        //                                                     ->action(function ($component, $record) {})
                        //                                                     ->url(function ($component, $record) {
                        //                                                         $itemPath = $component->getContainer()->getStatePath();

                        //                                                         $itemData = data_get($record, $itemPath);

                        //                                                         FacadesLog::info('itemData: ' . json_encode($itemData));
                        //                                                         $kegiatanId = $itemData['id_event'] ?? null;

                        //                                                         return UpdateAnggaranProgramKerjaResource::getUrl('create', ['programKerja' => $record->id, 'tanggalPelaksanaanKegiatan' => $kegiatanId]);
                        //                                                     })

                        //                                                     ->visible(function () use ($edit) {
                        //                                                         return $edit;
                        //                                                     })

                        //                                                 // ->url(function () {
                        //                                                 //     return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
                        //                                                 // }),
                        //                                             )
                        //                                             ->suffixAction(
                        //                                                 Action::make('submit_budget_event')
                        //                                                     ->color('info')
                        //                                                     ->label('Submit budget event ini')
                        //                                                     ->button()
                        //                                                     ->visible(function () use ($edit) {
                        //                                                         return $edit;
                        //                                                     })
                        //                                                     ->requiresConfirmation()
                        //                                                     ->modalHeading('Hapus Catatan?')
                        //                                                     ->action(function ($state) {
                        //                                                         dd($state);
                        //                                                     })
                        //                                             ),
                        //                                         ...static::getBudgetTableSchema()
                        //                                     ])
                        //                                     ->columnSpanFull(),
                        //                             ])
                        //                             ->columnSpanFull()
                        //                             ->contained(false),
                        //                     ]),
                        //                 Tab::make('Desain_Asli') // Gunakan key unik agar tidak bentrok dengan label
                        //                     ->label('Desain')
                        //                     // 2. Sembunyikan tab jika data desain kosong
                        //                     ->visible(function ($record) {
                        //                         return ! empty($record->budgetGroupedTanggalPelaksanaanKegiatanDesain);
                        //                     })
                        //                     ->schema([
                        //                         Group::make()
                        //                             ->schema([
                        //                                 TextEntry::make('total_budget_desain')
                        //                                     ->label('Total budget')
                        //                                     ->weight('bold')
                        //                                     ->default('Rp 0')
                        //                                     ->belowContent(function ($state, $record) {
                        //                                         if ($state == 'Rp 0') {
                        //                                             return AnggaranLinkHelper::make($record);
                        //                                         } else {
                        //                                             return AnggaranLinkHelper::make(
                        //                                                 record: $record,
                        //                                                 isEdit: true
                        //                                             );
                        //                                         }
                        //                                     })
                        //                                     ->color('primary'),
                        //                                 TextEntry::make('max_anggaran')
                        //                                     ->label('Project maximum budget')
                        //                                     ->weight('bold')
                        //                                     ->money('IDR', locale: 'id')
                        //                                     ->hidden(function ($record) {
                        //                                         if ($record->max_anggaran == 0) {
                        //                                             return true;
                        //                                         } else {
                        //                                             return false;
                        //                                         }
                        //                                     })
                        //                                     ->color('info'),
                        //                             ])
                        //                             ->columns(2),
                        //                         RepeatableEntry::make('budgetGroupedTanggalPelaksanaanKegiatanDesain')
                        //                             ->hiddenLabel()
                        //                             ->schema([
                        //                                 Section::make(function ($get) {

                        //                                     $fullString = $get('nama_kegiatan') ?? 'Event';

                        //                                     return DisplayBudgetWithJustifyContentHelper::render($fullString);
                        //                                 })
                        //                                     ->collapsed()
                        //                                     ->collapsible()
                        //                                     ->schema([
                        //                                         TextEntry::make('nama_kegiatan')
                        //                                             ->hiddenLabel()
                        //                                             // ->hidden()
                        //                                             ->weight('bold')
                        //                                             ->color('primary'),
                        //                                         ...static::getBudgetTableSchema()

                        //                                     ])
                        //                                     ->columnSpanFull(),
                        //                             ])
                        //                             ->columnSpanFull()
                        //                             ->contained(false),
                        //                     ]),
                        //             ]),
                        //     ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    private static function getBudgetTableSchema(): array
    {
        return [
            RepeatableEntry::make('budgetCategories')
                ->hiddenLabel()
                ->schema([
                    TextEntry::make('nama_kategori')
                        ->formatStateUsing(function ($state) {
                            return DisplayBudgetWithJustifyContentHelper::render($state, 'end');
                        })
                        ->hiddenLabel()
                        ->weight('bold')
                        ->color('info'),
                    RepeatableEntry::make('items')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('Budget item'),
                            TableColumn::make('Rate'),
                            TableColumn::make('Sumber dana'),
                            TableColumn::make('Keterangan'),
                            TableColumn::make('Qty'),
                            TableColumn::make('Freq'),
                            TableColumn::make('Vol'),
                            TableColumn::make('Total'),

                        ])
                        ->schema([
                            TextEntry::make('nama_item_anggaran')
                                ->label('Item Anggaran')
                                ->wrap()
                                ->placeholder('-'),
                            TextEntry::make('harga_satuan')
                                ->label('Rate')
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('sumber_dana')
                                ->label('Sumber dana')
                                ->wrap()
                                ->placeholder('-'),
                            TextEntry::make('keterangan')
                                ->label('Keterangan')
                                ->placeholder('-'),

                            TextEntry::make('qty')->label('Q1')
                                ->numeric()
                                ->placeholder('-'),

                            TextEntry::make('freq')->label('Q2')
                                ->numeric()
                                ->placeholder('-'),

                            TextEntry::make('vol')->label('Q3')
                                ->numeric()
                                ->placeholder('-'),

                            TextEntry::make('total_budget_line')
                                ->label('Total')
                                ->money('IDR', locale: 'id')
                                ->placeholder('-'),
                        ]),
                ]),
        ];
    }
}
