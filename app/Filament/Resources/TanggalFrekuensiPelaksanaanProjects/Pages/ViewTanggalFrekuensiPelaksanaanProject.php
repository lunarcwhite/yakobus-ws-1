<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Enums\FasePerencanaan;
use App\Utils\Event\EventPlanningHelper;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\BiWeeklyDates;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use App\Traits\HasLoadAllDataAction;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager;

class ViewTanggalFrekuensiPelaksanaanProject extends ViewRecord
{
    use HasLoadAllDataAction;
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;
    public ?string $activeRelationManager = null;
    protected ?int $idEvent = null;
    protected ?int $id = null;

    protected $listeners = [
        'dataUpdated' => 'refreshData',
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

    public function getContentTabIcon(): ?string
    {
        return 'heroicon-m-document-text';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $this->idEvent = $record->id_tanggal_pelaksanaan_kegiatan ? (int) $record->id_tanggal_pelaksanaan_kegiatan : null;
        $this->id = $record->id ? (int) $record->id : null;

        $record->syncOriginal();

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            Action::make('lihat_event')
                ->label('Lihat event')
                ->color('info')
                ->url(function () {
                    return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $this->idEvent]);
                }),

            Action::make('status_indicator')
                ->label(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $status = $record->status_perencanaan;
                    if ($status instanceof \App\Enums\StatusPerencanaan) {
                        return 'Status Perencanaan: ' . $status->getLabel();
                    }
                    return 'Status Perencanaan: Belum Diajukan';
                })
                ->color(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $status = $record->status_perencanaan;
                    if ($status instanceof \App\Enums\StatusPerencanaan) {
                        return $status->getColor();
                    }
                    return 'gray';
                })
                ->icon(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $status = $record->status_perencanaan;
                    if ($status === \App\Enums\StatusPerencanaan::APPROVED) {
                        return 'heroicon-m-check-circle';
                    }
                    if ($status === \App\Enums\StatusPerencanaan::REJECTED) {
                        return 'heroicon-m-x-circle';
                    }
                    if ($status === \App\Enums\StatusPerencanaan::SUBMITTED) {
                        return 'heroicon-m-paper-airplane';
                    }
                    return 'heroicon-m-ellipsis-horizontal-circle';
                })
                ->disabled(),

            $this->getLoadAllDataAction(
                sourceModel: TanggalPelaksanaanKegiatan::class,
                labelField: 'nama_kegiatan',
                programField: 'id_program_kerja',
                relationsConfig: [
                    // 1. Flat Relation
                    'daftarMateri' => [
                        'materi',
                        'deskripsi',
                    ],
                    // 2. Nested Relation
                    'panitiaEvent' => [
                        'fields' => ['id_peran_panitia', 'tugas'],
                        'children' => [
                            'aktorPanitiaProgramKerja' => ['id_employee'],
                        ],
                    ],
                    // 3. Nested Relation
                    'kebutuhanEvent' => [
                        'fields' => ['penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
                        'children' => [
                            'rincianKebutuhanEvent' => ['item_kebutuhan', 'jumlah', 'durasi'],
                        ],
                    ],
                    // 4. Nested Relation
                    'rundownTanggal' => [
                        'fields' => ['tanggal', 'keterangan'],
                        'children' => [
                            'rundownEvent' => ['jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi'],
                        ],
                    ],
                    // 5. Nested Relation
                    'daftarSdmNonPanitia' => [
                        'fields' => ['peran', 'tugas', 'id_program_kerja'],
                        'children' => [
                            'aktorSdmBukanPanitia' => ['nama'],
                        ],
                    ],
                    // 6. Linimasa Event Relation
                    'linimasaProgramKerja' => [
                        'id_aktivitas_kunci',
                        'id_employee',
                        'rencana_mulai',
                        'rencana_selesai',
                        'kegiatan',
                        'output',
                        'status',
                        'input_phase',
                        'slug',
                    ],
                ],
                relasi: null, // Boleh diisi null atau string/array relasi jika ingin memfilter opsi dropdown source event
                doesntHaveIdProgramKerja: true,
                foreignKeyMappings: [
                    'id_daftar_materi' => 'daftarMateri'
                ]
            )->visible(function (?Model $record = null) {
                $record = $record ?? $this->getRecord();
                return ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED) && $record->isRecurringPerencanaanEligible();
            }),

            ActionGroup::make([
                Action::make('ubah_tanggal')
                    ->label('Ubah Tanggal & Waktu')
                    ->icon('heroicon-m-calendar')
                    ->url(fn(?Model $record = null) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('edit', ['record' => $record ?? $this->getRecord()])),

                Action::make('ubah_panitia')
                    ->label('Ubah Panitia')
                    ->icon('heroicon-m-user-group')
                    ->visible(fn(?Model $record = null) => ($record ?? $this->getRecord())->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->exists() ?? false)
                    ->url(fn(?Model $record = null) => route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editPanitia', ['record' => ($record ?? $this->getRecord())->id])),

                Action::make('ubah_materi')
                    ->label('Ubah Daftar Materi')
                    ->icon('heroicon-m-document-text')
                    ->visible(fn(?Model $record = null) => ($record ?? $this->getRecord())->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar materi event')->exists() ?? false)
                    ->url(fn(?Model $record = null) => route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarMateri', ['record' => ($record ?? $this->getRecord())->id])),

                Action::make('ubah_sdm')
                    ->label('Ubah SDM Non Panitia')
                    ->icon('heroicon-m-users')
                    ->visible(fn(?Model $record = null) => ($record ?? $this->getRecord())->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar SDM non panitia')->exists() ?? false)
                    ->url(fn(?Model $record = null) => route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editSdmNonPanitia', ['record' => ($record ?? $this->getRecord())->id])),

                Action::make('ubah_kebutuhan')
                    ->label('Ubah Kebutuhan / Sarpras')
                    ->icon('heroicon-m-cube')
                    ->visible(fn(?Model $record = null) => ($record ?? $this->getRecord())->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar kebutuhan')->exists() ?? false)
                    ->url(fn(?Model $record = null) => route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarKebutuhan', ['record' => ($record ?? $this->getRecord())->id])),

                Action::make('ubah_rundown')
                    ->label('Ubah Rundown Acara')
                    ->icon('heroicon-m-clock')
                    ->visible(fn(?Model $record = null) => ($record ?? $this->getRecord())->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar rundown')->exists() ?? false)
                    ->url(fn(?Model $record = null) => route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editRundown', ['record' => ($record ?? $this->getRecord())->id])),
            ])
                ->label('Ubah Perencanaan')
                ->icon('heroicon-m-pencil-square')
                ->color('warning')
                ->button()
                ->visible(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    return auth()->user()?->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED);
                }),

            Action::make('submit_perencanaan')
                ->label('Submit Perencanaan')
                ->color('success')
                ->icon('heroicon-m-paper-airplane')
                ->requiresConfirmation()
                ->modalHeading('Submit Perencanaan Event?')
                ->modalDescription('Pastikan semua data perencanaan (Panitia, Materi, Kebutuhan, Rundown) sudah lengkap sebelum melakukan submit.')
                ->action(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $record->update([
                        'status_perencanaan' => \App\Enums\StatusPerencanaan::SUBMITTED,
                        'submitted_at' => now(),
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Perencanaan berhasil disubmit')
                        ->success()
                        ->send();
                })
                ->disabled(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $proposal = $record->tanggalPelaksanaanKegiatan?->approvalProposal;
                    if (!$proposal) {
                        return true;
                    }
                    return !$proposal->status_approved?->isReadyForPersiapan();
                })
                ->tooltip(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $proposal = $record->tanggalPelaksanaanKegiatan?->approvalProposal;
                    if (!$proposal) {
                        return 'Proposal event belum dibuat / diajukan.';
                    }
                    if (!$proposal->status_approved?->isReadyForPersiapan()) {
                        return 'Proposal event belum disetujui (Status: ' . ($proposal->status_approved?->getLabel() ?? 'Belum Diajukan') . ').';
                    }
                    return 'Submit Perencanaan';
                })
                ->hidden(fn() => !auth()->user()->hasRole(['PIC', 'PIC_EVENT']))
                ->visible(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    return ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED) && $record->isRecurringPerencanaanEligible();
                }),

            Action::make('approve_perencanaan')
                ->label('Approve Perencanaan')
                ->color('success')
                ->icon('heroicon-m-check-circle')
                ->requiresConfirmation()
                ->action(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $record->update([
                        'status_perencanaan' => \App\Enums\StatusPerencanaan::APPROVED,
                    ]);

                    EventPlanningHelper::copyPlanningToPreparation($record);

                    \Filament\Notifications\Notification::make()
                        ->title('Perencanaan berhasil di-approve dan data persiapan telah disiapkan')
                        ->success()
                        ->send();
                })
                ->visible(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    return auth()->user()->hasRole('KEPALA_UNIT') && $record->status_perencanaan === \App\Enums\StatusPerencanaan::SUBMITTED && $record->isRecurringPerencanaanEligible();
                }),

            Action::make('reject_perencanaan')
                ->label('Reject Perencanaan')
                ->color('danger')
                ->icon('heroicon-m-x-circle')
                ->form([
                    \Filament\Forms\Components\Textarea::make('keterangan_revisi')
                        ->label('Catatan Revisi')
                        ->required(),
                ])
                ->modalHeading('Reject Perencanaan?')
                ->action(function (?Model $record = null, array $data = []) {
                    $record = $record ?? $this->getRecord();
                    $record->update([
                        'status_perencanaan' => \App\Enums\StatusPerencanaan::REJECTED,
                    ]);

                    $record->revisiPerencanaan()->create([
                        'keterangan_revisi' => $data['keterangan_revisi'],
                        'id_user' => auth()->id(),
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Perencanaan berhasil di-reject dengan catatan')
                        ->danger()
                        ->send();
                })
                ->visible(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    return auth()->user()->hasRole('KEPALA_UNIT') && $record->status_perencanaan === \App\Enums\StatusPerencanaan::SUBMITTED && $record->isRecurringPerencanaanEligible();
                }),
        ];
    }

    private function getStatusUrlAndIcon(int $count): array
    {
        $isDataFound = $count > 0;

        return [
            'data'     => $isDataFound ? 'Terdata' : 'Belum terdata',
            'icon'     => $isDataFound ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle',
            'color'    => $isDataFound ? 'info' : 'primary',
            'is_found' => $isDataFound,
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        $currentRecord = $this->getRecord();
        $id = $currentRecord->id;

        // Hitung jumlah relasi
        $countPanitia    = $currentRecord->panitiaEvent()->count();
        $countMateri     = $currentRecord->daftarMateri()->count();
        $countDaftarSdm  = $currentRecord->daftarSdmNonPanitia()->count();
        $countKebutuhan  = $currentRecord->kebutuhanEvent()->count();
        $countRundown    = $currentRecord->rundownEvent()->count();

        // Dapatkan Status & Warna
        $statusPanitia   = $this->getStatusUrlAndIcon($countPanitia);
        $statusMateri    = $this->getStatusUrlAndIcon($countMateri);
        $statusSdm       = $this->getStatusUrlAndIcon($countDaftarSdm);
        $statusKebutuhan = $this->getStatusUrlAndIcon($countKebutuhan);
        $statusRundown   = $this->getStatusUrlAndIcon($countRundown);

        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->activeTab(function ($record) {
                        $targetTab = request()->query('tab');
                        if (!$targetTab) {
                            return 1;
                        }

                        $tabs = [
                            'Event' => true,
                            'Daftar Panitia' => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->exists(),
                            'Daftar Materi' => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar materi event')->exists(),
                            'Daftar SDM Non Panitia' => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar SDM non panitia')->exists(),
                            'Daftar Kebutuhan' => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar kebutuhan')->exists(),
                            'Rundown event' => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar rundown')->exists(),
                            'Jadwal Beririsan' => true,
                        ];

                        $visibleTabs = [];
                        foreach ($tabs as $name => $isVisible) {
                            if ($isVisible) {
                                $visibleTabs[] = $name;
                            }
                        }

                        $index = array_search($targetTab, $visibleTabs);

                        return $index !== false ? $index + 1 : 1;
                    })
                    ->tabs([
                        // ─────────────────────────────────────────────────
                        // TAB: EVENT
                        // ─────────────────────────────────────────────────
                        Tab::make('Event')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::EVENT))
                            ->badgeColor('info')
                            ->badgeTooltip(fn() => 'Ada catatan')
                            ->schema([
                                Section::make('Catatan Revisi Perencanaan')
                                    ->visible(fn($record) => $record->revisiPerencanaan()->exists())
                                    ->collapsible()
                                    ->collapsed()
                                    ->schema([
                                        RepeatableEntry::make('revisiPerencanaan')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextEntry::make('user.name')
                                                    ->label('Oleh')
                                                    ->weight('bold'),
                                                TextEntry::make('created_at')
                                                    ->label('Tanggal')
                                                    ->dateTime('d M Y H:i'),
                                                TextEntry::make('keterangan_revisi')
                                                    ->label('Catatan')
                                                    ->columnSpanFull()
                                                    ->multiLineFormat(),
                                            ])
                                            ->columns(2),
                                    ]),
                                Section::make('Event')
                                    ->heading(fn($record) => $record->tanggalPelaksanaanKegiatan->nama_kegiatan)
                                    ->headerActions([
                                        Action::make('edit_event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn(Model $record) => auth()->user()->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED))
                                            ->label('Edit tanggal')
                                            ->button()
                                            ->url(fn() => $this->getResource()::getUrl('edit', ['record' => $this->getRecord()])),

                                        EventPlanningHelper::catatanAction('add_notes_event', FasePerencanaan::EVENT, 'Catatan event'),
                                    ])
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
                                                    ->label('Lokasi event'),
                                                TextEntry::make('tanggalPelaksanaanKegiatan.frekuensi')
                                                    ->label('Frekuensi pelaksanaan event')
                                                    ->belowContent(function ($state) {
                                                        $idEvent = $this->idEvent;
                                                        if ($state?->value == 4) {
                                                            $biWeeklyDate = BiWeeklyDates::where('id_tgl_event', $idEvent)->first();
                                                            if ($biWeeklyDate) {
                                                                return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                                            }
                                                        }
                                                        return null;
                                                    }),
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
                                                TextEntry::make('output_kunci_label')->label('Output kunci'),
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

                        // ─────────────────────────────────────────────────
                        // TAB: DAFTAR PANITIA
                        // ─────────────────────────────────────────────────
                        Tab::make('Daftar Panitia')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_PANITIA))
                            ->badgeColor('info')
                            ->badgeTooltip(fn() => 'Ada catatan')
                            ->visible(fn($record) => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->exists())
                            ->icon(fn(Model $record) => $record->panitiaEvent()->exists() ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('panitia_state')
                                    ->heading(fn(Model $record) => $record->panitiaEvent()->exists() ? 'Terdata' : 'Belum terdata')
                                    ->description(fn(Model $record) => $record->panitiaEvent()->exists() ? 'Data kepanitiaan sudah dikonfigurasi.' : 'Mulai dengan menambahkan data panitia baru.')
                                    ->icon(fn(Model $record) => $record->panitiaEvent()->exists() ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle')
                                    ->visible(fn(Model $record) => ! $record->panitiaEvent()->exists())
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction(
                                            'actionPanitia',
                                            $statusPanitia,
                                            route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editPanitia', ['record' => $id])
                                        ),
                                    ]),
                                Section::make('Informasi Panitia')
                                    ->collapsible()
                                    ->visible(fn(Model $record) => $record->panitiaEvent()->exists())
                                    ->description('Daftar kepanitiaan berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_panitia')
                                            ->label('Edit Kepanitiaan')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn($record) => $record->panitiaEvent()->exists() && auth()->user()?->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED))
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editPanitia', ['record' => $id])),
                                        EventPlanningHelper::catatanAction('add_notes_panitia', FasePerencanaan::DAFTAR_PANITIA, 'Catatan panitia event'),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('panitiaEvent')
                                            ->hiddenLabel()
                                            ->contained(true)
                                            ->schema([
                                                TextEntry::make('peranPanitia.peran_panitia')
                                                    ->label('Peran')
                                                    ->weight('bold')
                                                    ->icon('heroicon-m-identification'),
                                                Grid::make(2)->schema([
                                                    RepeatableEntry::make('aktorPanitiaProgramKerja')
                                                        ->label('Anggota Tim')
                                                        ->schema([
                                                             TextEntry::make('employee.nama')
                                                                ->hiddenLabel()
                                                                ->icon('heroicon-m-user'),
                                                        ])->grid(1)->columnSpan(1),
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

                        // ─────────────────────────────────────────────────
                        // TAB: DAFTAR MATERI
                        // ─────────────────────────────────────────────────
                        Tab::make('Daftar Materi')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_MATERI))
                            ->badgeColor('info')
                            ->badgeTooltip(fn() => 'Ada catatan')
                            ->visible(fn($record) => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar materi event')->exists())
                            ->icon(fn(Model $record) => $record->daftarMateri()->exists() ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('materi_state')
                                    ->heading(fn(Model $record) => $record->daftarMateri()->exists() ? 'Terdata' : 'Belum terdata')
                                    ->description(fn(Model $record) => $record->daftarMateri()->exists() ? 'Data materi sudah tersedia.' : 'Belum ada materi untuk event ini.')
                                    ->icon(fn(Model $record) => $record->daftarMateri()->exists() ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle')
                                    ->visible(fn(Model $record) => ! $record->daftarMateri()->exists())
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction(
                                            'actionMateri',
                                            $statusMateri,
                                            route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarMateri', ['record' => $id])
                                        ),
                                    ]),
                                Section::make('Informasi materi event')
                                    ->visible(fn(Model $record) => $record->daftarMateri()->exists())
                                    ->collapsible()

                                    ->description('Daftar materi event.')
                                    ->headerActions([
                                        Action::make('edit_materi')
                                            ->label('Edit Materi')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn($record) => $record->daftarMateri()->exists() && auth()->user()?->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED))
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarMateri', ['record' => $id])),
                                        EventPlanningHelper::catatanAction('add_notes_materi', FasePerencanaan::DAFTAR_MATERI, 'Catatan materi event'),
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
                                                TextEntry::make('deskripsi')->multiLineFormat(),
                                            ]),
                                    ]),
                            ]),

                        // ─────────────────────────────────────────────────
                        // TAB: DAFTAR SDM NON PANITIA
                        // ─────────────────────────────────────────────────
                        Tab::make('Daftar SDM Non Panitia')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_SDM))
                            ->badgeColor('info')
                            ->badgeTooltip(fn() => 'Ada catatan')
                            ->visible(fn($record) => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar SDM non panitia')->exists())
                            ->icon(fn(Model $record) => $record->daftarSdmNonPanitia()->exists() ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('sdm_state')
                                    ->heading(fn(Model $record) => $record->daftarSdmNonPanitia()->exists() ? 'Terdata' : 'Belum terdata')
                                    ->description(fn(Model $record) => $record->daftarSdmNonPanitia()->exists() ? 'Data SDM non panitia sudah dikonfigurasi.' : 'Mulai dengan menambahkan data SDM non panitia.')
                                    ->icon(fn(Model $record) => $record->daftarSdmNonPanitia()->exists() ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle')
                                    ->visible(fn(Model $record) => ! $record->daftarSdmNonPanitia()->exists())
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction(
                                            'actionSdm',
                                            $statusSdm,
                                            route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editSdmNonPanitia', ['record' => $id])
                                        ),
                                    ]),
                                Section::make('Informasi SDM Non Panitia')
                                    ->collapsible()

                                    ->visible(fn(Model $record) => $record->daftarSdmNonPanitia()->exists())
                                    ->description('Daftar SDM non panitia berdasarkan tanggal pelaksanaan event.')
                                    ->headerActions([
                                        Action::make('edit_sdm')
                                            ->label('Edit SDM')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn($record) => $record->daftarSdmNonPanitia()->exists() && auth()->user()?->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED))
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editSdmNonPanitia', ['record' => $id])),
                                        EventPlanningHelper::catatanAction('add_notes_sdm', FasePerencanaan::DAFTAR_SDM, 'Catatan daftar SDM non panitia event'),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('daftarSdmNonPanitia')
                                            ->hiddenLabel()
                                            ->contained(true)
                                            ->schema([
                                                TextEntry::make('peran')
                                                    ->label('Peran')
                                                    ->weight('bold')
                                                    ->icon('heroicon-m-identification'),
                                                Grid::make(2)->schema([
                                                    RepeatableEntry::make('aktorSdmBukanPanitia')
                                                        ->label('Nama')
                                                        ->schema([
                                                            TextEntry::make('nama')
                                                                ->hiddenLabel()
                                                                ->icon('heroicon-m-user'),
                                                        ])->grid(1)->columnSpan(1),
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

                        // ─────────────────────────────────────────────────
                        // TAB: DAFTAR KEBUTUHAN
                        // ─────────────────────────────────────────────────
                        Tab::make('Daftar Kebutuhan')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_KEBUTUHAN))
                            ->badgeColor('info')
                            ->badgeTooltip(fn() => 'Ada catatan')
                            ->visible(fn($record) => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar kebutuhan')->exists())
                            ->icon(fn(Model $record) => $record->kebutuhanEvent()->exists() ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('kebutuhan_state')
                                    ->heading(fn(Model $record) => $record->kebutuhanEvent()->exists() ? 'Terdata' : 'Belum terdata')
                                    ->description(fn(Model $record) => $record->kebutuhanEvent()->exists() ? 'Data kebutuhan event sudah dikonfigurasi.' : 'Mulai dengan menambahkan data kebutuhan event.')
                                    ->icon(fn(Model $record) => $record->kebutuhanEvent()->exists() ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle')
                                    ->visible(fn(Model $record) => ! $record->kebutuhanEvent()->exists())
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction(
                                            'actionKebutuhan',
                                            $statusKebutuhan,
                                            route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarKebutuhan', ['record' => $id])
                                        ),
                                    ]),
                                Section::make('Informasi Kebutuhan Event')
                                    ->visible(fn(Model $record) => $record->kebutuhanEvent()->exists())
                                    ->description('Rincian daftar kebutuhan yang diperlukan untuk event ini.')
                                    ->collapsible()

                                    ->headerActions([
                                        Action::make('edit_kebutuhan')
                                            ->label('Edit kebutuhan event')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn($record) => $record->kebutuhanEvent()->exists() && auth()->user()?->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED))
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarKebutuhan', ['record' => $id])),
                                        EventPlanningHelper::catatanAction('add_notes_kebutuhan', FasePerencanaan::DAFTAR_KEBUTUHAN, 'Catatan kebutuhan event'),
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
                            ]),

                        // ─────────────────────────────────────────────────
                        // TAB: RUNDOWN EVENT
                        // ─────────────────────────────────────────────────
                        Tab::make('Rundown event')
                            ->badge(fn($record) => EventPlanningHelper::getUnreadNotesCount($record, FasePerencanaan::DAFTAR_RUNDOWN))
                            ->badgeColor('info')
                            ->badgeTooltip(fn() => 'Ada catatan')
                            ->visible(fn($record) => $record->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar rundown')->exists())
                            ->icon(fn(Model $record) => $record->rundownEvent()->exists() ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('rundown_state')
                                    ->heading(fn(Model $record) => $record->rundownEvent()->exists() ? 'Terdata' : 'Belum terdata')
                                    ->description(fn(Model $record) => $record->rundownEvent()->exists() ? 'Data rundown sudah dikonfigurasi.' : 'Mulai dengan menambahkan rundown.')
                                    ->icon(fn(Model $record) => $record->rundownEvent()->exists() ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle')
                                    ->visible(fn(Model $record) => ! $record->rundownEvent()->exists())
                                    ->footer([
                                        EventPlanningHelper::emptyStateFooterAction(
                                            'actionRundown',
                                            $statusRundown,
                                            route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editRundown', ['record' => $id])
                                        ),
                                    ]),
                                Section::make('Informasi Event Rundown')
                                    ->visible(fn(Model $record) => $record->rundownEvent()->exists())
                                    ->collapsible()

                                    ->contained()
                                    ->description('Event rundown.')
                                    ->headerActions([
                                        Action::make('edit_rundown')
                                            ->label('Edit Rundown')
                                            ->icon('heroicon-m-pencil-square')
                                            ->visible(fn($record) => $record->rundownEvent()->exists() && auth()->user()?->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED))
                                            ->url(route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editRundown', ['record' => $id])),
                                        EventPlanningHelper::catatanAction('add_notes_rundown', FasePerencanaan::DAFTAR_RUNDOWN, 'Catatan rundown event'),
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

                                                        TextEntry::make('daftarMateri.materi')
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
                        EventPlanningHelper::jadwalBentrokTab(),
                    ])
                    ->columnSpanFull()
                    ->vertical()
                    ->contained(false),
            ]);
    }
}
