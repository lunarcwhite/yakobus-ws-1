<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Utils\Penjadwalan\MingguStatus;

class MingguStatusController extends Controller
{
    public function getMingguStatus()
    {
        $orgId = auth()->user()->id_organization;

        // Anda boleh mengganti range sesuai tahun ajaran
        $startDate = request('start_date', '2026-01-01');
        $endDate = request('end_date', '2026-12-31');

        $service = new MingguStatus();

        $data = $service->generateStatusPerMinggu($orgId, $startDate, $endDate);

        return response()->json($data);
    }
}
