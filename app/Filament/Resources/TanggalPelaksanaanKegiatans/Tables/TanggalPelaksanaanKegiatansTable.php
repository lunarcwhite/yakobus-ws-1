<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables;

use App\Models\QuartalDate;
use Carbon\Carbon;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Request;

class TanggalPelaksanaanKegiatansTable
{
    public static function configure(Table $table): Table
    {
        $idProgramKerja = Request::query('idProgramKerja');
        $namaProgramKerja = Request::query('namaProgramKerja');

        return $table
            ->heading(function () use ($namaProgramKerja) {
                // Perbaikan minor: Tambahkan kurung pada ?? agar string tidak error saat null
                return "List event dari project " . ($namaProgramKerja ?? '');
            })
            ->modifyQueryUsing(function (Builder $query) use ($idProgramKerja) {
                return $query->where('id_program_kerja', $idProgramKerja)
                    // 1. Eager Load Relasi
                    ->with('eventSatuJoin:id_event_1,nama_kegiatan') // Optimal: Ambil kolom yg butuh saja

                    // 2. Filter id_event_2 menggunakan Relasi Eloquent (Sangat Cepat & Hemat Memori)
                    // Pastikan Anda sudah membuat relasi eventDuaJoin() di model TanggalPelaksanaanKegiatan
                    ->whereDoesntHave('eventDuaJoin')
                    ->orderBy('tanggal_mulai_kegiatan', 'asc');

                /* Alternatif jika Anda TIDAK ingin menggunakan relasi whereDoesntHave:
                    ->whereNotIn('id', function ($subquery) {
                        $subquery->select('id_event_2')
                                 ->from('join_tanggal_pelaksanaan_kegiatans')
                                 ->whereNotNull('id_event_2');
                    });
                    */
            })
            // ->filters([
            //     SelectFilter::make('quartal_filter')
            //         ->schema([
            //             Select::make('quartal_id')
            //                 ->label('Filter Quartal')
            //                 ->options(function () {
            //                     return QuartalDate::all()->mapWithKeys(function ($q) {
            //                         $start = Carbon::parse($q->tanggal_mulai)->format('d M');
            //                         $end = Carbon::parse($q->tanggal_selesai)->format('d M');
            //                         return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
            //                     });
            //                 })
            //                 ->placeholder('Pilih Quartal')
            //                 // TAMBAHKAN KODE DEFAULT DI SINI
            //                 ->default(function () {
            //                     // Ambil tanggal hari ini, tapi ubah tahunnya ke 2000 (sesuai data dummy di DB)
            //                     $fakeCurrentDate = now()->year(2000)->format('Y-m-d');

            //                     // Cari quartal di mana tanggal hari ini berada di antara mulai dan selesai
            //                     $currentQuartal = QuartalDate::whereDate('tanggal_mulai', '<=', $fakeCurrentDate)
            //                         ->whereDate('tanggal_selesai', '>=', $fakeCurrentDate)
            //                         ->first();

            //                     // Kembalikan ID-nya jika ketemu, jika tidak kembalikan null
            //                     return $currentQuartal?->id;
            //                 })
            //         ])
            //         ->query(function (Builder $query, array $data): Builder {
            //             if (!empty($data['quartal_id'])) {
            //                 $quartal = QuartalDate::find($data['quartal_id']);

            //                 if ($quartal) {
            //                     $start = Carbon::parse($quartal->tanggal_mulai)->format('m-d');
            //                     $end = Carbon::parse($quartal->tanggal_selesai)->format('m-d');

            //                     return $query->whereHas('tanggalFrekuensiPelaksanaanProject', function (Builder $q) use ($start, $end) {
            //                         $q->whereRaw("DATE_FORMAT(tanggal_mulai, '%m-%d') >= ?", [$start])
            //                             ->whereRaw("DATE_FORMAT(tanggal_mulai, '%m-%d') <= ?", [$end]);
            //                     });
            //                 }
            //             }

            //             return $query;
            //         })
            // ])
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
