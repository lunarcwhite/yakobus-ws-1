<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables;

use App\Enums\StatusApproval;
use App\Filament\Filters\QuartalSelectFilter;
use App\Models\QuartalDate;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Utils\Database\QueryUtils;
use Filament\Tables\Grouping\Group;
use App\Enums\StatusApprovalProposal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Event\GenerateOccuranceDatesProject;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Closure;
use App\Enums\StatusFrekuensi;
use Filament\Forms\Components\Select;
use App\Enums\Hari;
use Filament\Forms\Components\Checkbox;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\DeleteAction;
use Filament\Schemas\Components\Section;
use Filament\Tables\Enums\RecordActionsPosition;

class TanggalPelaksanaanKegiatansTable
{
    // Cache quartal di property agar hanya diambil 1x dari Database dan bounds diparse sekali
    protected static ?\Illuminate\Support\Collection $allQuartals = null;

    public static function clearQuartalsCache(): void
    {
        self::$allQuartals = null;
    }

    public static function getQuartalForRecord(Model $record)
    {
        if (empty($record->tanggal_mulai_kegiatan)) {
            return null;
        }

        if ($record->offsetExists('cachedQuartal')) {
            $record->offsetUnset('cachedQuartal');
        }

        if (isset($record->cachedQuartal)) {
            return $record->cachedQuartal;
        }

        if (self::$allQuartals === null) {
            self::$allQuartals = QuartalDate::all()->map(function ($q) {
                return (object) [
                    'model' => $q,
                    'start' => Carbon::parse($q->tanggal_mulai)->startOfDay(),
                    'end' => Carbon::parse($q->tanggal_selesai)->endOfDay(),
                ];
            });
        }

        $tanggal = Carbon::parse($record->tanggal_mulai_kegiatan)->startOfDay();

        $match = self::$allQuartals->first(function ($q) use ($tanggal) {
            return $tanggal->between($q->start, $q->end);
        });

        $model = $match?->model;

        if ($record instanceof TanggalPelaksanaanKegiatan || property_exists($record, 'cachedQuartal')) {
            $record->cachedQuartal = $model;
        }

        return $model;
    }

    public static function isPlanningSelesai(Model $record): bool
    {
        if ($record->offsetExists('isPlanningSelesaiCache')) {
            $record->offsetUnset('isPlanningSelesaiCache');
        }

        if (isset($record->isPlanningSelesaiCache)) {
            return $record->isPlanningSelesaiCache;
        }

        if ($record->programKerja?->isManajemenProject() || (auth()->check() && auth()->user()->hasRole('MANAJEMEN'))) {
            if ($record instanceof TanggalPelaksanaanKegiatan || property_exists($record, 'isPlanningSelesaiCache')) {
                $record->isPlanningSelesaiCache = true;
            }
            return true;
        }

        $result = ($record->linimasaProgramKerja->isNotEmpty() &&
            $record->getUnfinishedPlanningActivities()->isEmpty());

        if ($record instanceof TanggalPelaksanaanKegiatan || property_exists($record, 'isPlanningSelesaiCache')) {
            $record->isPlanningSelesaiCache = $result;
        }

        return $result;
    }

    public static function configure(Table $table): Table
    {

        return $table
            ->recordUrl(function (Model $record): ?string {
                if (! $record->hasFrekuensi()) {
                    return null;
                }
                if (auth()->user()?->hasRole('MANAJEMEN')) {
                    return TanggalPelaksanaanKegiatanResource::getUrl('view-project-manajemen', ['record' => $record]);
                }
                return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record]);
            })
            ->modifyQueryUsing(function (Builder $query) {
                $data = $query
                    ->with([
                        'eventSatuJoin:id_event_1,nama_kegiatan',
                        'programKerja',
                        'linimasaProgramKerja',
                        'tanggalFrekuensiPelaksanaanProject',
                        'biWeeklyDates'
                    ])
                    ->whereDoesntHave('eventDuaJoin')
                    ->orderBy('tanggal_mulai_kegiatan', 'asc')
                    ->withSum('anggaranProgramKerja as total_budget', 'total_budget_line');
                return QueryUtils::applyAccessControl($data, 'programKerja');
            })
            ->groups([
                Group::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->collapsible(),
            ])
            ->defaultGroup('programKerja.nama_program_kerja')
            ->filters([
                QuartalSelectFilter::make()
                    ->forRelationship('tanggalFrekuensiPelaksanaanProject'),
            ])
            ->striped()
            ->columns([
                TextColumn::make('tenggat_waktu')
                    ->label('Tenggat Perencanaan')
                    ->badge()
                    ->state(function ($record) {
                        $tenggat = self::getQuartalForRecord($record);
                        if (! $tenggat) return 'Quartal belum diatur';

                        if (self::isPlanningSelesai($record)) return 'Perencanaan selesai';

                        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($tenggat->tanggal_mulai)->startOfDay(), false);

                        if ($selisihHari < 0) return 'Lewat Tenggat (' . abs($selisihHari) . ' hari)';
                        if ($selisihHari == 0) return 'Tenggat Hari Ini!';
                        if ($selisihHari <= 7) return 'H-' . $selisihHari . ' (Kritis)';
                        if ($selisihHari <= 14) return 'H-' . $selisihHari . ' (Warning)';
                        return 'H-' . $selisihHari . ' (Aman)';
                    })
                    ->color(function ($record) {
                        $tenggat = self::getQuartalForRecord($record);
                        if (! $tenggat) return 'gray';

                        if (self::isPlanningSelesai($record)) return 'success';

                        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($tenggat->tanggal_mulai)->startOfDay(), false);

                        if ($selisihHari <= 0) return 'danger';
                        if ($selisihHari <= 14) return 'warning';
                        return 'info';
                    })
                    ->icon(function ($record) {
                        $tenggat = self::getQuartalForRecord($record);
                        if (! $tenggat) return 'heroicon-m-minus-circle';

                        if (self::isPlanningSelesai($record)) return 'heroicon-m-check-badge';

                        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($tenggat->tanggal_mulai)->startOfDay(), false);

                        if ($selisihHari < 0) return 'heroicon-m-exclamation-triangle';
                        if ($selisihHari == 0) return 'heroicon-m-bell-alert';
                        if ($selisihHari <= 14) return 'heroicon-m-clock';
                        return 'heroicon-m-calendar-days';
                    })
                    ->description(function ($record) {
                        $tenggat = self::getQuartalForRecord($record);
                        return $tenggat ? $tenggat->nama_quartal . " - " . Carbon::parse($tenggat->tanggal_mulai)->translatedFormat('d M Y') : null;
                    }),
                // TextColumn::make('programKerja.nama_program_kerja')
                //     ->label('Nama project')
                //     ->wrap(),
                TextColumn::make('nama_kegiatan')
                    ->description(fn ($record) => $record->is_event_tambahan ? 'Event Tambahan' : null)
                    ->label('Nama event')
                    ->formatStateUsing(function ($record) {
                        if ($record->eventSatuJoin) {
                            return $record->eventSatuJoin->nama_kegiatan;
                        }

                        return $record->nama_kegiatan;
                    })
                    ->searchable()
                    ->wrap(),
                TextColumn::make('tanggal_mulai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal mulai event'),
                TextColumn::make('tanggal_selesai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal selesai event'),
                TextColumn::make('frekuensi'),
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Frekuensi Pelaksanaan')
                    ->state(fn($record) => DisplayJadwalPelaksanaan::fetch($record))
                    ->color(fn($record) => DisplayJadwalPelaksanaan::getColor($record))
                    ->tooltip(fn($record) => DisplayJadwalPelaksanaan::getTooltip($record))
                    ->bulleted()
                    ->listWithLineBreaks(),
                TextColumn::make('total_budget')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('status_perencanaan')
                    ->label('Status perencanaan')
                    ->badge()
                    ->color(function ($record) {
                        if ($record->programKerja?->isManajemenProject() || (auth()->check() && auth()->user()->hasRole('MANAJEMEN'))) {
                            return 'success';
                        }

                        // Cek 1: Apakah data linimasa tidak ada/kosong?
                        if ($record->linimasaProgramKerja->isEmpty()) {
                            return 'danger'; // Warna merah/abu-abu untuk menandakan belum ada data
                        }

                        // Cek 2: Jika ada data, apakah ada fase Planning yang belum selesai?
                        return $record->getUnfinishedPlanningActivities()->isNotEmpty() ? 'warning' : 'success';
                    })
                    ->state(function ($record) {
                        if ($record->programKerja?->isManajemenProject() || (auth()->check() && auth()->user()->hasRole('MANAJEMEN'))) {
                            return 'Perencanaan event selesai';
                        }

                        // Cek 1: Teks jika linimasa kosong
                        if ($record->linimasaProgramKerja->isEmpty()) {
                            return 'Belum ada linimasa';
                        }

                        // Cek 2: Teks berdasarkan status selesai/belum
                        return $record->getUnfinishedPlanningActivities()->isNotEmpty()
                            ? 'Perencanaan belum selesai'
                            : 'Perencanaan event selesai';
                    })
                    ->tooltip(function ($record) {
                        if ($record->programKerja?->isManajemenProject() || (auth()->check() && auth()->user()->hasRole('MANAJEMEN'))) {
                            return 'Alur Manajemen: Tidak memerlukan pengisian linimasa.';
                        }

                        // Tooltip jika linimasa sama sekali belum dibuat
                        if ($record->linimasaProgramKerja->isEmpty()) {
                            return 'Harap membuat linimasa terlebih dahulu.';
                        }

                        $unfinished = $record->getUnfinishedPlanningActivities();

                        // Tooltip jika ada kegiatan planning yang belum selesai
                        if ($unfinished->isNotEmpty()) {
                            $namaKegiatan = $unfinished->pluck('kegiatan')->join(', ');
                            return "Kegiatan yang belum selesai: {$namaKegiatan}";
                        }

                        // Return null agar tooltip tidak muncul (karena semua sudah selesai)
                        return null;
                    }),
                // TextColumn::make('approvalProposal.status_approved')
                //     ->default('Belum mengajukan')
                //     ->badge()
                //     ->label('Status approval'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_kegiatan', 'jadwal_pelaksanaan'],
                optionalColumns: [
                    'tanggal_mulai_kegiatan',
                    'tanggal_selesai_kegiatan',
                    'frekuensi',
                ],
            ))
            ->recordActions([
                DeleteAction::make()
                    ->using(function (Model $record): bool {
                        $actor = auth()->user();
                        abort_unless($actor?->hasRole('SUPER_ADMIN'), 403);
                        if ($record->is_event_tambahan) {
                            \App\Filament\Actions\EventTambahanAction::withValidationNotice(fn () => app(\App\Services\Event\PengajuanEventTambahanService::class)->deleteEvent($actor, $record->id, 'Dihapus Super Admin dari tabel Perencanaan Event'));
                            return true;
                        }
                        return (bool) $record->delete();
                    })
                    ->visible(auth()->user()->hasRole('SUPER_ADMIN')),
                ViewAction::make()
                    ->url(function (Model $record): string {
                        if (auth()->user()?->hasRole('MANAJEMEN')) {
                            return TanggalPelaksanaanKegiatanResource::getUrl('view-project-manajemen', ['record' => $record]);
                        }
                        return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record]);
                    })
                    ->visible(fn($record) => $record->hasFrekuensi()),
                Action::make('sinkronisasi_tanggal')
                    ->label('Sinkronisasi tanggal pelaksanaan')
                    ->color('info')
                    ->button()
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn($record) => !empty($record->tanggal_mulai_kegiatan) && !$record->hasFrekuensi())
                    ->action(function ($record) {
                        App(GenerateOccuranceDatesProject::class)->execute($record);

                        Notification::make()
                            ->title('Sinkronisasi tanggal pelaksanaan berhasil')
                            ->success()
                            ->send();
                    }),
                Action::make('buat_tanggal')
                    ->label('Input tanggal pelaksanaan')
                    ->color('info')
                    ->button()
                    // Ganti icon agar tidak kembar dengan sinkronisasi
                    ->icon('heroicon-o-calendar-days')
                    ->visible(fn($record) => empty($record->tanggal_mulai_kegiatan))
                    // WAJIB ADA: Agar data lama (seperti nama_kegiatan) masuk ke form sebagai default
                    ->fillForm(fn($record): array => $record->toArray())
                    ->schema([
                        TextInput::make('nama_kegiatan')
                            ->label('Nama event'),

                        DatePicker::make('tanggal_mulai_kegiatan')
                            ->label('Event start date')
                            ->afterStateUpdated(function ($set, $state) {
                                // Pakai $state langsung lebih aman untuk mengambil value diri sendiri
                                if ($state) {
                                    $set('tanggal_selesai_kegiatan', $state);
                                }
                            })
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->live()
                            ->rules([
                                // Pengecekan Weekend yang kamu tanyakan sebelumnya diimplementasikan di sini
                                fn($get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                    $isWeekendAllowed = $get('pelaksanaan_termasuk_hari_weekend');

                                    // Jika checkbox weekend TIDAK dicentang, dan tanggalnya adalah weekend
                                    if (! $isWeekendAllowed && Carbon::parse($value)->isWeekend()) {
                                        $fail('Tanggal mulai jatuh pada akhir pekan. Centang opsi "Pelaksanaan di hari weekend" di bawah jika ini disengaja.');
                                    }
                                },
                            ]),

                        DatePicker::make('tanggal_selesai_kegiatan')
                            ->label('Event end date')
                            ->afterOrEqual('tanggal_mulai_kegiatan')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->live(),

                        TimePicker::make('jam_mulai')
                            ->label('Jam mulai')
                            ->seconds(false)
                            ->live(),

                        TimePicker::make('jam_selesai')
                            ->label('Jam selesai')
                            ->seconds(false)
                            ->rules([
                                fn($get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                    $tanggalMulai = $get('tanggal_mulai_kegiatan');
                                    $tanggalSelesai = $get('tanggal_selesai_kegiatan');
                                    $jamMulai = $get('jam_mulai');

                                    if (! $tanggalMulai || ! $tanggalSelesai || ! $jamMulai) {
                                        return;
                                    }

                                    if ($tanggalMulai === $tanggalSelesai) {
                                        if ($value <= $jamMulai) {
                                            $fail('Jam selesai harus lebih dari jam mulai jika tanggalnya sama.');
                                        }
                                    }
                                },
                            ]),

                        Select::make('frekuensi')
                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Pilihan Tujuan Strategis Yayasan yang akan didukung pencapaiannya melalui project')
                            ->label('Frekuensi pelaksanaan event')
                            ->options(fn() => StatusFrekuensi::getOptions())
                            ->required()
                            ->default(StatusFrekuensi::Harian->value)
                            ->live(),

                        Section::make()
                            ->relationship('biWeeklyDates')
                            ->schema([
                                Select::make('hari1')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Hari pertama')
                                    ->label('Hari 1')
                                    ->options(fn() => Hari::getOptions())
                                    ->required(),
                                Select::make('hari2')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Hari kedua')
                                    ->label('Hari 2')
                                    ->options(fn() => Hari::getOptions())
                                    ->required(),
                            ])
                            ->columns(2)
                            // Jika frekuensi '4' adalah BiWeekly, sesuaikan angkanya atau lebih aman panggil value Enumnya
                            ->visible(fn($get): bool => $get('frekuensi') == '4')
                            ->disabled(fn($get): bool => $get('frekuensi') != '4'),

                        Checkbox::make('pelaksanaan_termasuk_hari_weekend')
                            ->label('Pelaksanaan event ini dilakukan di hari weekend?')
                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Ceklis untuk menandai')
                            ->live(), // Wajib live agar Rule DatePicker di atas bisa mengecek secara realtime
                    ])
                    ->action(function (array $data, $record): void {
                        // 1. KODE UTAMA YANG DIPERBAIKI: Harus pakai update($data)
                        $record->update($data);

                        // 2. OTOMATIS SINKRONISASI
                        // Setelah user membuat tanggal, kita langsung generate kemunculannya.
                        // Sehingga user tidak perlu menutup modal lalu klik tombol "Sinkronisasi" lagi secara manual.
                        App(GenerateOccuranceDatesProject::class)->execute($record);

                        Notification::make()
                            ->title('Tanggal pelaksanaan berhasil diinput dan disinkronisasi')
                            ->success()
                            ->send();
                    }),
            ], position: RecordActionsPosition::BeforeColumns);
    }
}
