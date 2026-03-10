<?php

namespace App\Http\Controllers;

use App\Models\PenjadwalanEfektif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PenjadwalanEfektifApiController extends Controller
{
    public function getPenjadwalanEfektif(Request $request)
    {
        // Eager load relationships to prevent N+1 query problems
        $query = PenjadwalanEfektif::with(['organization', 'kategoriPenjadwalan', 'kelas']);

        // --- FILTERS ---
        if ($request->filled('nama')) {
            $query->where('nama', 'like', '%'.$request->nama.'%');
        }

        if ($request->filled('id_unit')) {
            $query->where('id_unit', $request->id_unit);
        }

        if ($request->filled('id_kelas')) {
            $query->where('id_kelas', $request->id_kelas);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_mulai', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal_selesai', '<=', $request->tanggal_selesai);
        }

        // Execute the query to get all matching records
        $penjadwalan = $query->get();

        Log::debug($penjadwalan);

        // Standardized frontend-friendly response
        return response()->json([
            'success' => true,
            'message' => 'Data penjadwalan berhasil diambil.',
            'data' => $penjadwalan,
        ], 200);
    }
}
