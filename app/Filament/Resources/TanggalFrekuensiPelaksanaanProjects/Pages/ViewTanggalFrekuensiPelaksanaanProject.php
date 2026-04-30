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
use App\Enums\FasePerencanaan;

class ViewTanggalFrekuensiPelaksanaanProject extends ViewRecord
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;
    protected int $idEvent;
    protected int $id;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $this->idEvent = $record->id_tanggal_pelaksanaan_kegiatan;
        $this->id = $record->id;

        $record->syncOriginal();

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat_event')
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
        $countPanitia = $currentRecord->panitiaEvent()->count();
        $countMateri = $currentRecord->daftarMateri()->count();
        $countDaftarSdm = $currentRecord->daftarSdmNonPanitia()->count();
        $countKebutuhan = $currentRecord->kebutuhanEvent()->count();
        $countRundown = $currentRecord->rundownEvent()->count();
        // $countTujuan = $currentRecord->tujuanEvent()->count();


        // 3. Dapatkan Status & URL
        $statusPanitia = $this->getStatusUrlAndIcon($countPanitia);
        $statusMateri = $this->getStatusUrlAndIcon($countMateri);
        $statusSdm = $this->getStatusUrlAndIcon($countDaftarSdm);
        $statusKebutuhan = $this->getStatusUrlAndIcon($countKebutuhan);
        $statusRundown = $this->getStatusUrlAndIcon($countRundown);
        // $statusTujuan = $this->getStatusUrlAndIcon($countTujuan);


        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Event')
                            ->badge(
                                function ($record) {
                                    return $record->tanggalPelaksanaanKegiatan->catatanEvent()
                                        ->where('fase_perencanaan', FasePerencanaan::EVENT)
                                        ->whereNot('created_by', auth()->user()->id)->count();
                                }
                            )
                            ->badgeColor('info')
                            ->badgeTooltip(function () {
                                return "Ada catatan";
                            })
                            ->schema([
                                Section::make('Event')
                                    ->heading(function ($record) {
                                        return $record->tanggalPelaksanaanKegiatan->nama_kegiatan;
                                    })
                                    ->headerActions([
                                        Action::make('edit_event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                if (! auth()->user()->hasRole('PIC')) {
                                                    return false;
                                                }
                                                return true;
                                            })
                                            ->label('Edit tanggal')
                                            ->button()

                                            ->url(function () {
                                                return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
                                            }),
                                        Action::make('add_notes_event')
                                            ->fillForm(fn($record): array => [
                                                'catatanEvent' => $record->tanggalPelaksanaanKegiatan->catatanEvent()
                                                    ->where('fase_perencanaan', FasePerencanaan::EVENT)
                                                    ->where('created_by', auth()->user()->id)
                                                    ->get()
                                                    ->map(fn($item) => [
                                                        'catatan' => $item->catatan,
                                                        'created_by' => $item->created_by,
                                                        'fase_perencanaan' => $item->fase_perencanaan
                                                    ])
                                                    ->toArray(),
                                            ])
                                            ->color('gray')
                                            ->label('Tambah atau lihat catatan')
                                            ->icon('heroicon-m-pencil-square')
                                            ->button()
                                            ->requiresConfirmation()
                                            ->modalWidth('4xl')
                                            ->schema([
                                                RepeatableEntry::make('createdCatatan')
                                                    ->label('Catatan yang dibuat')
                                                    ->getStateUsing(
                                                        fn($record): array =>
                                                        $record->tanggalPelaksanaanKegiatan->catatanEvent()
                                                            ->where('fase_perencanaan', FasePerencanaan::EVENT)
                                                            ->get()
                                                            ->map(fn($item) => [
                                                                'catatan' => $item->catatan,
                                                                'created_by' => $item->user?->name ?? 'User Tidak Ditemukan',
                                                                'created_at' => $item->created_at,
                                                            ])
                                                            ->toArray()
                                                    )
                                                    ->table([
                                                        TableColumn::make('Catatan'),
                                                        TableColumn::make('Dibuat oleh'),
                                                        TableColumn::make('Dibuat tanggal')
                                                    ])
                                                    ->schema([
                                                        TextEntry::make('catatan')
                                                            ->label('Catatan event')
                                                            ->multiLineFormat(),
                                                        TextEntry::make('created_by'),
                                                        TextEntry::make('created_at')
                                                    ]),
                                                Repeater::make('catatanEvent')
                                                    ->reorderable(false)
                                                    ->hiddenLabel()
                                                    ->collapsible()
                                                    ->collapsed()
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
                                                        Hidden::make('created_by')
                                                            ->default(function () {
                                                                return auth()->user()->id;
                                                            }),
                                                        Hidden::make('fase_perencanaan')
                                                            ->default(function () {
                                                                return FasePerencanaan::EVENT;
                                                            }),
                                                        Textarea::make('catatan')
                                                            ->label('Catatan event')
                                                            ->rows(3)
                                                            ->required(),
                                                    ]),
                                            ])
                                            ->modalHeading('Catatan event')
                                            ->action(function (array $data, $record): void {
                                                if (! empty($data['catatanEvent'])) {
                                                    // 1. Hapus catatan lama agar tidak duplikat
                                                    $record->tanggalPelaksanaanKegiatan->catatanEvent()
                                                        ->where('fase_perencanaan', FasePerencanaan::EVENT)
                                                        ->where('created_by', auth()->user()->id)
                                                        ->delete();

                                                    // 2. Simpan ulang semua catatan dari repeater
                                                    $record->tanggalPelaksanaanKegiatan->catatanEvent()->createMany($data['catatanEvent']);
                                                } else {
                                                    // Jika user menghapus semua repeater, hapus juga di database
                                                    $record->tanggalPelaksanaanKegiatan->catatanEvent()
                                                        ->where('fase_perencanaan', FasePerencanaan::EVENT)
                                                        ->where('created_by', auth()->user()->id)
                                                        ->delete();
                                                }
                                                Notification::make()
                                                    ->title('Catatan berhasil diperbarui')
                                                    ->success()
                                                    ->send();
                                            })
                                            ->closeModalByClickingAway(false),
                                    ])
                                    ->collapsible()
                                    ->schema([
                                        Group::make()
                                            ->schema([
                                                TextEntry::make('id')
                                                    ->hidden(),
                                                TextEntry::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                                                    ->label('Event'),
                                                TextEntry::make('employee.nama')
                                                    ->placeholder('Tidak diset')
                                                    ->label('PIC Event'),
                                                TextEntry::make('lokasi_kegiatan')
                                                    ->placeholder('Tidak diset')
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
                        // Tab::make('Tujuan event')
                        //     ->badge(
                        //         function ($record) {
                        //             return $record->catatanEvent()->where('fase_perencanaan', FasePerencanaan::TUJUAN_EVENT)->whereNot('created_by', auth()->user()->id)->count();
                        //         }
                        //     )
                        //     ->badgeColor('info')
                        //     ->badgeTooltip(function () {
                        //         return "Ada catatan";
                        //     })

                        //     ->visible(function ($record) {
                        //         return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat tujuan event')->count() > 0;
                        //     })
                        //     ->icon($statusTujuan['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                        //     ->iconPosition(IconPosition::After)
                        //     ->schema([
                        //         EmptyState::make('tujuan_state')
                        //             ->heading($statusTujuan['data'])
                        //             ->description($statusTujuan['is_found'] ? 'Tujuan event sudah dibuat.' : 'Mulai dengan menambahkan data tujuan event.')
                        //             ->icon($statusTujuan['icon'])
                        //             ->visible(fn() => ! $statusTujuan['is_found'])
                        //             ->footer([
                        //                 Action::make('actionPanitia')
                        //                     ->visible(function () {
                        //                         return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
                        //                     })
                        //                     ->label($statusTujuan['is_found'] ? 'Lihat Data' : 'Tambah Data')
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editTujuan', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ]))
                        //                     ->color($statusTujuan['color'])
                        //                     ->icon($statusTujuan['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                        //             ]),
                        //         Section::make('Tujuan event')
                        //             ->collapsible()
                        //             // ->collapsed()
                        //             ->visible(fn() => $statusTujuan['is_found'])
                        //             ->headerActions([
                        //                 Action::make('edit_tujuan')
                        //                     ->hidden(auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))
                        //                     ->visible(function ($record) {
                        //                         // 1. Cek Role: Jika bukan PIC, langsung sembunyikan (return false)
                        //                         if (! auth()->user()->hasRole('PIC')) {
                        //                             return false;
                        //                         }

                        //                         // 2. Cek apakah relasi approvalProposal sudah ada di database
                        //                         $hasProposal = $record->approvalProposal()->exists();

                        //                         // Jika belum ada proposal sama sekali (null), tampilkan tombol
                        //                         if (! $hasProposal) {
                        //                             return true;
                        //                         }

                        //                         // 3. Jika proposal sudah ada, cek langsung ke database apakah statusnya Reject
                        //                         // Catatan: Laravel otomatis mendeteksi Enum pada whereIn, jadi tidak perlu 
                        //                         return $record->approvalProposal()
                        //                             ->whereIn('status_approved', [
                        //                                 StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                        //                                 StatusApprovalProposal::DIREJECT_FINANCE,
                        //                             ])
                        //                             ->exists();
                        //                     })
                        //                     ->label('Edit tujuan event')
                        //                     ->icon('heroicon-m-pencil-square')
                        //                     ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editTujuan', [
                        //                         'record' => $idTanggalPelaksanaanKegiatan,
                        //                     ])),
                        //                 Action::make('add_notes_tujuan')
                        //                     ->fillForm(fn(TanggalPelaksanaanKegiatan $record): array => [
                        //                         'catatanEvent' => $record->catatanEvent()
                        //                             ->where('fase_perencanaan', FasePerencanaan::TUJUAN_EVENT)
                        //                             ->where('created_by', auth()->user()->id)
                        //                             ->get()
                        //                             ->map(fn($item) => [
                        //                                 'catatan' => $item->catatan,
                        //                             ])
                        //                             ->toArray(),
                        //                     ])
                        //                     ->color('gray')
                        //                     ->label('Tambah atau lihat catatan')
                        //                     ->icon('heroicon-m-pencil-square')
                        //                     ->button()
                        //                     ->requiresConfirmation()
                        //                     ->modalWidth('4xl')
                        //                     ->schema([
                        //                         RepeatableEntry::make('createdCatatan')
                        //                             ->label('Catatan yang dibuat')
                        //                             ->getStateUsing(
                        //                                 fn(TanggalPelaksanaanKegiatan $record): array =>
                        //                                 $record->catatanEvent()
                        //                                     ->where('fase_perencanaan', FasePerencanaan::TUJUAN_EVENT)
                        //                                     ->get()
                        //                                     ->map(fn($item) => [
                        //                                         'catatan' => $item->catatan,
                        //                                         'created_by' => $item->user?->name ?? 'User Tidak Ditemukan',
                        //                                         'created_at' => $item->created_at,
                        //                                     ])
                        //                                     ->toArray()
                        //                             )
                        //                             ->table([
                        //                                 TableColumn::make('Catatan'),
                        //                                 TableColumn::make('Dibuat oleh'),
                        //                                 TableColumn::make('Dibuat tanggal')
                        //                             ])
                        //                             ->schema([
                        //                                 TextEntry::make('catatan')
                        //                                     ->label('Catatan event')
                        //                                     ->multiLineFormat(),
                        //                                 TextEntry::make('created_by'),
                        //                                 TextEntry::make('created_at')
                        //                             ]),
                        //                         Repeater::make('catatanEvent')
                        //                             ->reorderable(false)
                        //                             ->hiddenLabel()
                        //                             ->collapsible()
                        //                             ->cloneable()
                        //                             ->addActionLabel('Tambah Catatan')
                        //                             ->live(true)
                        //                             ->itemLabel(function (array $state): string {
                        //                                 $catatan = 'Catatan event';
                        //                                 if (! empty($state['catatan'])) {
                        //                                     $catatan = $state['catatan'];
                        //                                 }

                        //                                 return $catatan;
                        //                             })
                        //                             ->schema([
                        //                                 Hidden::make('created_by')
                        //                                     ->default(function () {
                        //                                         return auth()->user()->id;
                        //                                     }),
                        //                                 Hidden::make('fase_perencanaan')
                        //                                     ->default(function () {
                        //                                         return FasePerencanaan::TUJUAN_EVENT;
                        //                                     }),
                        //                                 Textarea::make('catatan')
                        //                                     ->label('Catatan event')
                        //                                     ->rows(3)
                        //                                     ->required(),
                        //                             ]),
                        //                     ])
                        //                     ->modalHeading('Catatan tujuan event')
                        //                     ->action(function (array $data, TanggalPelaksanaanKegiatan $record): void {
                        //                         if (! empty($data['catatanEvent'])) {
                        //                             // 1. Hapus catatan lama agar tidak duplikat
                        //                             $record->catatanEvent()
                        //                                 ->where('fase_perencanaan', FasePerencanaan::TUJUAN_EVENT)
                        //                                 ->where('created_by', auth()->user()->id)
                        //                                 ->delete();

                        //                             // 2. Simpan ulang semua catatan dari repeater
                        //                             $record->catatanEvent()->createMany($data['catatanEvent']);
                        //                         } else {
                        //                             // Jika user menghapus semua repeater, hapus juga di database
                        //                             $record->catatanEvent()
                        //                                 ->where('fase_perencanaan', FasePerencanaan::TUJUAN_EVENT)
                        //                                 ->where('created_by', auth()->user()->id)
                        //                                 ->delete();
                        //                         }
                        //                         Notification::make()
                        //                             ->title('Catatan berhasil diperbarui')
                        //                             ->success()
                        //                             ->send();
                        //                     })
                        //                     ->closeModalByClickingAway(false),
                        //             ])
                        //             ->schema([
                        //                 RepeatableEntry::make('programKerja.outcome')
                        //                     ->hiddenLabel()
                        //                     ->table([
                        //                         TableColumn::make('Outcome'),
                        //                     ])
                        //                     ->schema([
                        //                         TextEntry::make('outcome')->label('Outcome project'),
                        //                     ])
                        //                     ->placeholder('Project tidak memiliki outcome'),
                        //                 RepeatableEntry::make('tujuanEvent')
                        //                     ->hiddenLabel()
                        //                     ->table([
                        //                         TableColumn::make('Tujuan event'),
                        //                     ])
                        //                     ->schema([
                        //                         TextEntry::make('tujuan_event')
                        //                             ->hiddenLabel(),
                        //                     ]),
                        //                 RepeatableEntry::make('karakterSpiritualEvent')
                        //                     ->hiddenLabel()
                        //                     ->visible(function ($record) {
                        //                         return $record->karakterSpiritualEvent()->exists();
                        //                     })
                        //                     ->table([
                        //                         TableColumn::make('Karakter yang dituju'),
                        //                     ])
                        //                     ->schema([
                        //                         TextEntry::make('tujuanKarakterSpiritual.tujuan')
                        //                             ->hiddenLabel(),
                        //                     ]),
                        //             ]),
                        //     ]),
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
                                                return $record->panitiaEvent()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editPanitia', [
                                                'record' => $this->record->id,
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
                                            ->label('Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarMateri', [
                                                'record' => $this->record->id,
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
                                            ->label('Edit Materi')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->daftarMateri()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarMateri', [
                                                'record' => $this->record->id,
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
                                            ->label($statusSdm['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editSdmNonPanitia', [
                                                'record' => $this->record->id,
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
                                            ->label('Edit SDM')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->daftarSdmNonPanitia()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editSdmNonPanitia', [
                                                'record' => $this->record->id,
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
                                            ->label($statusKebutuhan['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarKebutuhan', [
                                                'record' => $this->record->id,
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
                                            ->label('Edit kebutuhan event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn($record) => $record->kebutuhanEvent()->exists())
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarKebutuhan', [
                                                'record' => $this->record->id,
                                            ])),
                                    ])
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
                                            ->label($statusRundown['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editRundown', [
                                                'record' => $this->record->id,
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
                                            ->label('Edit Rundown')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->rundownEvent()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editRundown', [
                                                'record' => $this->record->id,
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
                    ->vertical()
                    ->contained(false),
            ]);
    }
}
