<?php

namespace App\Http\Controllers\Sso;

use App\Http\Controllers\Controller;
use App\Services\Sso\SsoNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SsoNotificationApiController extends Controller
{
    protected SsoNotificationService $notificationService;

    public function __construct(SsoNotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Endpoint API untuk mengambil notifikasi approval dan tugas terpusat bagi Portal SSO.
     */
    public function index(Request $request): JsonResponse
    {
        // Proteksi API Key jika diset pada konfigurasi (mendukung X-API-Key, Authorization: Bearer, atau X-Client-ID)
        $requiredKey = (string) config('sso.notification_api_key', '');
        if ($requiredKey !== '') {
            $apiKey = $request->header('X-API-Key')
                ?: $request->bearerToken()
                ?: $request->header('X-Client-ID');

            if (! is_string($apiKey) || $apiKey === '' || ! hash_equals($requiredKey, $apiKey)) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'UNAUTHORIZED_CLIENT',
                    'message' => 'Unauthorized access: Invalid or missing API key.',
                ], 401);
            }
        }

        $rawUserId = $request->query('user_id');
        $userId = null;

        if ($rawUserId !== null && $rawUserId !== '') {
            if (! ctype_digit((string) $rawUserId) || (int) $rawUserId <= 0) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'VALIDATION_ERROR',
                    'message' => 'Parameter user_id harus berupa bilangan bulat positif.',
                ], 422);
            }

            $userId = (int) $rawUserId;
        }

        $notifications = $this->notificationService->getActiveNotifications($userId);

        return response()->json($notifications, 200, [
            'Content-Type' => 'application/json',
        ]);
    }
}
