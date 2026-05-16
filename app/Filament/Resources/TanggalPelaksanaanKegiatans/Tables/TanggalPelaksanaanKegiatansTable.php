<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables;

use App\Models\QuartalDate;
use Carbon\Carbon;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Request;
use App\Models\TanggalPelaksanaanKegiatan;

class TanggalPelaksanaanKegiatansTable
{
    public static function configure(Table $table): Table
    {
        $idProgramKerja = Request::query('idProgramKerja');
        $namaProgramKerja = Request::query('namaProgramKerja');

        return $table
            ->heading(function () use ($namaProgramKerja) {
                return "List event dari project " . ($namaProgramKerja ?? '');
            })
            ->modifyQueryUsing(function (Builder $query) use ($idProgramKerja) {
                return $query->where('id_program_kerja', $idProgramKerja)
                    // Eager Load Relasi
                    ->with('eventSatuJoin:id_event_1,nama_kegiatan') // Optimal: Ambil kolom yg butuh saja
                    ->whereDoesntHave('eventDuaJoin')
                    ->orderBy('tanggal_mulai_kegiatan', 'asc');
            })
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
                        $fakeCurrentDate = now()->year(2000)->format('Y-m-d');

                        $currentQuartal = QuartalDate::whereDate('tanggal_mulai', '<=', $fakeCurrentDate)
                            ->whereDate('tanggal_selesai', '>=', $fakeCurrentDate)
                            ->first();

                        return $currentQuartal?->id;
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
                TextColumn::make('jam_mulai'),
                TextColumn::make('jam_selesai'),
                TextColumn::make('frekuensi'),
                TextColumn::make('status_perencanaan')
                    ->label('Status perencanaan')
                    ->badge()
                    ->color('success')
                    ->state(function () {
                        return "Perencaan event selesai";
                    }),
            ])

            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
