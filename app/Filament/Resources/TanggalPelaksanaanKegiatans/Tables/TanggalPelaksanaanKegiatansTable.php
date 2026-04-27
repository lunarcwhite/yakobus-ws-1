<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables;

use App\Enums\StatusApproval;
use App\Models\QuartalDate;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Request;
use App\Models\TanggalPelaksanaanKegiatan;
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
                            return 'Harap sinkronisasi linimasa terlebih dahulu.';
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
