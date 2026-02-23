<?php

namespace App\Http\Controllers;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Enum;

class PenjadwalanProjectApiController extends Controller
{
    /**
     * Return projects (all units).
     */
    public function getProject(Request $request)
    {
        $query = $this->buildBaseQuery($request);

        $activities = $query->orderBy('tanggal_mulai_kegiatan', 'desc')->get();

        $mapped = $this->expandActivities($activities, $request);

        return response()->json([
            'success' => true,
            'message' => 'Get project successfully',
            'data' => $mapped->values(),
        ], 200);
    }

    /**
     * Return projects for a specific unit/organization (by name).
     */
    public function getProjectByUnit(Request $request, $unitName)
    {
        $unit = Organization::where('nama_organization', $unitName)->firstOrFail();

        $query = $this->buildBaseQuery($request);

        // filter by organization through programKerja
        $query->whereHas('programKerja', function ($q) use ($unit) {
            $q->where('id_organization', $unit->id);
        });

        $activities = $query->orderBy('tanggal_mulai_kegiatan', 'desc')->get();

        $mapped = $this->expandActivities($activities, $request, $unitName);

        return response()->json([
            'success' => true,
            'message' => "Get project for unit {$unitName} successfully",
            'data' => $mapped->values(),
        ], 200);
    }

    /**
     * GET ONE occurrence by activity id + date (YYYY-MM-DD)
     *
     * Routes idea:
     * GET /api/projects/{id}/{date}
     * GET /api/projects/{id}?date=YYYY-MM-DD
     */
    public function getOneProject($id)
    {
        $activity = TanggalPelaksanaanKegiatan::with([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'biWeeklyDates',
            'sasaranPeserta',
        ])->findOrFail($id);

        $kategoriId = optional(optional($activity->programKerja)->kategoriOutcome)->id_pj_categories;
        $kategoriName = optional(optional(optional($activity->programKerja)->kategoriOutcome)->penjadwalanKategori)->name;

        return response()->json([
            'success' => true,
            'message' => 'Get project detail successfully',
            'data' => [
                'id' => $activity->id,
                'nama_kegiatan' => $activity->nama_kegiatan,
                'tanggal_mulai_kegiatan' => $activity->tanggal_mulai_kegiatan,
                'tanggal_selesai_kegiatan' => $activity->tanggal_selesai_kegiatan,
                'jam_mulai' => $activity->jam_mulai,
                'jam_selesai' => $activity->jam_selesai,
                'frekuensi' => $activity->frekuensi,
                'pelaksanaan_termasuk_hari_weekend' => (bool) $activity->pelaksanaan_termasuk_hari_weekend,
                'created_at' => $activity->created_at?->toIso8601String(),

                'kategori' => $kategoriId,
                'kategoriName' => $kategoriName,

                'biWeeklyDates' => $activity->biWeeklyDates ? [
                    'hari1' => $activity->biWeeklyDates->hari1,
                    'hari2' => $activity->biWeeklyDates->hari2,
                ] : null,

                'programKerja' => $activity->programKerja ? [
                    'id' => $activity->programKerja->id,
                    'nama' => $activity->programKerja->nama_program_kerja,
                    'kode' => $activity->programKerja->kode_program_kerja,
                    'statusApproval' => $activity->programKerja->status_approval->getLabel(),
                ] : null,

                'sasaranPeserta' => $activity->sasaranPeserta->map(function ($sasaran) {
                    return [
                        'jumlah_peserta' => $sasaran->jumlah_peserta,
                        'jenjang' => optional($sasaran->jenjang)->jenjang,
                        'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                    ];
                }),
            ],
        ], 200);
    }

    /**
     * EDIT / UPDATE an activity (TanggalPelaksanaanKegiatan)
     *
     * Routes idea:
     * PUT/PATCH /api/projects/{id}
     */
    public function editProject(Request $request, $id)
    {
        $activity = TanggalPelaksanaanKegiatan::with('biWeeklyDates')->findOrFail($id);

        // Basic validation (adjust rules to your model constraints)
        $validated = $request->validate([
            'nama_kegiatan' => ['sometimes', 'string', 'max:255'],
            'tanggal_mulai_kegiatan' => ['sometimes', 'date'],
            'tanggal_selesai_kegiatan' => ['sometimes', 'date'],
            'jam_mulai' => ['sometimes', 'nullable', 'date_format:H:i'],
            'jam_selesai' => ['sometimes', 'nullable', 'date_format:H:i'],
            'pelaksanaan_termasuk_hari_weekend' => ['sometimes', 'boolean'],
            'frekuensi' => ['sometimes', new Enum(StatusFrekuensi::class)],
            // bi-weekly optional fields (if client wants to update)
            'biweekly.hari1' => ['sometimes', 'nullable', 'string'],
            'biweekly.hari2' => ['sometimes', 'nullable', 'string'],
        ]);

        // Apply simple fields
        foreach ([
            'nama_kegiatan',
            'tanggal_mulai_kegiatan',
            'tanggal_selesai_kegiatan',
            'jam_mulai',
            'jam_selesai',
            'pelaksanaan_termasuk_hari_weekend',
            'frekuensi',
        ] as $field) {
            if ($request->has($field)) {
                $activity->{$field} = $request->input($field);
            }
        }

        $activity->save();

        // Update biWeeklyDates if provided
        if ($request->has('biweekly')) {
            $bi = $request->input('biweekly', []);
            $relation = $activity->biWeeklyDates;

            if ($relation) {
                $relation->hari1 = $bi['hari1'] ?? $relation->hari1;
                $relation->hari2 = $bi['hari2'] ?? $relation->hari2;
                $relation->save();
            } else {
                // create relation if model allows mass assignment
                $activity->biWeeklyDates()->create([
                    'hari1' => $bi['hari1'] ?? null,
                    'hari2' => $bi['hari2'] ?? null,
                ]);
            }
        }

        // reload relations after update
        $activity->load(['programKerja.kategoriOutcome.penjadwalanKategori', 'biWeeklyDates']);

        return response()->json([
            'success' => true,
            'message' => 'Activity updated successfully',
            'data' => [
                'id' => $activity->id,
                'nama_kegiatan' => $activity->nama_kegiatan,
                'tanggal_mulai_kegiatan' => $activity->tanggal_mulai_kegiatan,
                'tanggal_selesai_kegiatan' => $activity->tanggal_selesai_kegiatan,
                'jam_mulai' => $activity->jam_mulai,
                'jam_selesai' => $activity->jam_selesai,
                'frekuensi' => $activity->frekuensi->getLabel(),
                'pelaksanaan_termasuk_hari_weekend' => (bool) $activity->pelaksanaan_termasuk_hari_weekend,
                'biWeeklyDates' => $activity->biWeeklyDates ? [
                    'hari1' => $activity->biWeeklyDates->hari1,
                    'hari2' => $activity->biWeeklyDates->hari2,
                ] : null,
            ],
        ], 200);
    }

    /* ----------------
     |  helper methods
     * ---------------- */

    private function buildBaseQuery(Request $request)
    {
        $query = TanggalPelaksanaanKegiatan::with([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'programKerja',
            'biWeeklyDates',
            'sasaranPeserta',
        ]);

        if ($request->has('kategori') && $request->kategori) {
            $query->whereHas('programKerja.kategoriOutcome', function ($q) use ($request) {
                $q->where('id_pj_categories', $request->kategori);
            });
        }

        if ($request->has('kelas') && $request->kelas) {
            $query->whereHas('sasaranPeserta.jenjang.kelas', function ($q) use ($request) {
                // Assuming 'kelas' in request is the ID of the class
                $q->where('id', $request->kelas);
                // Or if you are filtering by name: $q->where('nama_kelas', $request->kelas);
            });
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->where(function ($q) use ($request) {
                $q->where('tanggal_mulai_kegiatan', '<=', $request->end_date)
                    ->where('tanggal_selesai_kegiatan', '>=', $request->start_date);
            });
        } elseif ($request->has('start_date')) {
            $query->where('tanggal_selesai_kegiatan', '>=', $request->start_date);
        } elseif ($request->has('end_date')) {
            $query->where('tanggal_mulai_kegiatan', '<=', $request->end_date);
        }

        $user = Auth::user();

        if (! $user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            $query->whereHas('programKerja', function ($q) use ($user) {
                $q->where('id_organization', $user->id_organization);
            });
        }

        return $query;
    }

    private function expandActivities($activities, Request $request, $unitName = null)
    {
        return $activities->flatMap(function ($activity) use ($request, $unitName) {
            $startDate = Carbon::parse($activity->tanggal_mulai_kegiatan);
            $endDate = Carbon::parse($activity->tanggal_selesai_kegiatan);
            $includeWeekend = (bool) $activity->pelaksanaan_termasuk_hari_weekend;

            $reqStart = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : $startDate->copy();
            $reqEnd = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : $endDate->copy();

            $loopStart = $startDate->copy()->max($reqStart);
            $loopEnd = $endDate->copy()->min($reqEnd);

            if ($loopStart->gt($loopEnd)) {
                return [];
            }

            $datesToProcess = $this->generateOccurrences($activity, $loopStart, $loopEnd, $includeWeekend);

            return collect($datesToProcess)->map(function ($date) use ($activity, $unitName) {
                return $this->mapOccurrence($activity, $date, $unitName);
            });
        });
    }

    /**
     * Return a mapped occurrence array for a single date & activity.
     */
    private function mapOccurrence($activity, Carbon $date, $unitName = null): array
    {
        $kategoriId = optional(optional($activity->programKerja)->kategoriOutcome)->id_pj_categories;
        $kategoriName = optional(optional(optional($activity->programKerja)->kategoriOutcome)->penjadwalanKategori)->name;

        return [
            'id' => $activity->id,
            'unique_id' => $activity->id.'_'.$date->format('Ymd'),
            'nama' => $activity->nama_kegiatan,

            'kategori' => $kategoriId,
            'kategoriName' => $kategoriName,

            'tanggalMulai' => $date->format('Y-m-d'),
            'tanggalSelesai' => $date->format('Y-m-d'),
            'hari' => Hari::fromCarbon($date)->value,

            'jamMulai' => $activity->jam_mulai,
            'jamSelesai' => $activity->jam_selesai,
            'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,

            'unit' => $unitName ?? $activity->programKerja->organization->nama_organization,
            'frekuensi' => $activity->frekuensi->getLabel(),
            'programKerja' => $activity->programKerja ? [
                'id' => $activity->programKerja->id,
                'nama' => $activity->programKerja->nama_program_kerja,
                'kode' => $activity->programKerja->kode_program_kerja,
                'statusApproval' => optional($activity->programKerja->status_approval)->value,
            ] : null,
            'sasaranPeserta' => $activity->sasaranPeserta->map(function ($sasaran) {
                return [
                    'jumlah_peserta' => $sasaran->jumlah_peserta,
                    'jenjang' => optional($sasaran->jenjang)->jenjang,
                    'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                ];
            }),
        ];
    }

    /**
     * Generate array of Carbon occurrences for an activity between loopStart and loopEnd.
     * (Same logic as prior refactor)
     *
     * @return Carbon[] array
     */
    private function generateOccurrences($activity, Carbon $loopStart, Carbon $loopEnd, bool $includeWeekend = false): array
    {
        $dates = [];
        $startDate = Carbon::parse($activity->tanggal_mulai_kegiatan);
        $freq = $activity->frekuensi;

        // if ($freq === StatusFrekuensi::Sekali) {
        //     if ($startDate->gte($loopStart) && $startDate->lte($loopEnd)) {
        //         if ($includeWeekend || ! $startDate->isWeekend()) {
        //             $dates[] = $startDate->copy();
        //         }
        //     }

        //     return $dates;
        // }

        if ($freq === StatusFrekuensi::BiWeekly) {
            $biWeeklyConfig = $activity->biWeeklyDates;
            if (! $biWeeklyConfig) {
                return [];
            }

            $targetDays = [
                Hari::carbonDowFromIndo($biWeeklyConfig->hari1),
                Hari::carbonDowFromIndo($biWeeklyConfig->hari2),
            ];

            $curr = $loopStart->copy();
            while ($curr->lte($loopEnd)) {
                if (! $includeWeekend && $curr->isWeekend()) {
                    $curr->addDay();

                    continue;
                }
                if (in_array($curr->dayOfWeek, $targetDays, true)) {
                    $dates[] = $curr->copy();
                }
                $curr->addDay();
            }

            return $dates;
        }

        if ($freq === StatusFrekuensi::Harian) {
            $curr = $loopStart->copy();
            while ($curr->lte($loopEnd)) {
                if (! $includeWeekend && $curr->isWeekend()) {
                    $curr->addDay();

                    continue;
                }
                $dates[] = $curr->copy();
                $curr->addDay();
            }

            return $dates;
        }

        if ($freq === StatusFrekuensi::Mingguan) {
            $curr = $startDate->copy();
            if ($curr->lt($loopStart)) {
                $weeksDiff = $curr->diffInWeeks($loopStart);
                $curr->addWeeks($weeksDiff);
                if ($curr->lt($loopStart)) {
                    $curr->addWeek();
                }
            }

            while ($curr->lte($loopEnd)) {
                if (! $includeWeekend && $curr->isWeekend()) {
                    $curr->addWeek();

                    continue;
                }
                $dates[] = $curr->copy();
                $curr->addWeek();
            }

            return $dates;
        }

        if ($freq === StatusFrekuensi::Bulanan) {
            $curr = $startDate->copy();
            if ($curr->lt($loopStart)) {
                $monthsDiff = $curr->diffInMonths($loopStart);
                $curr->addMonths($monthsDiff);
                if ($curr->lt($loopStart)) {
                    $curr->addMonth();
                }
            }

            while ($curr->lte($loopEnd)) {
                if (! $includeWeekend && $curr->isWeekend()) {
                    $curr->addMonth();

                    continue;
                }
                $dates[] = $curr->copy();
                $curr->addMonth();
            }

            return $dates;
        }

        return $dates;
    }
}
