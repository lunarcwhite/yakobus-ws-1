<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterFeeBimbinganKhusus;
use Illuminate\Http\Request;

class BimbinganKhususRatesApiController extends Controller
{
    public function index(Request $request)
    {
        $apiKey = config('app.ws2_api_key');
        if (! is_string($apiKey) || $apiKey === '' || ! hash_equals($apiKey, (string) $request->header('X-API-Key'))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'id' => ['sometimes', 'integer', 'min:1'],
            'id_organization' => ['sometimes', 'integer', 'min:1'],
            'binsus_id' => ['sometimes', 'string'],
            'unit_id' => ['sometimes', 'string'],
        ]);

        $query = MasterFeeBimbinganKhusus::query()->with('organization');
        if (isset($validated['id'])) {
            $query->where('id', $validated['id']);
        }
        if (isset($validated['id_organization'])) {
            $query->where('id_organization', $validated['id_organization']);
        }
        if (isset($validated['binsus_id'])) {
            $query->where('binsus_id', $validated['binsus_id']);
        }
        if (isset($validated['unit_id'])) {
            $query->where('unit_id', $validated['unit_id']);
        }

        $data = $query->orderBy('nama_kegiatan')->orderBy('id')->get()->map(fn (MasterFeeBimbinganKhusus $rate) => [
            'id' => $rate->id,
            'binsus_id' => $rate->binsus_id,
            'unit_id' => $rate->unit_id,
            'id_organization' => $rate->id_organization,
            'unit' => $rate->organization?->nama_organization,
            'nama_kegiatan' => $rate->nama_kegiatan,
            'fee' => (float) $rate->fee_pertemuan,
            'fee_alternate' => (float) $rate->fee_alternate,
            'is_active' => (bool) $rate->is_active,
        ])->all();

        return response()->json(['success' => true, 'data' => $data]);
    }
}
