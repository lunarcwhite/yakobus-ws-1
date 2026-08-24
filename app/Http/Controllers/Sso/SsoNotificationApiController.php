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
        // Proteksi API Key jika diset pada konfigurasi
        $requiredKey = config('sso.notification_api_key');
        if (!empty($requiredKey)) {
            $apiKey = $request->header('X-API-Key') ?: $request->bearerToken();
            if ($apiKey !== $requiredKey) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access: Invalid or missing API key.',
                ], 401);
            }
        }

        $userId = $request->query('user_id') ? (int) $request->query('user_id') : null;
        $notifications = $this->notificationService->getActiveNotifications($userId);

        return response()->json($notifications, 200, [
            'Content-Type' => 'application/json',
        ]);
    }
}
