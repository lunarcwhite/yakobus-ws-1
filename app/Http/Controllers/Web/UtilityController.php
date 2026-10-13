<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use App\Models\PengajuanAnggaranTransfer;

class UtilityController extends Controller
{
    public function downloadSeederExcel()
    {
        $path = public_path('excel/data_seeder.xlsx');

        if (! file_exists($path)) {
            abort(404, 'File not found.');
        }

        return Response::download($path, 'data_seeder.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadHariLiburExcel()
    {
        $path = public_path('excel/hari_libur.xlsx');

        if (! file_exists($path)) {
            abort(404, 'File not found.');
        }

        return Response::download($path, 'hari_libur.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadStatusWarnaKegiatanExcel()
    {
        $path = public_path('excel/sample_status_warna_kegiatan.xlsx');

        if (! file_exists($path)) {
            abort(404, 'File not found.');
        }

        return Response::download($path, 'sample_status_warna_kegiatan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function goToPenjadwalan()
    {
        $user = auth()->user();

        if (! $user) {
            abort(401, 'Not authenticated');
        }

        // Create token for this redirect
        $token = $user->createToken('penjadwalan-access')->plainTextToken;

        $baseUrl = config('app.penjadwalanroute');

        return redirect()->away($baseUrl . '?token=' . urlencode($token));
    }

    public function downloadBukti(Request $request)
    {
        $encryptedId = $request->query('token');

        try {
            $decryptedId = Crypt::decryptString($encryptedId);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            abort(403, 'Tautan tidak valid.');
        }

        $transfer = PengajuanAnggaranTransfer::findOrFail($decryptedId);

        if (!$transfer->bukti_transfer) {
            abort(404, 'Bukti transfer tidak ditemukan.');
        }

        $path = $transfer->bukti_transfer;

        if (!Storage::disk('public')->exists($path)) {
            abort(404, 'File tidak ditemukan di storage.');
        }

        return Storage::disk('public')->download($path);
    }
}
