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

class TanggalPelaksanaanKegiatansTable
{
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
                        'programKerja'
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
                            $start = Carbon::parse($q->tanggal_mulai)->format('d M');
                            $end = Carbon::parse($q->tanggal_selesai)->format('d M');
                            return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
                        });
                    })
                    ->default(function () {
                        $CurrenDate = now()->format('Y-m-d');

                        $currentQuartal = QuartalDate::whereDate('tanggal_mulai', '<=', $CurrenDate)
                            ->whereDate('tanggal_selesai', '>=', $CurrenDate)
                            ->first();

                        if ($currentQuartal) {
                            return $currentQuartal?->id;
                        } else {
                            return QuartalDate::first()->value('id');
                        }
                    })

                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            $quartal = QuartalDate::find($data['value']);

                            if ($quartal) {
                                $start = Carbon::parse($quartal->tanggal_mulai)->format('m-d');
                                $end = Carbon::parse($quartal->tanggal_selesai)->format('m-d');

                                return $query->whereHas('tanggalFrekuensiPelaksanaanProject', function (Builder $q) use ($start, $end) {
                                    // Cek apakah tanggal menyilang tahun (misal: Des ke Jan)
                                    if ($start > $end) {
                                        // Jika menyilang, gunakan OR (Bulan >= Des ATAU Bulan <= Jan)
                                        $q->where(function ($subQ) use ($start, $end) {
                                            $subQ->whereRaw("DATE_FORMAT(tanggal_frekuensi_pelaksanaan_projects.tanggal_mulai, '%m-%d') >= ?", [$start])
                                                ->orWhereRaw("DATE_FORMAT(tanggal_frekuensi_pelaksanaan_projects.tanggal_mulai, '%m-%d') <= ?", [$end]);
                                        });
                                    } else {
                                        // Jika di tahun yang sama, gunakan AND seperti biasa
                                        $q->whereRaw("DATE_FORMAT(tanggal_frekuensi_pelaksanaan_projects.tanggal_mulai, '%m-%d') >= ?", [$start])
                                            ->whereRaw("DATE_FORMAT(tanggal_frekuensi_pelaksanaan_projects.tanggal_mulai, '%m-%d') <= ?", [$end]);
                                    }
                                });
                            }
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
                        // 1. Ambil tanggal mulai dari quartal date (Sesuaikan nama relasi Anda)

                        $tenggat = QuartalDate::where('tanggal_mulai', '<=', $record->tanggal_mulai_kegiatan)
                            ->where('tanggal_selesai', '>=', $record->tanggal_mulai_kegiatan)
                            ->first();

                        if (! $tenggat) {
                            return 'Quartal belum diatur';
                        }

                        // 2. Jika perencanaan sudah selesai, hentikan hitung mundur
                        $isSelesai = $record->linimasaProgramKerja->isNotEmpty() &&
                            $record->getUnfinishedPlanningActivities()->isEmpty();

                        if ($isSelesai) {
                            return 'Perencanaan selesai';
                        }

                        // 3. Kalkulasi selisih hari (false agar menghasilkan angka minus jika sudah lewat)
                        // Menggunakan startOfDay() agar perhitungan akurat berbasis pergantian tanggal, bukan jam
                        $tanggalTenggat = $tenggat->tanggal_mulai;
                        $selisihHari = now()->startOfDay()->diffInDays($tanggalTenggat, false);

                        // 4. Return teks berdasarkan kondisi
                        if ($selisihHari < 0) {
                            return 'Lewat Tenggat (' . abs($selisihHari) . ' hari)';
                        } elseif ($selisihHari == 0) {
                            return 'Tenggat Hari Ini!';
                        } elseif ($selisihHari <= 7) {
                            return 'H-' . $selisihHari . ' (Kritis)';
                        } elseif ($selisihHari <= 14) {
                            return 'H-' . $selisihHari . ' (Warning)';
                        } else {
                            return 'H-' . $selisihHari . ' (Aman)';
                        }
                    })
                    ->color(function ($record) {
                        $tenggat = QuartalDate::where('tanggal_mulai', '<=', $record->tanggal_mulai_kegiatan)
                            ->where('tanggal_selesai', '>=', $record->tanggal_mulai_kegiatan)
                            ->first();
                        if (! $tenggat) return 'gray';
                        $tanggalTenggat = $tenggat->tanggal_mulai;

                        $isSelesai = $record->linimasaProgramKerja->isNotEmpty() &&
                            $record->getUnfinishedPlanningActivities()->isEmpty();
                        if ($isSelesai) return 'success';

                        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($tanggalTenggat)->startOfDay(), false);

                        // Color coding logic
                        if ($selisihHari <= 0) return 'danger';    // Merah jika hari H atau lewat
                        if ($selisihHari <= 14) return 'warning';  // Kuning/Orange jika masuk H-14 hingga H-1
                        return 'info';                             // Biru jika masih lebih dari 14 hari
                    })
                    ->icon(function ($record) {
                        $tenggat = QuartalDate::where('tanggal_mulai', '<=', $record->tanggal_mulai_kegiatan)
                            ->where('tanggal_selesai', '>=', $record->tanggal_mulai_kegiatan)
                            ->first();
                        if (! $tenggat) return 'heroicon-m-minus-circle';

                        $isSelesai = $record->linimasaProgramKerja->isNotEmpty() &&
                            $record->getUnfinishedPlanningActivities()->isEmpty();
                        if ($isSelesai) return 'heroicon-m-check-badge';
                        $tanggalTenggat = $tenggat->tanggal_mulai;

                        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($tanggalTenggat)->startOfDay(), false);

                        if ($selisihHari < 0) return 'heroicon-m-exclamation-triangle'; // Ikon bahaya
                        if ($selisihHari == 0) return 'heroicon-m-bell-alert';          // Ikon notifikasi nyala
                        if ($selisihHari <= 14) return 'heroicon-m-clock';              // Ikon jam
                        return 'heroicon-m-calendar-days';                              // Ikon kalender biasa
                    })
                    ->description(function ($record) {
                        // Opsional: Menampilkan tanggal pastinya di bawah tulisan H-X
                        $tenggat = QuartalDate::where('tanggal_mulai', '<=', $record->tanggal_mulai_kegiatan)
                            ->where('tanggal_selesai', '>=', $record->tanggal_mulai_kegiatan)
                            ->first();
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
                    ->badge()
                    ->label('Status approval'),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
