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
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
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
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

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
        if (auth()->user()->hasRole(['KEUANGAN', 'KEPALA_UNIT'])) {
            $this->activeRelationManager = '0';
        } else {
            $this->activeRelationManager = '1';
        }
    }

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idEvent = $record->id;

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
            Action::make('submit_event_kepala_unit')
                ->button()
                ->label('Approve dan Ajukan event')
                ->color('info')
                ->visible(function ($record) {
                    return auth()->user()->hasRole('KEPALA_UNIT') && $record->whereHas('approvalProposal', function ($q) {
                        $q->where('status_approved', StatusApprovalProposal::DIAJUKAN);
                    })->exists();
                })
                ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                ->tooltip('Approve dan ajukan event ke Finance & Operation')
                ->requiresConfirmation()
                ->modalDescription('Approve dan ajukan event ke Finance & Operation')
                ->action(function ($record) {
                    $status = StatusApprovalProposal::DIAJUKAN_KE_FINANCE;
                    if (!$record->anggaranProgramKerja()->exists()) {
                        $status = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
                    }
                    $data = [
                        'status_approved' => $status,
                        'stamp_diapprove_kepala_unit' => now()
                    ];

                    // Buat data approval
                    $record->approvalProposal()->update($data);

                    // Kirim notifikasi sukses
                    Notification::make()
                        ->title('Berhasil!')
                        ->body('Proposal berhasil diajukan ke Finance & Operation.')
                        ->success()
                        ->send();
                }),

            Action::make('submit_event_unit')
                ->label('Approve dan Ajukan event (Eskalasi)')
                ->color('info')
                ->button()
                ->requiresConfirmation()
                ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                ->tooltip('Approve dan ajukan event ke Finance & Operation')
                ->modalDescription('Apakah Anda yakin ingin mengambil alih approval dan mengajukan event ini ke Finance & Operation?')
                ->visible(function ($record) {
                    // 1. Cek Role: Hanya user dengan role 'UNIT' (Deputy Head) yang bisa melihat
                    if (!auth()->user()->hasRole('UNIT')) {
                        return false;
                    }

                    // 2. Cek Status: Hanya muncul jika statusnya masih DIAJUKAN
                    // (Mencegah tombol muncul di proposal yang sudah direject atau diapprove)
                    if ($record->status_approval !== StatusApprovalProposal::DIAJUKAN) {
                        return false;
                    }

                    // 3. Cek SLA 5 Hari Kerja: Tombol HANYA muncul jika sudah terlewat batas waktu
                    if (empty($record->stamp_diajukan_ke_kepala_unit)) {
                        return false; // Jaga-jaga jika stamp kosong
                    }

                    // Ambil data libur dari cache (yang sudah di-set di method table column sebelumnya)
                    $holidayDates = Cache::get('holiday_dates_array', []);

                    $deadline = Carbon::parse($record->stamp_diajukan_ke_kepala_unit);
                    $daysAdded = 0;

                    while ($daysAdded < 5) {
                        $deadline->addDay();
                        if (!$deadline->isWeekend() && !in_array($deadline->format('Y-m-d'), $holidayDates)) {
                            $daysAdded++;
                        }
                    }
                    $deadline->endOfDay();

                    // Mengembalikan nilai true (muncul) HANYA jika waktu sekarang melewati deadline
                    return now()->isAfter($deadline);
                })
                ->action(function ($record) {
                    $status = StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT;
                    if (!$record->anggaranProgramKerja()->exists()) {
                        $status = StatusApprovalProposal::DIAPPROVE_UNIT;
                    }
                    $data = [
                        'status_approved' => $status,
                        'stamp_diapprove_kepala_unit' => now(),
                        'stamp_waktu_under_review' => now(),
                    ];

                    // Buat data approval
                    $record->update($data);

                    // Kirim notifikasi sukses
                    Notification::make()
                        ->title('Eskalasi Berhasil!')
                        ->body('Proposal telah diambil alih dan berhasil diajukan ke Finance & Operation.')
                        ->success()
                        ->send();
                }),
            Action::make('ApproveKeuangan')
                ->label('Approve')
                ->icon('heroicon-o-check-circle') // Tambahan icon agar lebih menarik
                ->visible(function ($record) {
                    return auth()->user()->hasRole(['KEUANGAN'])
                        && $record->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', [StatusApprovalProposal::DIAJUKAN_KE_FINANCE, StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT]);
                        })->exists();
                })
                ->button()
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Approve event budget')
                ->action(function ($record) {
                    $record->approvalProposal()->update([
                        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                        'stamp_waktu_approved' => now(),
                    ]);

                    Notification::make()
                        ->title('Event berhasil diapprove')
                        ->success()
                        ->send();
                })
                ->closeModalByClickingAway(false)
                ->successRedirectUrl(url('admin/approved-event')),
            // Action::make('RejectKeuangan')
            //     ->visible(function () {
            //         return auth()->user()->hasRole(['KEUANGAN'])
            //             && $this->getOwnerRecord()->approvalProposal()->exists();
            //     })
            //     ->button()
            //     ->color('danger')
            //     ->requiresConfirmation()
            //     ->modalHeading('Reject event budget')
            //     ->action(function () {
            //         $this->getOwnerRecord()->approvalProposal()->update([
            //             'status_approved' => StatusApprovalProposal::DIREJECT,
            //             'stamp_waktu_under_review' => null,
            //             'status_under_review' => StatusApprovalProposal::DIREJECT
            //         ]);

            //         Notification::make()
            //             ->title('Event budget berhasil direject')
            //             ->success()
            //             ->send();
            //     })
            //     ->closeModalByClickingAway(false)
            //     ->successRedirectUrl(url('admin/approval-proposals')),
            Action::make('lihat_project')
                ->label('Lihat project')
                ->color('gray')
                ->url(function () {
                    return ProgramKerjaResource::getUrl('view', ['record' => $this->getRecord()->id_program_kerja]);
                }),

            Action::make('disubmit')
                ->label(function ($record) {
                    // Ambil nilai status dari relasi
                    $status = $record->approvalProposal?->status_approved;

                    // Jika status_approved sudah otomatis di-cast menjadi Enum di Model
                    if ($status instanceof StatusApprovalProposal) {
                        return $status->getLabel();
                    }

                    // Jika berupa integer, kita parse menggunakan tryFrom()
                    return StatusApprovalProposal::tryFrom($status)?->getLabel() ?? 'Belum Diajukan';
                })
                ->color(function ($record) {
                    $status = $record->approvalProposal?->status_approved;

                    if ($status instanceof StatusApprovalProposal) {
                        return $status->getColor();
                    }

                    return StatusApprovalProposal::tryFrom($status)?->getColor() ?? 'gray';
                })
                ->visible(function ($record) {
                    return $record->approvalProposal()->exists();
                })
                ->disabled(),

            Action::make('submit_event')
                ->label('Submit proposal event')
                ->color('info')
                ->visible(fn($record) => !$record->approvalProposal()->exists() && $record->updateAnggaranProgramKerja()->exists())
                ->requiresConfirmation()
                ->tooltip(function ($record) {
                    $reason = $record->getSubmitBlockReason();
                    return $reason ?? 'Klik untuk submit proposal';
                })
                ->disabled(fn($record) => $record->getSubmitBlockReason() !== null)
                ->action(function ($record) {
                    if ($record->approvalProposal()->exists()) {
                        Notification::make()
                            ->title('Gagal Submit')
                            ->body('Proposal ini sudah disubmit sebelumnya.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $record->approvalProposal()->create([
                        'id_program_kerja' => $record->id_program_kerja,
                        'stamp_diajukan_ke_kepala_unit' => now(),
                        'status_approved' => StatusApprovalProposal::DIAJUKAN,
                    ]);

                    Notification::make()
                        ->title('Berhasil!')
                        ->body('Proposal berhasil disubmit.')
                        ->success()
                        ->send();
                })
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
        return 'Perencanaan Event';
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
        $countRundown = $currentRecord->rundownTanggal()->count();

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
                    ->contained(false)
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
                                                    // ->collapsed()
                                                    ->collapsible()
                                                    ->headerActions([
                                                        Action::make('edit_event')
                                                            ->visible(function () {
                                                                return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
                                                            })
                                                            ->label('Edit event')
                                                            ->button()

                                                            ->url(function () {
                                                                return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
                                                            }),

                                                        // Action::make('submit_event')
                                                        //     ->hidden(function () {
                                                        //         return auth()->user()->hasRole(['KEUANGAN']);
                                                        //     })
                                                        //     ->color('info')
                                                        //     ->label('Submit event')
                                                        //     ->button()
                                                        //     ->hidden(function () {
                                                        //         return auth()->user()->hasRole(['KEUANGAN']);
                                                        //     })
                                                        //     ->action(function () use ($idProject, $idTanggalPelaksanaanKegiatan) {
                                                        //         return redirect()->route('submit.perencanaan', ['idProject' => $idProject, 'idEvent' => $idTanggalPelaksanaanKegiatan]);
                                                        //     }),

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
                                                                return $record->whereIn('frekuensi', [
                                                                    StatusFrekuensi::Bulanan,
                                                                    StatusFrekuensi::Bulan2,
                                                                    StatusFrekuensi::Kuartal
                                                                ]);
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
                                                        Group::make()
                                                            ->visible(function (TanggalPelaksanaanKegiatan $record) {
                                                                return $record->whereIn('frekuensi', [
                                                                    StatusFrekuensi::Bulanan,
                                                                    StatusFrekuensi::Bulan2,
                                                                    StatusFrekuensi::Kuartal
                                                                ]);
                                                            })
                                                            ->schema([
                                                                RepeatableEntry::make('tanggalFrekuensiPelaksanaanProject')
                                                                    ->label('Tanggal pelaksaan')
                                                                    // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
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
                                                            ])->columnSpanFull(),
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
                                                    // ->collapsed()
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

                        Tab::make('Tujuan event')
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat tujuan event')->count() > 0;
                            })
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
                                            ->visible(function () {
                                                return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                                    // ->collapsed()
                                    ->visible(fn() => $statusTujuan['is_found'])
                                    ->headerActions([
                                        Action::make('edit_tujuan')
                                            ->hidden(function () {
                                                return !auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->count() > 0;
                            })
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
                                            ->visible(function () {
                                                return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                                    // ->collapsed()
                                    ->visible(fn() => $statusPanitia['is_found'])
                                    ->description('Daftar kepanitiaan berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_panitia')
                                            ->hidden(function () {
                                                return !auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar materi event')->count() > 0;
                            })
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
                                            ->visible(function () {
                                                return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                                    // ->collapsed()
                                    ->description('Daftar materi event.')
                                    ->headerActions([
                                        Action::make('edit_materi')
                                            ->hidden(function () {
                                                return !auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar SDM non panitia')->count() > 0;
                            })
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
                                            ->visible(function () {
                                                return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                                    // ->collapsed()
                                    ->visible(fn() => $statusSdm['is_found'])
                                    ->description('Daftar sdm non panitia berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_sdm')
                                            ->hidden(function () {
                                                return !auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar kebutuhan')->count() > 0;
                            })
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
                                            ->visible(function () {
                                                return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                                    // ->collapsed()
                                    ->headerActions([
                                        Action::make('edit_kebutuhan')
                                            ->hidden(function () {
                                                return !auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
                                            })
                                            ->label('Edit kebutuhan event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn($record) => $record->kebutuhanEvent()->exists())
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editDaftarKebutuhan', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('kebutuhanEvent')
                                            ->hiddenLabel()
                                            ->schema([
                                                Grid::make(2)
                                                    ->schema([
                                                        TextEntry::make('penyedia_kebutuhan')
                                                            ->label('Nama Penyedia')
                                                            ->placeholder('Contoh: PT ABC / Sarpras'),
                                                        TextEntry::make('tanggal_mulai_dibutuhkan')
                                                            ->label('Tanggal Dibutuhkan')
                                                            ->date('d M Y')
                                                    ]),

                                                RepeatableEntry::make('rincianKebutuhanEvent')
                                                    ->hiddenLabel()
                                                    ->table([
                                                        TableColumn::make('Jumlah'),
                                                        TableColumn::make('Kebutuhan'),
                                                        TableColumn::make('Durasi dibutuhkan (Hari)')
                                                    ])
                                                    ->schema([
                                                        TextEntry::make('jumlah')
                                                            ->numeric()
                                                            ->default(1)
                                                            ->label('Jumlah'),

                                                        TextEntry::make('item_kebutuhan')
                                                            ->label('Kebutuhan')
                                                            ->multiLineFormat()
                                                            ->placeholder('Contoh: ATK / Konsumsi'),
                                                        TextEntry::make('jumlah')
                                                            ->numeric()
                                                            ->label('Durasi dibutuhkan (Hari)'),
                                                    ]),
                                            ])
                                            ->columnSpanFull(),
                                    ])
                                // ->schema([
                                //     Tabs::make('Tabs')
                                //         ->tabs([
                                //             Tab::make('Kebutuhan terkait budget item')
                                //                 ->schema([
                                //                     TextEntry::make('budget.total_budget') // 1. Targetkan langsung ke key spesifik
                                //                         ->label('Total budget event')
                                //                         ->weight('bold')
                                //                         ->default('Rp 0')
                                //                         ->color('primary'),
                                //                     RepeatableEntry::make('budget.kategoriGroupedDetail')
                                //                         ->hiddenLabel()
                                //                         ->schema([
                                //                             ...static::getBudgetTableSchemaWithKebutuhan(),
                                //                         ])
                                //                         ->contained(false),
                                //                 ]),
                                //             Tab::make('Kebutuhan tidak terkait budget item')
                                //                 ->schema([
                                //                     RepeatableEntry::make('kebutuhanEvent')
                                //                         ->hiddenLabel()
                                //                         ->schema([
                                //                             Grid::make(2)->schema([
                                //                                 TextEntry::make('penyedia_kebutuhan')
                                //                                     ->label('Nama Penyedia')
                                //                                     ->placeholder('Contoh: PT ABC / Sarpras')
                                //                                     ->columnSpanFull(),
                                //                             ]),

                                //                             RepeatableEntry::make('rincianKebutuhanEvent')
                                //                                 ->hiddenLabel()
                                //                                 ->schema([

                                //                                     Grid::make(12)->schema([

                                //                                         TextEntry::make('item_kebutuhan')
                                //                                             ->label('Nama Item')
                                //                                             ->placeholder('Contoh: ATK / Konsumsi')
                                //                                             ->columnSpan(6),

                                //                                         TextEntry::make('klasifikasiKebutuhan.klasifikasi_kebutuhan')
                                //                                             ->label('Klasifikasi')
                                //                                             ->columnSpan(6),

                                //                                         TextEntry::make('jumlah')
                                //                                             ->label('Jumlah')
                                //                                             ->numeric()
                                //                                             ->default(1)
                                //                                             ->columnSpan(3),

                                //                                         TextEntry::make('satuanKuantitas.satuan_kuantitas')
                                //                                             ->label('Satuan')
                                //                                             ->columnSpan(3),

                                //                                         TextEntry::make('tanggal_mulai_dibutuhkan')
                                //                                             ->label('Mulai Dibutuhkan')
                                //                                             ->date('d M Y')
                                //                                             ->columnSpan(3),

                                //                                         TextEntry::make('tanggal_selesai_dibutuhkan')
                                //                                             ->label('Selesai Dibutuhkan')
                                //                                             ->date('d M Y')
                                //                                             ->columnSpan(3),
                                //                                     ]),
                                //                                 ]),
                                //                         ])
                                //                         ->columnSpanFull(),
                                //                 ]),
                                //         ])
                                //         ->columnSpanFull(),
                                // ]),

                            ]),
                        Tab::make('Rundown event')
                            ->visible(function ($record) {
                                return $record->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar rundown')->count() > 0;
                            })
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
                                            ->visible(function () {
                                                return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
                                    // ->collapsed()
                                    ->contained()
                                    ->description('Event rundown.')
                                    ->headerActions([
                                        Action::make('edit_rundown')
                                            ->hidden(function () {
                                                return !auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
                                            })
                                            ->label('Edit Rundown')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(function ($record) {
                                                return $record->rundownTanggal()->exists();
                                            })
                                            ->url(route('filament.admin.resources.tanggal-pelaksanaan-kegiatans.editRundown', [
                                                'record' => $idTanggalPelaksanaanKegiatan,
                                            ])),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('rundownTanggal')
                                            ->schema([
                                                Group::make()
                                                    ->schema([
                                                        TextEntry::make('tanggal')
                                                            ->label('Tanggal')
                                                            ->date('d M Y'),
                                                        TextEntry::make('keterangan')
                                                            ->label('Keterangan')
                                                            ->multiLineFormat()
                                                            ->placeholder('Opsional'),
                                                    ])
                                                    ->columns(2),
                                                RepeatableEntry::make('rundownEvent')
                                                    ->table([
                                                        TableColumn::make('Mulai'),
                                                        TableColumn::make('Selesai'),
                                                        TableColumn::make('Aktivitas'),
                                                        TableColumn::make('Materi'),
                                                        TableColumn::make('PIC'),
                                                        TableColumn::make('Lokasi'),

                                                    ])
                                                    ->schema([
                                                        TextEntry::make('jam_mulai')
                                                            ->label('Mulai'),

                                                        TextEntry::make('jam_selesai')
                                                            ->label('Selesai'),
                                                        TextEntry::make('aktivitas')
                                                            ->label('Aktivitas')
                                                            ->placeholder('Contoh: Pembukaan acara'),

                                                        TextEntry::make('id_daftar_materi')
                                                            ->label('Materi'),
                                                        TextEntry::make('PIC')
                                                            ->label('PIC')
                                                            ->placeholder('Pilih atau isi manual'),

                                                        TextEntry::make('lokasi')
                                                            ->label('Lokasi')
                                                            ->placeholder('Contoh: Aula utama'),
                                                    ]),

                                            ])
                                            ->columnSpanFull()
                                    ])
                            ]),
                    ])
                    ->columnSpanFull()
                    ->vertical(),
            ]);
    }
}
