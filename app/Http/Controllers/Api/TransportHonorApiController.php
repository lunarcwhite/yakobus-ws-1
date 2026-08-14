<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FeeTransport;
use App\Utils\Cache\CacheStd;
use Illuminate\Http\Request;

class TransportHonorApiController extends Controller
{
    public function getTransportFee(Request $request)
    {
        $apiKey = $request->header('X-API-Key');
        if (! hash_equals((string) config('app.ws2_api_key'), (string) $apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if ($request->boolean('refresh')) {
            CacheStd::incrementTransportFeeCacheVersion();
        }

        $cacheKey = CacheStd::key('transport_fee', CacheStd::getTransportFeeCacheVersion());

        $fee = CacheStd::remember($cacheKey, function () {
            return (float) (FeeTransport::first()?->jumlah ?? 60000);
        }, CacheStd::DEFAULT_TTL_MINUTES);

        return response()->json([
            'success' => true,
            'data' => [
                'fee' => $fee
            ]
        ]);
    }
}
