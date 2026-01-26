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
        try {
            $apiUrl = config('services.endpoint_hari_libur_nasional');
            $response = Http::timeout(30)->get($apiUrl);

            if (!$response->successful()) {
                throw new Exception("API Request gagal.");
            }

            // 1. Filter hanya hari libur nasional & urutkan berdasarkan tanggal
            $holidays = collect($response->json())
                ->where('is_national_holiday', true)
                ->sortBy('holiday_date');

            // 2. Kelompokkan data berdasarkan nama yang sama & tanggal berdekatan
            $groupedHolidays = [];

            foreach ($holidays as $item) {
                $name = $item['holiday_name'];
                $date = Carbon::parse($item['holiday_date']);

                $found = false;
                // Cek apakah sudah ada grup dengan nama yang sama
                foreach ($groupedHolidays as $key => $group) {
                    if ($group['name'] === $name) {
                        $lastDate = Carbon::parse($group['end_date']);

                        // Jika selisih tanggal kurang dari atau sama dengan 7 hari
                        if ($date->diffInDays($lastDate) <= 7) {
                            $groupedHolidays[$key]['end_date'] = $date->format('Y-m-d');
                            $found = true;
                            break;
                        }
                    }
                }

                if (!$found) {
                    $groupedHolidays[] = [
                        'name'       => $name,
                        'start_date' => $date->format('Y-m-d'),
                        'end_date'   => $date->format('Y-m-d'),
                    ];
                }
            }

            // 3. Simpan ke Database dengan Transaction
            DB::beginTransaction();
            foreach ($groupedHolidays as $data) {
                PenjadwalanHariLibur::updateOrCreate(
                    [
                        'name'       => $data['name'],
                        'start_date' => $data['start_date'],
                    ],
                    [
                        'end_date'    => $data['end_date'],
                        // 'description' => 'Sinkronisasi Otomatis API',
                    ]
                );
            }
            DB::commit();

            return [
                'success' => true,
                'message' => "Berhasil menyinkronkan " . count($groupedHolidays) . " grup hari libur.",
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Sync Hari Libur Gagal: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
