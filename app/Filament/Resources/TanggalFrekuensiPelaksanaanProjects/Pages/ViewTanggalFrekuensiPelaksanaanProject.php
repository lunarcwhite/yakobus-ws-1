<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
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
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;

class ViewTanggalFrekuensiPelaksanaanProject extends ViewRecord
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    protected $idEvent;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $this->idEvent = $record->id_tanggal_pelaksanaan_kegiatan;

        $result = BudgetItemCounter::countByEvent($this->idEvent, false, true);

        $record->budget = $result;

        $record->syncOriginal();

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat_project')
                ->label('Lihat event')
                ->color('info')
                ->url(function () {
                    return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $this->idEvent]);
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

    public function infolist(Schema $schema): Schema
    {
        $currentRecord = $this->getRecord();

        // 2. Hitung jumlah relasi
        $countPanitia = $currentRecord->panitiaEventFrekuensi()->count();
        // $countMateri = $currentRecord->daftarMateri()->count();
        // $countDaftarSdm = $currentRecord->daftarSdmNonPanitia()->count();
        // $countPeserta = $currentRecord->pesertaEvent()->count();
        // $countKebutuhan = $currentRecord->kebutuhanEvent()->count();
        // $countRundown = $currentRecord->rundownEvent()->count();

        // 3. Dapatkan Status & URL
        $statusPanitia = $this->getStatusUrlAndIcon($countPanitia);
        // $statusMateri = $this->getStatusUrlAndIcon($countMateri);
        // $statusSdm = $this->getStatusUrlAndIcon($countDaftarSdm);
        // $statusPeserta = $this->getStatusUrlAndIcon($countPeserta);
        // $statusKebutuhan = $this->getStatusUrlAndIcon($countKebutuhan);
        // $statusRundown = $this->getStatusUrlAndIcon($countRundown);

        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Event')
                            ->schema([
                                Section::make('Event')
                                    ->heading(function ($record) {
                                        return $record->tanggalPelaksanaanKegiatan->nama_kegiatan;
                                    })
                                    ->collapsed()
                                    ->collapsible()
                                    ->schema([
                                        Group::make()
                                            ->schema([
                                                TextEntry::make('id')
                                                    ->hidden(),
                                                TextEntry::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                                                    ->label('Event'),
                                                TextEntry::make('tanggalPelaksanaanKegiatan.employee.nama')
                                                    ->hidden(function ($record) {
                                                        return $record->id_employee == null;
                                                    })
                                                    ->label('PIC Event'),
                                                TextEntry::make('tanggalPelaksanaanKegiatan.lokasi_kegiatan')
                                                    ->hidden(function ($record) {
                                                        return $record->tanggalPelaksanaanKegiatan->lokasi_kegiatan == null;
                                                    })
                                                    ->label('Lokasi event'),
                                                TextEntry::make('tanggalPelaksanaanKegiatan.frekuensi')
                                                    ->label('Frekuensi pelaksanaan event')
                                                    ->belowContent(function ($state) {
                                                        $idEvent = $this->idEvent;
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
                                                TextEntry::make('tanggalPelaksanaanKegiatan.pelaksanaan_termasuk_hari_weekend')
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
                                            ])->columns(2),
                                        RepeatableEntry::make('tanggalPelaksanaanKegiatan.kegiatanOutputKunci')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Output kunci'),
                                            ])
                                            ->schema([
                                                TextEntry::make('outputOutcome.output_kunci')->label('Output kunci'),
                                            ]),
                                        RepeatableEntry::make('tanggalPelaksanaanKegiatan.sasaranPeserta')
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
                        Tab::make('Event budget')
                            ->schema([
                                Section::make('Event budget')
                                    ->collapsed()
                                    ->heading(function ($record) {
                                        return 'Budget ' . $record->budget['namaEvent'];
                                    })
                                    ->collapsible()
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
                                            ->label($statusPanitia['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editPanitia', [
                                                'record' => $this->record->id,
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
                                            ->label('Edit Kepanitiaan')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->panitiaEventFrekuensi()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editPanitia', [
                                                'record' => $this->record->id,
                                            ])),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('panitiaEventFrekuensi') // Sesuai key array di state()
                                            ->hiddenLabel()
                                            ->contained(true)
                                            ->schema([
                                                TextEntry::make('peranPanitia.peran_panitia') // Sesuai key array
                                                    ->label('Peran')
                                                    ->weight('bold')
                                                    ->icon('heroicon-m-identification'),

                                                Grid::make(2)->schema([
                                                    // Level 3: Aktor
                                                    RepeatableEntry::make('aktorPanitiaFrekuensi')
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
                        // Tab::make('Daftar Materi')
                        //     ->icon($statusMateri['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                        //     ->iconPosition(IconPosition::After)
                        //     ->schema([
                        //         EmptyState::make('materi_state')
                        //             ->heading($statusMateri['data'])
                        //             ->description($statusMateri['is_found'] ? 'Data materi sudah tersedia.' : 'Belum ada materi untuk event ini.')
                        //             ->icon($statusMateri['icon'])
                        //             ->visible(fn() => ! $statusMateri['is_found'])
                        //             ->footer([
                        //                 Action::make('actionMateri')
                        //                     ->label('Tambah Data')
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarMateri', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ]))
                        //                     ->color($statusMateri['color'])
                        //                     ->icon('heroicon-m-plus'),
                        //             ]),
                        //         Section::make('Informasi materi event')
                        //             ->visible(fn() => $statusMateri['is_found'])
                        //             ->collapsible()
                        //             ->collapsed()
                        //             ->description('Daftar materi event.')
                        //             ->headerActions([
                        //                 Action::make('edit_materi')
                        //                     ->label('Edit Materi')
                        //                     ->icon('heroicon-m-pencil-square')
                        //                     ->visible(function ($record) {
                        //                         return $record->daftarMateri()->exists();
                        //                     })
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarMateri', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ])),
                        //             ])
                        //             ->schema([
                        //                 RepeatableEntry::make('daftarMateri')
                        //                     ->hiddenLabel()
                        //                     ->table([
                        //                         TableColumn::make('Materi'),
                        //                         TableColumn::make('Deskripsi'),
                        //                     ])
                        //                     ->schema([
                        //                         TextEntry::make('materi'),
                        //                         TextEntry::make('deskripsi')
                        //                             ->multiLineFormat(),
                        //                         // RepeatableEntry::make('tujuanMateri')
                        //                         //     ->table([
                        //                         //         TableColumn::make('Tujuan'),
                        //                         //         TableColumn::make('Keterangan tambahan'),
                        //                         //     ])
                        //                         //     ->schema([
                        //                         //         TextEntry::make('tujuan'),
                        //                         //         TextEntry::make('karakter')
                        //                         //     ]),
                        //                     ]),
                        //             ]),
                        //     ]),
                        // Tab::make('Daftar SDM Non Panitia')
                        //     ->icon($statusSdm['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                        //     ->iconPosition(IconPosition::After)
                        //     ->schema([
                        //         EmptyState::make('panitia_state')
                        //             ->heading($statusSdm['data'])
                        //             ->description($statusSdm['is_found'] ? 'Data sdm non panitia sudah dikonfigurasi.' : 'Mulai dengan menambahkan data sdm non panitia.')
                        //             ->icon($statusSdm['icon'])
                        //             ->visible(fn() => ! $statusSdm['is_found'])
                        //             ->footer([
                        //                 Action::make('actionPanitia')
                        //                     ->label($statusSdm['is_found'] ? 'Lihat Data' : 'Tambah Data')
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editSdmNonPanitia', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ]))
                        //                     ->color($statusSdm['color'])
                        //                     ->icon($statusSdm['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                        //             ]),
                        //         Section::make('Informasi SDM Non Panitia')
                        //             ->collapsible()
                        //             ->collapsed()
                        //             ->visible(fn() => $statusSdm['is_found'])
                        //             ->description('Daftar sdm non panitia berdasarkan tanggal pelaksanaan event.')
                        //             ->headerActions([
                        //                 Action::make('edit_sdm')
                        //                     ->label('Edit SDM')
                        //                     ->icon('heroicon-m-pencil-square')
                        //                     ->visible(function ($record) {
                        //                         return $record->daftarSdmNonPanitia()->exists();
                        //                     })
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editSdmNonPanitia', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ])),
                        //             ])
                        //             ->schema([
                        //                 RepeatableEntry::make('daftarSdmNonPanitia') // Sesuai key array di state()
                        //                     ->hiddenLabel()
                        //                     ->contained(true)
                        //                     ->schema([
                        //                         TextEntry::make('peran') // Sesuai key array
                        //                             ->label('Peran')
                        //                             ->weight('bold')
                        //                             ->icon('heroicon-m-identification'),

                        //                         Grid::make(2)->schema([
                        //                             // Level 3: Aktor
                        //                             RepeatableEntry::make('aktorSdmBukanPanitia')
                        //                                 ->label('Nama')
                        //                                 ->schema([
                        //                                     TextEntry::make('nama')
                        //                                         ->hiddenLabel()
                        //                                         ->icon('heroicon-m-user'),
                        //                                 ])->grid(1)->columnSpan(1),

                        //                             // Level 3: Tugas
                        //                             Section::make('Tugas')
                        //                                 ->collapsible()
                        //                                 ->schema([
                        //                                     TextEntry::make('tugas')
                        //                                         ->hiddenLabel()
                        //                                         ->multiLineFormat(),
                        //                                 ]),
                        //                         ]),
                        //                     ]),
                        //             ]),
                        //     ]),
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
                        // Tab::make('Daftar Kebutuhan')
                        //     ->icon($statusKebutuhan['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                        //     ->iconPosition(IconPosition::After)
                        //     ->schema([
                        //         EmptyState::make('kebutuhan_state')
                        //             ->heading($statusKebutuhan['data'])
                        //             ->description($statusKebutuhan['is_found'] ? 'Data kebutuhan event sudah dikonfigurasi.' : 'Mulai dengan menambahkan data kebutuhan event.')
                        //             ->icon($statusKebutuhan['icon'])
                        //             ->visible(fn() => ! $statusKebutuhan['is_found'])
                        //             ->footer([
                        //                 Action::make('actionPanitia')
                        //                     ->label($statusKebutuhan['is_found'] ? 'Lihat Data' : 'Tambah Data')
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarKebutuhan', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ]))
                        //                     ->color($statusKebutuhan['color'])
                        //                     ->icon($statusKebutuhan['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                        //             ]),

                        //         Section::make('Informasi Kebutuhan Event')
                        //             ->visible(fn() => $statusKebutuhan['is_found'])
                        //             ->description('Rincian daftar kebutuhan yang diperlukan untuk event ini.')
                        //             ->collapsible()
                        //             ->collapsed()
                        //             ->headerActions([
                        //                 Action::make('edit_kebutuhan')
                        //                     ->label('Edit kebutuhan event')
                        //                     ->icon('heroicon-m-pencil-square')
                        //                     ->visible(fn($record) => $record->kebutuhanEvent()->exists())
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarKebutuhan', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ])),
                        //             ])
                        //             ->schema([
                        //                 Tabs::make('Tabs')
                        //                     ->tabs([
                        //                         Tab::make('Kebutuhan terkait budget item')
                        //                             ->schema([
                        //                                 TextEntry::make('budget.total_budget') // 1. Targetkan langsung ke key spesifik
                        //                                     ->label('Total budget event')
                        //                                     ->weight('bold')
                        //                                     ->default('Rp 0')
                        //                                     ->color('primary'),
                        //                                 RepeatableEntry::make('budget.kategoriGroupedDetail')
                        //                                     ->hiddenLabel()
                        //                                     ->schema([
                        //                                         ...static::getBudgetTableSchemaWithKebutuhan(),
                        //                                     ])
                        //                                     ->contained(false),
                        //                             ]),
                        //                         Tab::make('Kebutuhan tidak terkait budget item')
                        //                             ->schema([
                        //                                 RepeatableEntry::make('kebutuhanEvent')
                        //                                     ->hiddenLabel()
                        //                                     ->schema([
                        //                                         Grid::make(2)->schema([
                        //                                             TextEntry::make('penyedia_kebutuhan')
                        //                                                 ->label('Nama Penyedia')
                        //                                                 ->placeholder('Contoh: PT ABC / Sarpras')
                        //                                                 ->columnSpanFull(),
                        //                                         ]),

                        //                                         RepeatableEntry::make('rincianKebutuhanEvent')
                        //                                             ->hiddenLabel()
                        //                                             ->schema([

                        //                                                 Grid::make(12)->schema([

                        //                                                     TextEntry::make('item_kebutuhan')
                        //                                                         ->label('Nama Item')
                        //                                                         ->placeholder('Contoh: ATK / Konsumsi')
                        //                                                         ->columnSpan(6),

                        //                                                     TextEntry::make('klasifikasiKebutuhan.klasifikasi_kebutuhan')
                        //                                                         ->label('Klasifikasi')
                        //                                                         ->columnSpan(6),

                        //                                                     TextEntry::make('jumlah')
                        //                                                         ->label('Jumlah')
                        //                                                         ->numeric()
                        //                                                         ->default(1)
                        //                                                         ->columnSpan(3),

                        //                                                     TextEntry::make('satuanKuantitas.satuan_kuantitas')
                        //                                                         ->label('Satuan')
                        //                                                         ->columnSpan(3),

                        //                                                     TextEntry::make('tanggal_mulai_dibutuhkan')
                        //                                                         ->label('Mulai Dibutuhkan')
                        //                                                         ->date('d M Y')
                        //                                                         ->columnSpan(3),

                        //                                                     TextEntry::make('tanggal_selesai_dibutuhkan')
                        //                                                         ->label('Selesai Dibutuhkan')
                        //                                                         ->date('d M Y')
                        //                                                         ->columnSpan(3),
                        //                                                 ]),
                        //                                             ]),
                        //                                     ])
                        //                                     ->columnSpanFull(),
                        //                             ]),
                        //                     ])
                        //                     ->columnSpanFull(),
                        //             ]),

                        //     ]),
                        // Tab::make('Rundown event')
                        //     ->icon($statusRundown['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                        //     ->iconPosition(IconPosition::After)
                        //     ->schema([
                        //         EmptyState::make('rundown_state')
                        //             ->heading($statusRundown['data'])
                        //             ->description($statusRundown['is_found'] ? 'Data rundown sudah dikonfigurasi.' : 'Mulai dengan menambahkan rundown.')
                        //             ->icon($statusRundown['icon'])
                        //             ->visible(fn() => ! $statusRundown['is_found'])
                        //             ->footer([
                        //                 Action::make('actionRundown')
                        //                     ->label($statusRundown['is_found'] ? 'Lihat Data' : 'Tambah Data')
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editRundown', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ]))
                        //                     ->color($statusRundown['color'])
                        //                     ->icon($statusRundown['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                        //             ]),
                        //         Section::make('Informasi Event Rundown')
                        //             ->visible(fn() => $statusRundown['is_found'])
                        //             ->collapsible()
                        //             ->collapsed()
                        //             ->contained()
                        //             ->description('Event rundown.')
                        //             ->headerActions([
                        //                 Action::make('edit_rundown')
                        //                     ->label('Edit Rundown')
                        //                     ->icon('heroicon-m-pencil-square')
                        //                     ->visible(function ($record) {
                        //                         return $record->rundownEvent()->exists();
                        //                     })
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editRundown', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ])),
                        //             ])
                        //             ->schema([
                        //                 RepeatableEntry::make('rundownEvent')
                        //                     ->hiddenLabel()
                        //                     ->table([
                        //                         TableColumn::make('Tanggal'),
                        //                         TableColumn::make('Jam mulai'),
                        //                         TableColumn::make('Jam selesai'),
                        //                         TableColumn::make('Aktivitas'),
                        //                         TableColumn::make('Daftar materi'),
                        //                         TableColumn::make('PIC'),
                        //                         TableColumn::make('Lokasi'),
                        //                         TableColumn::make('Keterangan'),
                        //                     ])
                        //                     ->schema([
                        //                         TextEntry::make('tanggal')
                        //                             ->label('Tanggal')
                        //                             ->date('d M Y'),

                        //                         TextEntry::make('jam_mulai')
                        //                             ->label('Mulai')
                        //                             ->date('H:i'),

                        //                         TextEntry::make('jam_selesai')
                        //                             ->label('Selesai')
                        //                             ->date('H:i'),
                        //                         TextEntry::make('aktivitas')
                        //                             ->multiLineFormat()
                        //                             ->label('Aktivitas')
                        //                             ->placeholder('Contoh: Pembukaan acara'),

                        //                         TextEntry::make('daftarMateri.materi')
                        //                             ->label('Materi')
                        //                             ->wrap()
                        //                             ->multiLineFormat(),
                        //                         TextEntry::make('PIC')
                        //                             ->wrap()
                        //                             ->label('PIC'),

                        //                         TextEntry::make('lokasi')
                        //                             ->label('Lokasi')
                        //                             ->placeholder('Contoh: Aula utama'),

                        //                         TextEntry::make('keterangan')
                        //                             ->label('Keterangan')
                        //                     ]),
                        //             ])
                        //     ]),
                    ])
                    ->columnSpanFull(),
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
