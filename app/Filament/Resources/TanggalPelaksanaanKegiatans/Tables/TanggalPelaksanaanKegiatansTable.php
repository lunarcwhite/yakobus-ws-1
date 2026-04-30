<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables;

use App\Enums\StatusApproval;
use App\Models\QuartalDate;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Utils\QueryUtils;
use Filament\Tables\Grouping\Group;
use App\Enums\StatusApprovalProposal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use App\Utils\DisplayJadwalPelaksanaan;
use App\Utils\FrekuensiTanggal\GenerateOccuranceDatesProject;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class TanggalPelaksanaanKegiatansTable
{
    // Cache quartal di property agar hanya diambil 1x dari Database
    protected static ?Collection $allQuartals = null;

    protected static function getQuartalForRecord(Model $record)
    {
        if (self::$allQuartals === null) {
            self::$allQuartals = QuartalDate::all();
        }

        $tanggal = Carbon::parse($record->tanggal_mulai_kegiatan)->startOfDay();

        return self::$allQuartals->first(function ($q) use ($tanggal) {
            return $tanggal->between(
                Carbon::parse($q->tanggal_mulai)->startOfDay(),
                Carbon::parse($q->tanggal_selesai)->endOfDay()
            );
        });
    }

    protected static function isPlanningSelesai(Model $record): bool
    {
        return $record->linimasaProgramKerja->isNotEmpty() &&
            $record->getUnfinishedPlanningActivities()->isEmpty();
    }
    public static function configure(Table $table): Table
    {

        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $data = $query
                    ->with([
                        'eventSatuJoin:id_event_1,nama_kegiatan',
                        'programKerja',
                        'anggaranProgramKerja',
                        'linimasaProgramKerja',
                        'tanggalFrekuensiPelaksanaanProject',
                        'biWeeklyDates'
                    ])
                    ->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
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
                SelectFilter::make('quartal_filter')
                    ->label('Filter Quartal')
                    ->indicator('Quartal')
                    ->options(function () {
                        return QuartalDate::all()->mapWithKeys(function ($q) {
                            $start = Carbon::parse($q->tanggal_mulai)->format('d M Y');
                            $end = Carbon::parse($q->tanggal_selesai)->format('d M Y');
                            return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
                        });
                    })
                    ->default(function () {
                        $currentDate = now()->format('Y-m-d');
                        $currentQuartal = QuartalDate::whereDate('tanggal_mulai', '<=', $currentDate)
                            ->whereDate('tanggal_selesai', '>=', $currentDate)
                            ->first();

                        return $currentQuartal ? $currentQuartal->id : QuartalDate::first()->value('id');
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            $quartal = QuartalDate::find($data['value']);

                            if ($quartal) {
                                return $query->whereHas('tanggalFrekuensiPelaksanaanProject', function (Builder $q) use ($quartal) {
                                    $q->whereBetween('tanggal_mulai', [
                                        $quartal->tanggal_mulai,
                                        $quartal->tanggal_selesai
                                    ]);
                                });
                            }
                        }
                        return $query;
                    }),
                SelectFilter::make('status_approved')
                    ->label('Status approval')
                    ->indicator('Status approval')
                    ->options(function () {
                        // 1. Ambil opsi bawaan dari enum/class Anda
                        $options = StatusApprovalProposal::getOptions();

                        // 2. Tambahkan opsi custom untuk yang belum mengajukan
                        // Gunakan key string yang tidak akan bentrok dengan value status_approved Anda
                        $options['belum_mengajukan'] = 'Belum Mengajukan';

                        return $options;
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            $status = $data['value'];

                            // 3. Cek apakah user memilih opsi custom 'belum_mengajukan'
                            if ($status === 'belum_mengajukan') {
                                // Filter data yang BELUM memiliki relasi approvalProposal
                                return $query->whereDoesntHave('approvalProposal');
                            }

                            // 4. Jika user memilih status normal, jalankan query seperti biasa
                            return $query->whereHas('approvalProposal', function ($q) use ($status) {
                                $q->where('status_approved', $status);
                            });
                        }

                        return $query;
                    })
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
                TextColumn::make('nama_kegiatan')
                    ->label('Nama event')
                    ->formatStateUsing(function ($record) {
                        if ($record->eventSatuJoin) {
                            return $record->eventSatuJoin->nama_kegiatan;
                        }

                        return $record->nama_kegiatan;
                    })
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
                        // Cek 1: Apakah data linimasa tidak ada/kosong?
                        if ($record->linimasaProgramKerja->isEmpty()) {
                            return 'danger'; // Warna merah/abu-abu untuk menandakan belum ada data
                        }

                        // Cek 2: Jika ada data, apakah ada fase Planning yang belum selesai?
                        return $record->getUnfinishedPlanningActivities()->isNotEmpty() ? 'warning' : 'success';
                    })
                    ->state(function ($record) {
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
                TextColumn::make('approvalProposal.status_approved')
                    ->default('Belum mengajukan')
                    ->badge()
                    ->label('Status approval'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->visible(fn($record) => $record->tanggalFrekuensiPelaksanaanProject()->exists()),
                Action::make('sinkronisasi_tanggal')
                    ->label('Sinkronisasi tanggal pelaksanaan')
                    ->color('info')
                    ->button()
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn($record) => !$record->tanggalFrekuensiPelaksanaanProject()->exists())
                    ->action(function ($record) {
                        App(GenerateOccuranceDatesProject::class)->execute($record);

                        Notification::make()
                            ->title('Sinkronisasi tanggal pelaksanaan berhasil')
                            ->success()
                            ->send();
                    })
            ]);
    }
}
