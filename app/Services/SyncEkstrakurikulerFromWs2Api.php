<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\PertemuanHonor;
use App\Models\ProgramKerja;
use App\Utils\Api\Ws2Client;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncEkstrakurikulerFromWs2Api
{
    public function execute($academicYearId = '0de3accd-5fa5-4bbb-b06d-b1ccc4f2d668', $bulan = 3, $tahun = 2026)
    {
        $response = Ws2Client::get('/honor/export', [
            'academic_year_id' => $academicYearId,
            'bulan' => $bulan,
            'tahun' => $tahun,
        ]);

        if (! $response->successful()) {
            throw new \Exception('Failed to fetch data from WS2 API. Status: '.$response->status());
        }

        $data = $response->json('data') ?? [];

        DB::beginTransaction();

        try {
            foreach ($data as $item) {
                $programKerja = ProgramKerja::where('nama_program_kerja', $item['nama_program'])->first();
                $idProgramKerja = $programKerja ? $programKerja->id : null;

                $employee = Employee::where('nama', $item['guru_pendukung'])->first();
                $idEmployee = $employee ? $employee->id : null;

                $transport = $idEmployee ? false : true;

                $honor = HonorEkskur::updateOrCreate(
                    [

                        'bulan' => $item['bulan'],
                        'ekstrakurikuler' => $item['ekstrakurikuler'],
                        'nama_program_api' => $item['nama_program'],
                        'guru_pendukung_api' => $item['guru_pendukung'],
                    ],
                    [

                        'id_program_kerja' => $idProgramKerja,
                        'id_employee' => $idEmployee,
                        'transport' => $transport,
                        'id_organization' => null, // Null as requested
                    ]
                );

                $honor->pertemuanHonor()->delete();

                for ($i = 1; $i <= 7; $i++) {
                    $key = "tanggal_p{$i}";

                    if (! empty($item[$key])) {
                        PertemuanHonor::create([
                            'id_honor' => $honor->id,
                            'tanggal_pertemuan' => Carbon::parse($item[$key])->format('Y-m-d'),
                        ]);
                    }
                }
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Sync Ekstrakurikuler Error: '.$e->getMessage());
            throw $e;
        }
    }
}
