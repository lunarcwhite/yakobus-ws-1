<?php

namespace App\Jobs;

use App\Models\JamIstirahatEfektifKelas;
use App\Models\JamPelajaranEfektifKelas;
use App\Models\Kelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanKelas;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProcessClassSchedules implements ShouldQueue
{
    use Queueable;

    public $data;

    public $user;

    /**
     * Create a new job instance.
     */
    public function __construct(array $data, User $user)
    {
        $this->data = $data;
        $this->user = $user;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $data = $this->data;
        $user = $this->user;
        $year = intval($data['year']);
        $classIds = $data['id_kelas'] ?? [];

        // 1. Identify SELECTED ranges
        $selectedRanges = [];
        foreach ($data as $key => $values) {
            if (Str::startsWith($key, 'weeks_') && is_array($values)) {
                $selectedRanges = array_merge($selectedRanges, $values);
            }
        }

        // 2. Identify ALL POSSIBLE ranges
        $allYearWeeks = [];
        $startDate = Carbon::createFromDate($year, 1, 1);
        if (! $startDate->isMonday()) {
            $startDate->next(Carbon::MONDAY);
        }
        $currentDate = $startDate->copy();
        while ($currentDate->year == $year) {
            $weekStart = $currentDate->copy();
            $weekEnd = $currentDate->copy()->addDays(4);
            $val = $weekStart->format('Y-m-d') . '|' . $weekEnd->format('Y-m-d');
            $allYearWeeks[] = $val;
            $currentDate->addWeek();
        }

        $holidayDates = PenjadwalanHariLibur::pluck('start_date')->map(fn($d) => Carbon::parse($d)->format('Y-m-d'))->toArray();

        DB::beginTransaction();

        try {
            $createdCount = 0;
            $deletedCount = 0;

            // Iterate over the weeks of class
            if (! empty($classIds)) {
                foreach ($classIds as $classId) {
                    $kelas = Kelas::find($classId);
                    $durasiJp = $kelas->durasi_per_jp ?? 0;

                    foreach ($allYearWeeks as $weekRange) {
                        [$startStr, $endStr] = explode('|', $weekRange);
                        $period = CarbonPeriod::create($startStr, $endStr);

                        // Is this week in the selected list?
                        if (in_array($weekRange, $selectedRanges)) {
                            // --- CASE: CHECKED (Create/Ensure Exists) ---
                            foreach ($period as $date) {
                                $dateStr = $date->format('Y-m-d');

                                // Skip jika hari libur
                                if (in_array($dateStr, $holidayDates)) {
                                    continue;
                                }

                                $exists = PenjadwalanEfektif::where('nama', 'Pembelajaran Efektif')
                                    ->where('id_kelas', $classId)
                                    ->where('tanggal_mulai', $dateStr)
                                    ->exists();

                                if ($exists) {
                                    continue;
                                }

                                $efektif = PenjadwalanEfektif::create([
                                    'id_unit' => $user->id_organization,
                                    'id_kelas' => $classId,
                                    'nama' => 'Pembelajaran Efektif',
                                    'kategori' => 'cat-1',
                                    'tanggal_mulai' => $dateStr,
                                    'tanggal_selesai' => $dateStr,
                                    'created_by' => $user->id_organization ?? $user->id_organization ?? null,
                                ]);

                                $namaHari = $date->locale('id')->isoFormat('dddd');

                                // 2. Dapatkan data PenjadwalanKelas dengan kelas ini yang sesuai dengan nama hari
                                $penjadwalanKelas = PenjadwalanKelas::where('id_kelas', $classId)
                                    ->where('nama_hari', $namaHari)
                                    ->first();

                                // 3. Create PenjadwalanEfektifKelas jika jadwal master untuk hari tersebut ditemukan
                                if ($penjadwalanKelas) {
                                    $efektifKelas = PenjadwalanEfektifKelas::create([
                                        'id_penjadwalan_efektif' => $efektif->id,
                                        'id_penjadwalan_kelas' => $penjadwalanKelas->id,
                                        'jam_mulai_sekolah' => $penjadwalanKelas->jam_mulai_sekolah,
                                        'jam_selesai_sekolah' => $penjadwalanKelas->jam_selesai_sekolah,
                                        'jam_efektif_mulai_pembelajaran' => $penjadwalanKelas->jam_efektif_mulai_pembelajaran,
                                        'jam_efektif_selesai_pembelajaran' => $penjadwalanKelas->jam_efektif_selesai_pembelajaran,
                                        'durasi_jp' => $durasiJp,
                                    ]);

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
                                // PenjadwalanAktivitasApproval::create([
                                //     'activity_id' => $aktivitas->id,
                                //     'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                                //     'status' => 'approved',
                                // ]);

                                // PenjadwalanAktivitasUnit::create([
                                //     'activity_id' => $aktivitas->id,
                                //     'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                                // ]);

                                // AktivitasOrganisasi::create([
                                //     'id_aktivitas' => $aktivitas->id,
                                //     'id_organization' => $user->id_organization ?? $user->id_organization ?? null,
                                // ]);

                                $createdCount++;
                            }
                        } else {
                            // --- CASE: UNCHECKED (Delete if Exists) ---
                            foreach ($period as $date) {
                                $deleted = PenjadwalanEfektif::where('nama', 'Pembelajaran Efektif')
                                    ->where('id_kelas', $classId)
                                    ->where('tanggal_mulai', $date->format('Y-m-d'))
                                    ->delete();

                                if ($deleted) {
                                    $deletedCount++;
                                }
                            }
                        }
                    }
                }
            } else {
                foreach ($allYearWeeks as $weekRange) {
                    [$startStr, $endStr] = explode('|', $weekRange);
                    $period = CarbonPeriod::create($startStr, $endStr);

                    // Is this week in the selected list?
                    if (in_array($weekRange, $selectedRanges)) {
                        // --- CASE: CHECKED (Create/Ensure Exists) ---
                        foreach ($period as $date) {
                            $dateStr = $date->format('Y-m-d');

                            // Skip jika hari libur
                            if (in_array($dateStr, $holidayDates)) {
                                continue;
                            }

                            $exists = PenjadwalanEfektif::where('nama', 'Pembelajaran Efektif')
                                ->where('id_unit', $user->id_organization ?? $user->id_organization ?? null)
                                ->where('tanggal_mulai', $dateStr)
                                ->exists();

                            if ($exists) {
                                continue;
                            }

                            $efektif = PenjadwalanEfektif::create([
                                'id_unit' => $user->id_organization,
                                'id_kelas' => null,
                                'nama' => 'Pembelajaran Efektif',
                                'kategori' => 'cat-1',
                                'tanggal_mulai' => $dateStr,
                                'tanggal_selesai' => $dateStr,
                                'created_by' => $user->id_organization ?? $user->id_organization ?? null,
                            ]);

                            // PenjadwalanAktivitasApproval::create([
                            //     'activity_id' => $aktivitas->id,
                            //     'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                            //     'status' => 'approved',
                            // ]);

                            // PenjadwalanAktivitasUnit::create([
                            //     'activity_id' => $aktivitas->id,
                            //     'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                            // ]);

                            // AktivitasOrganisasi::create([
                            //     'id_aktivitas' => $aktivitas->id,
                            //     'id_organization' => $user->id_organization ?? $user->id_organization ?? null,
                            // ]);

                            $createdCount++;
                        }
                    } else {
                        // --- CASE: UNCHECKED (Delete if Exists) ---
                        foreach ($period as $date) {
                            $deleted = PenjadwalanEfektif::where('nama', 'Pembelajaran Efektif')
                                ->where('id_unit', $user->id_organization ?? null)
                                ->where('tanggal_mulai', $date->format('Y-m-d'))
                                ->delete();

                            if ($deleted) {
                                $deletedCount++;
                            }
                        }
                    }
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Job Failed: ' . $e->getMessage());
        }
    }
}
