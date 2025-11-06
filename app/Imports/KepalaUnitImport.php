<?php

namespace App\Imports;

use App\Models\Employee;
use App\Models\KepalaUnit;
use App\Models\Organization;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KepalaUnitImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $index => $row) {
            try {

                if (empty($row['id_organization']) && empty($row['id_employee'])) {
                    continue;
                }

                $unit = $row['id_organization'] ?? null;
                $employee = $row['id_employee'] ?? null;

                $organization = Organization::where('nama_organization', $unit)->first();
                if (! $organization) {
                    Log::warning('Row '.($index + 2).": Organization '{$unit}' not found");

                    continue;
                }

                $employeeRecord = Employee::where('nama', $employee)->first();
                if (! $employeeRecord) {
                    Log::warning('Row '.($index + 2).": Employee '{$employee}' not found");

                    continue;
                }

                KepalaUnit::updateOrCreate([
                    'id_organization' => $organization->id,
                    'id_employee' => $employeeRecord->id,
                ]);

            } catch (\Exception $e) {

                Log::warning('Row '.($index + 2).': Unexpected error - '.$e->getMessage());
            }
        }

    }
}
