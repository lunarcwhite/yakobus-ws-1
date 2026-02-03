<?php

namespace App\Imports;

use App\Models\PenjadwalanHariLibur;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class HariLiburImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        DB::beginTransaction();

        try {
            // 1) normalisasi dulu
            $rows = collect();

            foreach ($collection as $row) {
                $nameRaw = $row['dayoff'] ?? null;
                $dateRaw = $row['tanggal'] ?? null;

                if (empty($nameRaw) || empty($dateRaw)) {
                    continue;
                }

                $rows->push([
                    'name' => trim((string) $nameRaw),
                    'date' => $this->normalizeExcelDate($dateRaw), // Y-m-d
                ]);
            }

            if ($rows->isEmpty()) {
                DB::rollBack();
                return;
            }

            // 2) urutkan berdasarkan tanggal supaya grouping stabil
            $rows = $rows->sortBy('date')->values();

            /**
             * 3) grouping:
             * - name sama
             * - selisih dari end_date terakhir <= 7 hari
             * - kalau > 7 hari => buat grup baru walaupun name sama
             */
            $groups = [];
            $lastIndexByName = []; // name => index grup terakhir

            foreach ($rows as $row) {
                $name = $row['name'];
                $date = Carbon::parse($row['date'])->startOfDay();

                if (!isset($lastIndexByName[$name])) {
                    // belum pernah ada grup untuk name ini
                    $groups[] = [
                        'name'       => $name,
                        'start_date' => $date->format('Y-m-d'),
                        'end_date'   => $date->format('Y-m-d'),
                    ];

                    $lastIndexByName[$name] = count($groups) - 1;
                    continue;
                }

                $idx = $lastIndexByName[$name];
                $endDate = Carbon::parse($groups[$idx]['end_date'])->startOfDay();

                // RULE 7 HARI: compare ke end_date terakhir grup itu
                $diff = $endDate->diffInDays($date); // non-negative (karena sudah sort)

                if ($diff <= 7) {
                    // gabung ke grup yang sama => cukup update end_date (karena sorted)
                    $groups[$idx]['end_date'] = $date->format('Y-m-d');
                } else {
                    // terlalu jauh => buat grup baru
                    $groups[] = [
                        'name'       => $name,
                        'start_date' => $date->format('Y-m-d'),
                        'end_date'   => $date->format('Y-m-d'),
                    ];

                    $lastIndexByName[$name] = count($groups) - 1;
                }
            }

            // 4) simpan ke DB
            foreach ($groups as $data) {
                PenjadwalanHariLibur::updateOrCreate(
                    [
                        'name'       => $data['name'],
                        'start_date' => $data['start_date'], // biar grup beda tetap masuk
                    ],
                    [
                        'end_date' => $data['end_date'],
                        // 'description' => null,
                    ]
                );
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Anti-1970: normalisasi tanggal Excel
     */
    protected function normalizeExcelDate(mixed $value): string
    {
        if (is_numeric($value)) {
            return Carbon::instance(
                ExcelDate::excelToDateTimeObject($value)
            )->format('Y-m-d');
        }

        return Carbon::parse((string) $value)->format('Y-m-d');
    }
}
