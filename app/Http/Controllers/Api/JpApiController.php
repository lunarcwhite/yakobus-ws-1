<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Utils\Penjadwalan\AcademicCalendar;
use App\Utils\Penjadwalan\JpCalculator;
use App\Utils\Penjadwalan\MingguStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class JpApiController extends Controller
{

    public function getMingguStatus($idKelas)
    {
        $calendar = app(AcademicCalendar::class);
        [$academicStart, $academicEnd] = $calendar->getYearRange((int) $idKelas);

        if (! $academicStart || ! $academicEnd) {
            return response()->json([
                'message' => 'Kalender akademik untuk kelas ini belum tersedia.',
            ], 422);
        }

        // Default mengikuti academic calendar
        $requestedStart = request('start_date', $academicStart);
        $requestedEnd = request('end_date', $academicEnd);

        $academicStartDate = Carbon::parse($academicStart)->startOfDay();
        $academicEndDate = Carbon::parse($academicEnd)->endOfDay();

        $startDate = Carbon::parse($requestedStart)->startOfDay();
        $endDate = Carbon::parse($requestedEnd)->endOfDay();

        // Clamp agar tetap berada dalam rentang academic calendar
        if ($startDate->lt($academicStartDate)) {
            $startDate = $academicStartDate->copy();
        }

        if ($endDate->gt($academicEndDate)) {
            $endDate = $academicEndDate->copy();
        }

        // Jika request terbalik / di luar range setelah clamp
        if ($startDate->gt($endDate)) {
            return response()->json([
                'message' => 'Rentang tanggal tidak valid untuk kalender akademik kelas ini.',
                'academic_start_date' => $academicStartDate->toDateString(),
                'academic_end_date' => $academicEndDate->toDateString(),
            ], 422);
        }

        $service = new MingguStatus();

        $data = $service->generateStatusPerMinggu(
            (int) $idKelas,
            $startDate->toDateString(),
            $endDate->toDateString()
        );

        return response()->json([
            'academic_start_date' => $academicStartDate->toDateString(),
            'academic_end_date' => $academicEndDate->toDateString(),
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'data' => $data,
        ]);
    }

    public function getSupplyJp($idKelas)
    {
        try {
            $jp = app(JpCalculator::class)->hitungJpSupplyPerKelas($idKelas);

            if (! $jp) {
                return response()->json(['success' => false, 'message' => 'Kelas tidak ditemukan'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'supplyJp' => $jp
                ],
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getJpPembelajaran($idKelas)
    {
        try {
            $jp = app(JpCalculator::class)->hitungJpPembelajaranPerKelas($idKelas);


            if (! $jp) {
                return response()->json(['success' => false, 'message' => 'Kelas tidak ditemukan'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $jp,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getJpDemand($idKelas)
    {
        try {
            $jp = app(JpCalculator::class)->hitungJpDemandPerKelas($idKelas);


            if (! $jp) {
                return response()->json(['success' => false, 'message' => 'Kelas tidak ditemukan'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'demandJp' => $jp
                ],
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    private function handleError(\Exception $e)
    {
        // Log the error for debugging purposes
        Log::error('API Error: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Internal Server Error',
            'error' => env('APP_DEBUG') ? $e->getMessage() : null,
        ], 500);
    }
}
