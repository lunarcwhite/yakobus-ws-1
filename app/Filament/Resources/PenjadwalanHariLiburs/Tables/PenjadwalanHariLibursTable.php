<?php

namespace App\Filament\Resources\PenjadwalanHariLiburs\Tables;

use App\Models\JamIstirahatEfektifKelas;
use App\Models\JamPelajaranEfektifKelas;
use App\Models\Kelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanKelas;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PenjadwalanHariLibursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Hari Libur')
                    ->searchable()
                    ->html()
                    ->formatStateUsing(fn($state, $record) => "
                            <div>
                                <strong>{$state}</strong><br>
                                <span class='text-gray-500 text-sm'>{$record->description}</span>
                            </div>
                        "),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->html()
                    ->getStateUsing(function ($record) {

                        $startDate = $record->start_date ?? null;
                        $endDate = $record->end_date ?? null;

                        if (! $startDate) {
                            return '-';
                        }

                        try {
                            $start = Carbon::parse($startDate)->locale('id')->translatedFormat('d M Y');
                            $end = $endDate
                                ? Carbon::parse($endDate)->locale('id')->translatedFormat('d M Y')
                                : null;
                        } catch (\Exception $e) {
                            return '-';
                        }

                        if ($end && $startDate !== $endDate) {
                            return "<span>{$start} - {$end}</span>";
                        }

                        return "<span>{$start}</span>";
                    })
                    ->sortable('start_date'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['name'],
            ))
            ->filters([
                //
            ])
            ->recordActions([

                EditAction::make()
                    ->using(function (Model $record, array $data): Model {

                        return DB::transaction(function () use ($record, $data) {

                            // 1. Normalisasi
                            if (empty($data['end_date'])) {
                                $data['end_date'] = $data['start_date'];
                            }

                            // 2. RANGE LAMA
                            $oldPeriod = CarbonPeriod::create(
                                $record->start_date,
                                $record->end_date ?? $record->start_date
                            );

                            // 3. RANGE BARU
                            $newPeriod = CarbonPeriod::create(
                                $data['start_date'],
                                $data['end_date']
                            );

                            // 4. RESTORE tanggal lama (generate ulang jadwal)
                            foreach ($oldPeriod as $date) {
                                $tanggal = $date->format('Y-m-d');

                                // cek apakah tanggal ini masih termasuk range baru
                                if ($date->lt($data['start_date']) || $date->gt($data['end_date'])) {

                                    // 🔥 regenerate jadwal efektif
                                    self::generatePenjadwalanEfektifPerTanggal($tanggal);
                                }
                            }

                            // 5. DELETE tanggal baru
                            PenjadwalanEfektif::whereBetween('tanggal_mulai', [
                                $data['start_date'],
                                $data['end_date'],
                            ])->delete();

                            // 6. update record libur
                            $record->update($data);

                            return $record;
                        });
                    }),
                DeleteAction::make()
                    ->after(function ($record) {

                        $period = CarbonPeriod::create(
                            $record->start_date,
                            $record->end_date ?? $record->start_date
                        );

                        foreach ($period as $date) {
                            self::generatePenjadwalanEfektifPerTanggal(
                                $date->format('Y-m-d')
                            );
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function generatePenjadwalanEfektifPerTanggal(string $tanggal): void
    {
        $kelasList = Kelas::all();

        foreach ($kelasList as $kelas) {

            $namaHari = Carbon::parse($tanggal)
                ->locale('id')
                ->isoFormat('dddd');

            $penjadwalanKelas = PenjadwalanKelas::where('id_kelas', $kelas->id)
                ->where('nama_hari', $namaHari)
                ->first();

            if (!$penjadwalanKelas) {
                continue;
            }

            $isLibur = PenjadwalanHariLibur::whereDate('start_date', '<=', $tanggal)
                ->whereDate('end_date', '>=', $tanggal)
                ->exists();

            if ($isLibur) {
                continue;
            }

            // create efektif
            $efektif = PenjadwalanEfektif::firstOrCreate([
                'id_kelas' => $kelas->id,
                'tanggal_mulai' => $tanggal,
                'id_unit' => $kelas->id_organization,
            ], [
                'tanggal_selesai' => $tanggal,
                'nama' => 'Pembelajaran Efektif',
            ]);

            // 3. Attach EfektifKelas if it doesn't already exist

            if ($penjadwalanKelas) {
                $mulai = Carbon::parse($penjadwalanKelas->jam_efektif_mulai_pembelajaran);
                $selesai = Carbon::parse($penjadwalanKelas->jam_efektif_selesai_pembelajaran);

                $durasiJp = $mulai->diffInHours($selesai, true);

                $efektifKelas = PenjadwalanEfektifKelas::firstOrCreate(
                    [
                        'id_penjadwalan_efektif' => $efektif->id,
                        'id_penjadwalan_kelas' => $penjadwalanKelas->id,
                    ],
                    [
                        'id_penjadwalan_efektif' => $efektif->id,
                        'id_penjadwalan_kelas' => $penjadwalanKelas->id,
                        'jam_mulai_sekolah' => $penjadwalanKelas->jam_mulai_sekolah,
                        'jam_selesai_sekolah' => $penjadwalanKelas->jam_selesai_sekolah,
                        'jam_efektif_mulai_pembelajaran' => $penjadwalanKelas->jam_efektif_mulai_pembelajaran,
                        'jam_efektif_selesai_pembelajaran' => $penjadwalanKelas->jam_efektif_selesai_pembelajaran,
                        'durasi_jp' => $durasiJp,
                    ]
                );

                JamPelajaranEfektifKelas::where('id_penjadwalan_efektif_kelas', $efektifKelas->id)->delete();
                JamIstirahatEfektifKelas::where('id_penjadwalan_efektif_kelas', $efektifKelas->id)->delete();

                // --- COPY JAM PELAJARAN (MASTER -> EFEKTIF) ---
                $jamPelajaranMaster = $penjadwalanKelas->jamPelajaran->map(function ($jp) use ($efektifKelas) {
                    return [
                        'id_penjadwalan_efektif_kelas' => $efektifKelas->id,
                        'jam_mulai' => $jp->jam_mulai,
                        'jam_selesai' => $jp->jam_selesai,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->toArray();
                JamPelajaranEfektifKelas::insert($jamPelajaranMaster);

                // --- COPY JAM ISTIRAHAT (MASTER -> EFEKTIF) ---
                $jamIstirahatMaster = $penjadwalanKelas->jamIstirahat->map(function ($istirahat) use ($efektifKelas) {
                    return [
                        'id_penjadwalan_efektif_kelas' => $efektifKelas->id,
                        'jam_mulai' => $istirahat->jam_mulai,
                        'jam_selesai' => $istirahat->jam_selesai,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->toArray();
                JamIstirahatEfektifKelas::insert($jamIstirahatMaster);
            }
        }
    }
}
