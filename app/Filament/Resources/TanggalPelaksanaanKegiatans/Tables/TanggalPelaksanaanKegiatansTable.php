<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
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
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
