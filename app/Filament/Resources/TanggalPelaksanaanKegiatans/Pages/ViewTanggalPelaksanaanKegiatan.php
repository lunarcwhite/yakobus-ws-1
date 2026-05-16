<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Helpers\DisplayBudgetWithJustifyContentHelper;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Filament\Resources\UpdateAnggaranProgramKerjas\UpdateAnggaranProgramKerjaResource;
use App\Models\BiWeeklyDates;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\BudgetItemCounter;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\TextSize;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\LinimasaProgramKerjaRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\TanggalFrekuensiPelaksanaanProjectRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Enums\StatusApproval;

class ViewTanggalPelaksanaanKegiatan extends ViewRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;
    public ?string $activeRelationManager = '0'; // Sebaiknya default sebagai string sesuai tipe datanya

    public function mount(int | string $record): void
    {
        // 1. Jalankan fungsi mount bawaan Filament terlebih dahulu
        parent::mount($record);

        // 2. Baru jalankan logika custom kamu
        $this->aktifRelation();
    }

    public function aktifRelation(): void
    {
        // 1. Gunakan kurung biasa () untuk method hasRole
        // 2. Pastikan hasRole menerima string atau array
        if (auth()->user()->hasRole('KEUANGAN')) {
            $this->activeRelationManager = '0';
        } else {
            $this->activeRelationManager = '1';
        }
    }

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idEvent = $record->id;

        $result = BudgetItemCounter::countByEvent($idEvent, false, true);

        $resultDesain = BudgetItemCounter::countByEvent($idEvent, true, false);

        $record->budget = $result;

        // dd($result);
        $record->budgetDesain = $resultDesain;

        $record->syncOriginal();

        return $record;
    }

    protected function getAllRelationManagers(): array
    {
        return [
            AnggaranProgramKerjaRelationManager::class,
            LinimasaProgramKerjaRelationManager::class,
            TanggalFrekuensiPelaksanaanProjectRelationManager::class
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat_project')
                ->label('Lihat project')
                ->color('info')
                ->url(function () {
                    return ProgramKerjaResource::getUrl('view', ['record' => $this->getRecord()->id_program_kerja]);
                }),
        ];
    }

    private function getStatusUrlAndIcon(int $count): array
    {
        $isDataFound = $count > 0;

        // Status
        $data = $isDataFound ? 'Terdata' : 'Belum terdata';
        $icon = $isDataFound ? 'heroicon-s-check-badge' : 'heroicon-s-x-mark';
        $statColor = $isDataFound ? 'info' : 'primary';

        return [
            'data' => $data,
            'icon' => $icon,
            'color' => $statColor,
            'is_found' => $isDataFound, // Tambahan flag agar mudah mengecek di infolist
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Detail Event';
    }

    public function infolist(Schema $schema): Schema
    {
        $currentRecord = $this->getRecord();
        $idTanggalPelaksanaanKegiatan = $currentRecord->id;
        $idProject = $currentRecord->id_program_kerja;

        // 2. Hitung jumlah relasi
        $countPanitia = $currentRecord->panitiaEvent()->count();
        $countTujuan = $currentRecord->tujuanEvent()->count();
        $countMateri = $currentRecord->daftarMateri()->count();
        $countDaftarSdm = $currentRecord->daftarSdmNonPanitia()->count();
        $countPeserta = $currentRecord->pesertaEvent()->count();
        $countKebutuhan = $currentRecord->kebutuhanEvent()->count();
        $countRundown = $currentRecord->rundownEvent()->count();

        // 3. Dapatkan Status & URL
        $statusPanitia = $this->getStatusUrlAndIcon($countPanitia);
        $statusTujuan = $this->getStatusUrlAndIcon($countTujuan);
        $statusMateri = $this->getStatusUrlAndIcon($countMateri);
        $statusSdm = $this->getStatusUrlAndIcon($countDaftarSdm);
        $statusPeserta = $this->getStatusUrlAndIcon($countPeserta);
        $statusKebutuhan = $this->getStatusUrlAndIcon($countKebutuhan);
        $statusRundown = $this->getStatusUrlAndIcon($countRundown);

        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Event')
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
                                                    ->collapsed()
                                                    ->collapsible()
                                                    ->headerActions([
                                                        Action::make('edit_event')
                                                            ->hidden(function () {
                                                                return auth()->user()->hasRole(['KEUANGAN']);
                                                            })
                                                            ->label('Edit event')
                                                            ->button()

                                                            ->url(function () {
                                                                return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
                                                            }),

                                                        Action::make('submit_event')
                                                            ->hidden(function () {
                                                                return auth()->user()->hasRole(['KEUANGAN']);
                                                            })
                                                            ->color('info')
                                                            ->label('Submit event')
                                                            ->button()
                                                            ->hidden(function () {
                                                                return auth()->user()->hasRole(['KEUANGAN']);
                                                            })
                                                            ->action(function () use ($idProject, $idTanggalPelaksanaanKegiatan) {
                                                                return redirect()->route('submit.perencanaan', ['idProject' => $idProject, 'idEvent' => $idTanggalPelaksanaanKegiatan]);
                                                            }),

                                                        Action::make('add_notes')
                                                            ->fillForm(fn(TanggalPelaksanaanKegiatan $record): array => [
                                                                // Map collection menjadi array yang sesuai dengan format Repeater
                                                                'catatanEvent' => $record->catatanEvent->map(fn($item) => [
                                                                    'catatan' => $item->catatan,
                                                                ])->toArray(),
                                                            ])
                                                            ->color('gray')
                                                            ->label('Buat catatan')
                                                            ->button()
                                                            ->requiresConfirmation()
                                                            ->modalWidth('4xl')
                                                            ->schema([
                                                                Repeater::make('catatanEvent')
                                                                    ->reorderable(false)
                                                                    ->hiddenLabel()
                                                                    ->collapsible()
                                                                    ->cloneable()
                                                                    ->addActionLabel('Tambah Catatan')
                                                                    ->live(true)
                                                                    ->itemLabel(function (array $state): string {
                                                                        $catatan = 'Catatan event';
                                                                        if (! empty($state['catatan'])) {
                                                                            $catatan = $state['catatan'];
                                                                        }

                                                                        return $catatan;
                                                                    })
                                                                    ->schema([
                                                                        Textarea::make('catatan')
                                                                            ->label('Catatan event')
                                                                            ->rows(3)
                                                                            ->required(),
                                                                    ]),
                                                            ])
                                                            ->modalHeading('Catatan event')
                                                            ->action(function (array $data, TanggalPelaksanaanKegiatan $record): void {
                                                                if (! empty($data['catatanEvent'])) {
                                                                    // 1. Hapus catatan lama agar tidak duplikat
                                                                    $record->catatanEvent()->delete();

                                                                    // 2. Simpan ulang semua catatan dari repeater
                                                                    $record->catatanEvent()->createMany($data['catatanEvent']);
                                                                } else {
                                                                    // Jika user menghapus semua repeater, hapus juga di database
                                                                    $record->catatanEvent()->delete();
                                                                }

                                                                Notification::make()
                                                                    ->title('Catatan berhasil diperbarui')
                                                                    ->success()
                                                                    ->send();
                                                            })
                                                            ->closeModalByClickingAway(false),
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
                                                                    ->label('Lokasi event'),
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
                                                                    }),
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
                                                        Group::make()
                                                            ->hidden(function (TanggalPelaksanaanKegiatan $record) {
                                                                return $record->whereIn('status_frekuensi', [3, 5, 6]);
                                                            })
                                                            ->schema([
                                                                TextEntry::make('tanggal_mulai_kegiatan')
                                                                    ->label('Event start date')
                                                                    ->date('d F Y'),
                                                                TextEntry::make('tanggal_selesai_kegiatan')
                                                                    ->label('Event end date')
                                                                    ->date('d F Y'),
                                                                TextEntry::make('jam_mulai')
                                                                    ->label('Jam mulai event'),
                                                                TextEntry::make('jam_selesai')
                                                                    ->label('Jam selesai event'),
                                                            ])->columns(2),

                                                        RepeatableEntry::make('tanggalFrekuensiPelaksanaanProject')
                                                            ->label('Tanggal pelaksaan')
                                                            // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                                            ->visible(function (TanggalPelaksanaanKegiatan $record) {
                                                                return $record->whereIn('status_frekuensi', [3, 5, 6]);
                                                            })
                                                            ->table([
                                                                TableColumn::make('Event start date'),
                                                                TableColumn::make('Event end date'),
                                                                TableColumn::make('Jam mulai'),
                                                                TableColumn::make('Jam selesai'),
                                                            ])
                                                            ->schema([
                                                                TextEntry::make('tanggal_mulai')
                                                                    ->label('Event start date')
                                                                    ->date('d M Y'),

                                                                TextEntry::make('tanggal_selesai')
                                                                    ->label('Event end date')
                                                                    ->date('d M Y'),

                                                                TextEntry::make('jam_mulai')
                                                                    ->label('Jam mulai'),

                                                                TextEntry::make('jam_selesai')
                                                                    ->label('Jam selesai'),
                                                            ]),
                                                        RepeatableEntry::make('kegiatanOutputKunci')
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
                                                    ]),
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
                                                    ->collapsed()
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
                                                                    }),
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
                                                    ]),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Event budget')
                            ->hidden(function () {
                                return auth()->user()->hasRole(['KEUANGAN']);
                            })
                            ->schema([
                                Tabs::make('Tabs')
                                    ->tabs([
                                        Tab::make('Perencanaan')
                                            ->label(function ($record) {
                                                $hasPerencanaan = $record->budget['hasPerencanaan'] ?? false;

                                                return $hasPerencanaan ? 'Perencanaan' : 'Desain';
                                            })
                                            ->schema([
                                                Section::make('Event budget')
                                                    ->collapsed()
                                                    ->heading(function ($record) {
                                                        return 'Budget ' . $record->budget['namaEvent'];
                                                    })
                                                    ->collapsible()
                                                    ->headerActions([
                                                        Action::make('status_approval')
                                                            ->label('Diajukan ke Finance')
                                                            ->disabled()
                                                            ->color('info')
                                                            ->button()
                                                            ->visible(function ($record) {
                                                                return $record->approvalProposal()->exists();
                                                            }),
                                                        Action::make('edit_budget')
                                                            ->label('Edit budget')
                                                            ->button()
                                                            ->hidden(function ($record) {
                                                                return $record->approvalProposal()->exists();
                                                            })
                                                            ->url(function ($record) {
                                                                return UpdateAnggaranProgramKerjaResource::getUrl('create', ['programKerja' => $record->id_program_kerja, 'tanggalPelaksanaanKegiatan' => $record->id]);
                                                            }),

                                                        Action::make('submit_budget')
                                                            ->color('info')
                                                            ->label('Submit budget')
                                                            ->button()
                                                            ->requiresConfirmation()
                                                            ->hidden(function ($record) {
                                                                return $record->approvalProposal()->exists();
                                                            })
                                                            ->action(function (array $data, TanggalPelaksanaanKegiatan $record): void {
                                                                $record->approvalProposal()->create([
                                                                    'id_program_kerja' => $record->id_program_kerja,
                                                                ]);

                                                                Notification::make()
                                                                    ->title('Event budget diajukan')
                                                                    ->success()
                                                                    ->send();
                                                            }),
                                                        // ->action(function () use ($idProject, $idTanggalPelaksanaanKegiatan) {
                                                        //     return redirect()->route('submit.perencanaan.budget', ['projectId' => $idProject, 'eventId' => $idTanggalPelaksanaanKegiatan]);
                                                        // }),
                                                    ])
                                                    ->schema([
                                                        TextEntry::make('budget.total_budget') // 1. Targetkan langsung ke key spesifik
                                                            ->label('Total budget event')
                                                            ->weight('bold')
                                                            ->default('Rp 0')
                                                            ->color('primary'),
                                                        RepeatableEntry::make('budget.kategoriGroupedDetail')
                                                            ->hiddenLabel()
                                                            ->schema([
                                                                TextEntry::make('nama_kategori')
                                                                    ->formatStateUsing(function ($state) {
                                                                        return DisplayBudgetWithJustifyContentHelper::render($state, 'end');
                                                                    })
                                                                    ->hiddenLabel()
                                                                    ->weight('bold')
                                                                    ->color('info'),
                                                                ...static::getBudgetTableSchema(),
                                                            ])
                                                            ->contained(false),
                                                    ]),
                                            ]),

                                        Tab::make('Desain_Asli') // Gunakan key unik agar tidak bentrok dengan label
                                            ->label('Desain')
                                            // 2. Sembunyikan tab jika data desain kosong
                                            ->visible(function ($record) {
                                                return $record->budget['hasPerencanaan'] ?? false;
                                            })
                                            ->schema([
                                                Section::make('Event budget')
                                                    ->heading(function ($record) {
                                                        return 'Budget ' . $record->budgetDesain['namaEvent'];
                                                    })
                                                    ->collapsed()
                                                    ->collapsible()
                                                    ->schema([
                                                        TextEntry::make('budgetDesain.total_budget') // 1. Targetkan langsung ke key spesifik
                                                            ->label('Total budget event')
                                                            ->weight('bold')
                                                            ->default('Rp 0')
                                                            ->color('primary'),
                                                        RepeatableEntry::make('budgetDesain.kategoriGroupedDetail')
                                                            ->hiddenLabel()
                                                            ->schema([
                                                                TextEntry::make('nama_kategori')
                                                                    ->formatStateUsing(function ($state) {
                                                                        return DisplayBudgetWithJustifyContentHelper::render($state, 'end');
                                                                    })
                                                                    ->hiddenLabel()
                                                                    ->weight('bold')
                                                                    ->color('info'),
                                                                ...static::getBudgetTableSchema(),
                                                            ])
                                                            ->contained(false),
                                                    ]),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Tujuan event')
                            ->icon($statusTujuan['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('panitia_state')
                                    ->heading($statusTujuan['data'])
                                    ->description($statusTujuan['is_found'] ? 'Tujuan event sudah dibuat.' : 'Mulai dengan menambahkan data tujuan event.')
                                    ->icon($statusTujuan['icon'])
                                    ->visible(fn() => ! $statusTujuan['is_found'])
                                    ->footer([
                                        Action::make('actionPanitia')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label($statusTujuan['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editTujuan', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ]))
                                            ->color($statusTujuan['color'])
                                            ->icon($statusTujuan['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ]),
                                Section::make('Tujuan event')
                                    ->collapsible()
                                    ->collapsed()
                                    ->visible(fn() => $statusTujuan['is_found'])
                                    ->headerActions([
                                        Action::make('edit_tujuan')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label('Edit tujuan event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->tujuanEvent()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editTujuan', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('programKerja.outcome')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Outcome'),
                                            ])
                                            ->schema([
                                                TextEntry::make('outcome')->label('Outcome project'),
                                            ])
                                            ->placeholder('Project tidak memiliki outcome'),
                                        RepeatableEntry::make('tujuanEvent')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Tujuan event'),
                                            ])
                                            ->schema([
                                                TextEntry::make('tujuan_event')
                                                    ->hiddenLabel(),
                                            ]),
                                        RepeatableEntry::make('karakterSpiritualEvent')
                                            ->hiddenLabel()
                                            ->visible(function ($record) {
                                                return $record->karakterSpiritualEvent()->exists();
                                            })
                                            ->table([
                                                TableColumn::make('Karakter yang dituju'),
                                            ])
                                            ->schema([
                                                TextEntry::make('tujuanKarakterSpiritual.tujuan')
                                                    ->hiddenLabel(),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Daftar Panitia')
                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('panitia_state')
                                    ->heading($statusPanitia['data'])
                                    ->description($statusPanitia['is_found'] ? 'Data kepanitiaan sudah dikonfigurasi.' : 'Mulai dengan menambahkan data panitia baru.')
                                    ->icon($statusPanitia['icon'])
                                    ->visible(fn() => ! $statusPanitia['is_found'])
                                    ->footer([
                                        Action::make('actionPanitia')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label($statusPanitia['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editPanitia', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ]))
                                            ->color($statusPanitia['color'])
                                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ]),
                                Section::make('Informasi Panitia')
                                    ->collapsible()
                                    ->collapsed()
                                    ->visible(fn() => $statusPanitia['is_found'])
                                    ->description('Daftar kepanitiaan berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_panitia')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label('Edit Kepanitiaan')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->panitiaEvent()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editPanitia', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('panitiaEvent') // Sesuai key array di state()
                                            ->hiddenLabel()
                                            ->contained(true)
                                            ->schema([
                                                TextEntry::make('peranPanitia.peran_panitia') // Sesuai key array
                                                    ->label('Peran')
                                                    ->weight('bold')
                                                    ->icon('heroicon-m-identification'),

                                                Grid::make(2)->schema([
                                                    // Level 3: Aktor
                                                    RepeatableEntry::make('aktorPanitiaProgramKerja')
                                                        ->label('Anggota Tim')
                                                        ->schema([
                                                            TextEntry::make('employee.nama')
                                                                ->hiddenLabel()
                                                                ->icon('heroicon-m-user'),
                                                        ])->grid(1)->columnSpan(1),

                                                    // Level 3: Tugas
                                                    Section::make('Tugas')
                                                        ->collapsible()
                                                        ->schema([
                                                            TextEntry::make('tugas')
                                                                ->hiddenLabel()
                                                                ->multiLineFormat(),
                                                        ]),
                                                ]),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Daftar Materi')
                            ->icon($statusMateri['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('materi_state')
                                    ->heading($statusMateri['data'])
                                    ->description($statusMateri['is_found'] ? 'Data materi sudah tersedia.' : 'Belum ada materi untuk event ini.')
                                    ->icon($statusMateri['icon'])
                                    ->visible(fn() => ! $statusMateri['is_found'])
                                    ->footer([
                                        Action::make('actionMateri')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label('Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarMateri', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ]))
                                            ->color($statusMateri['color'])
                                            ->icon('heroicon-m-plus'),
                                    ]),
                                Section::make('Informasi materi event')
                                    ->visible(fn() => $statusMateri['is_found'])
                                    ->collapsible()
                                    ->collapsed()
                                    ->description('Daftar materi event.')
                                    ->headerActions([
                                        Action::make('edit_materi')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label('Edit Materi')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->daftarMateri()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarMateri', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('daftarMateri')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Materi'),
                                                TableColumn::make('Deskripsi'),
                                            ])
                                            ->schema([
                                                TextEntry::make('materi'),
                                                TextEntry::make('deskripsi')
                                                    ->multiLineFormat(),
                                                // RepeatableEntry::make('tujuanMateri')
                                                //     ->table([
                                                //         TableColumn::make('Tujuan'),
                                                //         TableColumn::make('Keterangan tambahan'),
                                                //     ])
                                                //     ->schema([
                                                //         TextEntry::make('tujuan'),
                                                //         TextEntry::make('karakter')
                                                //     ]),
                                            ]),
                                    ]),
                            ]),
                        Tab::make('Daftar SDM Non Panitia')
                            ->icon($statusSdm['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('panitia_state')
                                    ->heading($statusSdm['data'])
                                    ->description($statusSdm['is_found'] ? 'Data sdm non panitia sudah dikonfigurasi.' : 'Mulai dengan menambahkan data sdm non panitia.')
                                    ->icon($statusSdm['icon'])
                                    ->visible(fn() => ! $statusSdm['is_found'])
                                    ->footer([
                                        Action::make('actionPanitia')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label($statusSdm['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editSdmNonPanitia', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ]))
                                            ->color($statusSdm['color'])
                                            ->icon($statusSdm['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ]),
                                Section::make('Informasi SDM Non Panitia')
                                    ->collapsible()
                                    ->collapsed()
                                    ->visible(fn() => $statusSdm['is_found'])
                                    ->description('Daftar sdm non panitia berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_sdm')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label('Edit SDM')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->daftarSdmNonPanitia()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editSdmNonPanitia', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('daftarSdmNonPanitia') // Sesuai key array di state()
                                            ->hiddenLabel()
                                            ->contained(true)
                                            ->schema([
                                                TextEntry::make('peran') // Sesuai key array
                                                    ->label('Peran')
                                                    ->weight('bold')
                                                    ->icon('heroicon-m-identification'),

                                                Grid::make(2)->schema([
                                                    // Level 3: Aktor
                                                    RepeatableEntry::make('aktorSdmBukanPanitia')
                                                        ->label('Nama')
                                                        ->schema([
                                                            TextEntry::make('nama')
                                                                ->hiddenLabel()
                                                                ->icon('heroicon-m-user'),
                                                        ])->grid(1)->columnSpan(1),

                                                    // Level 3: Tugas
                                                    Section::make('Tugas')
                                                        ->collapsible()
                                                        ->schema([
                                                            TextEntry::make('tugas')
                                                                ->hiddenLabel()
                                                                ->multiLineFormat(),
                                                        ]),
                                                ]),
                                            ]),
                                    ]),
                            ]),
                        // Tab::make('Daftar Peserta')
                        //     ->icon($statusPeserta['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                        //     ->iconPosition(IconPosition::After)
                        //     ->schema([
                        //         EmptyState::make('panitia_state')
                        //             ->heading($statusPeserta['data'])
                        //             ->description($statusPeserta['is_found'] ? 'Data peserta sudah dikonfigurasi.' : 'Mulai dengan menambahkan data peserta.')
                        //             ->icon($statusPeserta['icon'])
                        //             ->visible(fn() => ! $statusPeserta['is_found'])
                        //             ->footer([
                        //                 Action::make('actionPanitia')
                        //                     ->label($statusPeserta['is_found'] ? 'Lihat Data' : 'Tambah Data')
                        //                     ->url(route("filament.admin.resources.tanggal-pelaksanaan-kegiatans.editPeserta", [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ]))
                        //                     ->color($statusPeserta['color'])
                        //                     ->icon($statusPeserta['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                        //             ]),
                        //         Section::make('Informasi Peserta Event')
                        //             ->visible(fn() => $statusPeserta['is_found'])
                        //             ->description('Daftar peserta event.')
                        //             ->headerActions([
                        //                 Action::make('edit_peserta')
                        //                     ->label('Edit Peserta')
                        //                     ->icon('heroicon-m-pencil-square')
                        //                     ->visible(function ($record) {
                        //                         return $record->pesertaEvent()->exists();
                        //                     })
                        //                     ->url(route("filament.admin.resources.tanggal-pelaksanaan-kegiatans.editPeserta", [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ]))
                        //             ])
                        //             ->schema([
                        //                 RepeatableEntry::make('pesertaEvent')
                        //                     ->hiddenLabel()
                        //                     ->table([
                        //                         TableColumn::make('Kategori'),
                        //                         TableColumn::make('Peran'),
                        //                         TableColumn::make('Nama'),
                        //                         TableColumn::make('Kelompok'),
                        //                         TableColumn::make('Keterangan'),
                        //                     ])
                        //                     ->schema([
                        //                         TextEntry::make('internalEksternal.kategori'),
                        //                         TextEntry::make('kategoriAktor.kategori'),
                        //                         TextEntry::make('nama'),
                        //                         TextEntry::make('kelompok'),
                        //                         TextEntry::make('keterangan')
                        //                     ])
                        //             ])
                        //     ]),
                        Tab::make('Daftar Kebutuhan')
                            ->icon($statusKebutuhan['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('kebutuhan_state')
                                    ->heading($statusKebutuhan['data'])
                                    ->description($statusKebutuhan['is_found'] ? 'Data kebutuhan event sudah dikonfigurasi.' : 'Mulai dengan menambahkan data kebutuhan event.')
                                    ->icon($statusKebutuhan['icon'])
                                    ->visible(fn() => ! $statusKebutuhan['is_found'])
                                    ->footer([
                                        Action::make('actionPanitia')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label($statusKebutuhan['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarKebutuhan', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ]))
                                            ->color($statusKebutuhan['color'])
                                            ->icon($statusKebutuhan['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ]),

                                Section::make('Informasi Kebutuhan Event')
                                    ->visible(fn() => $statusKebutuhan['is_found'])
                                    ->description('Rincian daftar kebutuhan yang diperlukan untuk event ini.')
                                    ->collapsible()
                                    ->collapsed()
                                    ->headerActions([
                                        Action::make('edit_kebutuhan')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label('Edit kebutuhan event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn($record) => $record->kebutuhanEvent()->exists())
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarKebutuhan', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                    ])
                                    ->schema([
                                        Tabs::make('Tabs')
                                            ->tabs([
                                                Tab::make('Kebutuhan terkait budget item')
                                                    ->schema([
                                                        TextEntry::make('budget.total_budget') // 1. Targetkan langsung ke key spesifik
                                                            ->label('Total budget event')
                                                            ->weight('bold')
                                                            ->default('Rp 0')
                                                            ->color('primary'),
                                                        RepeatableEntry::make('budget.kategoriGroupedDetail')
                                                            ->hiddenLabel()
                                                            ->schema([
                                                                ...static::getBudgetTableSchemaWithKebutuhan(),
                                                            ])
                                                            ->contained(false),
                                                    ]),
                                                Tab::make('Kebutuhan tidak terkait budget item')
                                                    ->schema([
                                                        RepeatableEntry::make('kebutuhanEvent')
                                                            ->hiddenLabel()
                                                            ->schema([
                                                                Grid::make(2)->schema([
                                                                    TextEntry::make('penyedia_kebutuhan')
                                                                        ->label('Nama Penyedia')
                                                                        ->placeholder('Contoh: PT ABC / Sarpras')
                                                                        ->columnSpanFull(),
                                                                ]),

                                                                RepeatableEntry::make('rincianKebutuhanEvent')
                                                                    ->hiddenLabel()
                                                                    ->schema([

                                                                        Grid::make(12)->schema([

                                                                            TextEntry::make('item_kebutuhan')
                                                                                ->label('Nama Item')
                                                                                ->placeholder('Contoh: ATK / Konsumsi')
                                                                                ->columnSpan(6),

                                                                            TextEntry::make('klasifikasiKebutuhan.klasifikasi_kebutuhan')
                                                                                ->label('Klasifikasi')
                                                                                ->columnSpan(6),

                                                                            TextEntry::make('jumlah')
                                                                                ->label('Jumlah')
                                                                                ->numeric()
                                                                                ->default(1)
                                                                                ->columnSpan(3),

                                                                            TextEntry::make('satuanKuantitas.satuan_kuantitas')
                                                                                ->label('Satuan')
                                                                                ->columnSpan(3),

                                                                            TextEntry::make('tanggal_mulai_dibutuhkan')
                                                                                ->label('Mulai Dibutuhkan')
                                                                                ->date('d M Y')
                                                                                ->columnSpan(3),

                                                                            TextEntry::make('tanggal_selesai_dibutuhkan')
                                                                                ->label('Selesai Dibutuhkan')
                                                                                ->date('d M Y')
                                                                                ->columnSpan(3),
                                                                        ]),
                                                                    ]),
                                                            ])
                                                            ->columnSpanFull(),
                                                    ]),
                                            ])
                                            ->columnSpanFull(),
                                    ]),

                            ]),
                        Tab::make('Rundown event')
                            ->icon($statusRundown['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('rundown_state')
                                    ->heading($statusRundown['data'])
                                    ->description($statusRundown['is_found'] ? 'Data rundown sudah dikonfigurasi.' : 'Mulai dengan menambahkan rundown.')
                                    ->icon($statusRundown['icon'])
                                    ->visible(fn() => ! $statusRundown['is_found'])
                                    ->footer([
                                        Action::make('actionRundown')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label($statusRundown['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editRundown', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ]))
                                            ->color($statusRundown['color'])
                                            ->icon($statusRundown['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ]),
                                Section::make('Informasi Event Rundown')
                                    ->visible(fn() => $statusRundown['is_found'])
                                    ->collapsible()
                                    ->collapsed()
                                    ->contained()
                                    ->description('Event rundown.')
                                    ->headerActions([
                                        Action::make('edit_rundown')
                                            ->hidden(function () {
                                                return auth()->user()->hasRole(['KEUANGAN']);
                                            })
                                            ->label('Edit Rundown')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->rundownEvent()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editRundown', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('rundownEvent')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Tanggal'),
                                                TableColumn::make('Jam mulai'),
                                                TableColumn::make('Jam selesai'),
                                                TableColumn::make('Aktivitas'),
                                                TableColumn::make('Daftar materi'),
                                                TableColumn::make('PIC'),
                                                TableColumn::make('Lokasi'),
                                                TableColumn::make('Keterangan'),
                                            ])
                                            ->schema([
                                                TextEntry::make('tanggal')
                                                    ->label('Tanggal')
                                                    ->date('d M Y'),

                                                TextEntry::make('jam_mulai')
                                                    ->label('Mulai')
                                                    ->date('H:i'),

                                                TextEntry::make('jam_selesai')
                                                    ->label('Selesai')
                                                    ->date('H:i'),
                                                TextEntry::make('aktivitas')
                                                    ->multiLineFormat()
                                                    ->label('Aktivitas')
                                                    ->placeholder('Contoh: Pembukaan acara'),

                                                TextEntry::make('daftarMateri.materi')
                                                    ->label('Materi')
                                                    ->wrap()
                                                    ->multiLineFormat(),
                                                TextEntry::make('PIC')
                                                    ->wrap()
                                                    ->label('PIC'),

                                                TextEntry::make('lokasi')
                                                    ->label('Lokasi')
                                                    ->placeholder('Contoh: Aula utama'),

                                                TextEntry::make('keterangan')
                                                    ->label('Keterangan')
                                            ]),
                                    ])
                            ]),
                    ])
                    ->columnSpanFull()
                    ->vertical(),
            ]);
    }

    private static function getBudgetTableSchema(): array
    {
        return [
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
        ];
    }

    private static function getBudgetTableSchemaWithKebutuhan(): array
    {
        return [
            RepeatableEntry::make('items')
                ->hiddenLabel()
                ->schema([
                    TextEntry::make('nama_item_anggaran')
                        ->label('Budget item')
                        ->wrap()
                        ->placeholder('-')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->color('info'),
                    Hidden::make('id'),
                    Section::make()
                        ->heading('Klik untuk melihat kebutuhan Budget')
                        ->collapsible()
                        ->collapsed()
                        ->columnSpanFull()
                        ->columns(7)
                        ->schema([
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
                            RepeatableEntry::make('kebutuhanAnggaran')
                                ->hiddenLabel()
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextEntry::make('penyedia_kebutuhan')
                                            ->label('Nama Penyedia')
                                            ->placeholder('Contoh: PT ABC / Sarpras')
                                            ->columnSpanFull(),
                                    ]),

                                    RepeatableEntry::make('rincianKebutuhanAnggaran')
                                        ->hiddenLabel()
                                        ->schema([
                                            Grid::make(12)
                                                ->schema([
                                                    TextEntry::make('item_kebutuhan')
                                                        ->label('Nama Item')
                                                        ->placeholder('Contoh: ATK / Konsumsi')
                                                        ->columnSpan(6),

                                                    TextEntry::make('klasifikasiKebutuhan.klasifikasi_kebutuhan')
                                                        ->label('Klasifikasi')
                                                        ->columnSpan(6),

                                                    TextEntry::make('jumlah')
                                                        ->label('Jumlah')
                                                        ->numeric()
                                                        ->default(1)
                                                        ->columnSpan(3),

                                                    TextEntry::make('satuanKuantitas.satuan_kuantitas')
                                                        ->label('Satuan')
                                                        ->columnSpan(3),

                                                    TextEntry::make('tanggal_mulai_dibutuhkan')
                                                        ->label('Mulai Dibutuhkan')
                                                        ->date('d M Y')
                                                        ->columnSpan(3),

                                                    TextEntry::make('tanggal_selesai_dibutuhkan')
                                                        ->label('Selesai Dibutuhkan')
                                                        ->date('d M Y')
                                                        ->columnSpan(3),
                                                ]),
                                        ]),
                                ])
                                ->columnSpanFull(),
                        ]),

                ]),
        ];
    }
}
