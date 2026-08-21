<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWs4ApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clientId = $request->header('X-YKBS-CLIENT-ID');
        $clientSecret = $request->header('X-YKBS-CLIENT-SECRET');

        $expectedClientId = config('app.ws4_client_id');
        $expectedClientSecret = config('app.ws4_client_secret');

        if (
            empty($expectedClientId) ||
            empty($expectedClientSecret) ||
            $clientId !== $expectedClientId ||
            $clientSecret !== $expectedClientSecret
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        return $next($request);
    }
}
