<?php

namespace App\Services;

use App\Models\PenjadwalanHariLibur;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class SyncHariLiburNasionalFromApi
{
    public static function execute(): array
    {
        DB::beginTransaction();

        try {
            $apiUrl = config('services.endpoint_hari_libur_nasional');
            $response = Http::timeout(30)->get($apiUrl);

            if (!$response->successful()) {
                throw new Exception("API Request gagal.");
            }

            /**
             * [
             *   { "date": "2026-01-01", "name": "Tahun Baru 2026 Masehi" },
             *   ...
             * ]
             */

            // 1) Ambil & urutkan data berdasarkan date
            $holidays = collect($response->json())
                ->filter(fn($row) => !empty($row['date']) && !empty($row['name']))
                ->sortBy('date')
                ->values();

            // 2) Grouping: nama sama + tanggal berurutan (selisih 1 hari)
            $groupedHolidays = [];
            $currentGroup = null;

            foreach ($holidays as $row) {
                $name = trim((string) $row['name']);
                $date = Carbon::parse($row['date'])->startOfDay();

                if ($currentGroup === null) {
                    $currentGroup = [
                        'name'       => $name,
                        'start_date' => $date->format('Y-m-d'),
                        'end_date'   => $date->format('Y-m-d'),
                        '_last_date' => $date, // internal helper
                    ];
                    continue;
                }

                $lastDate = $currentGroup['_last_date'];
                $isSameName = $currentGroup['name'] === $name;
                $isConsecutive = $date->diffInDays($lastDate) === 1;

                if ($isSameName && $isConsecutive) {
                    // lanjutkan range
                    $currentGroup['end_date'] = $date->format('Y-m-d');
                    $currentGroup['_last_date'] = $date;
                } else {
                    // tutup group lama, mulai group baru
                    unset($currentGroup['_last_date']);
                    $groupedHolidays[] = $currentGroup;

                    $currentGroup = [
                        'name'       => $name,
                        'start_date' => $date->format('Y-m-d'),
                        'end_date'   => $date->format('Y-m-d'),
                        '_last_date' => $date,
                    ];
                }
            }

            if ($currentGroup !== null) {
                unset($currentGroup['_last_date']);
                $groupedHolidays[] = $currentGroup;
            }

            // 3) Simpan ke DB
            foreach ($groupedHolidays as $data) {
                PenjadwalanHariLibur::updateOrCreate(
                    [
                        'name'       => $data['name'],
                        'start_date' => $data['start_date'],
                    ],
                    [
                        'end_date' => $data['end_date'],
                        // 'description' => 'Sinkronisasi Otomatis API',
                    ]
                );
            }

            DB::commit();

            return [
                'success' => true,
                'message' => "Berhasil menyinkronkan " . count($groupedHolidays) . " grup hari libur.",
                'data'    => $groupedHolidays,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Sync Hari Libur Gagal: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
