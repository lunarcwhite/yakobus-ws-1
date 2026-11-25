<?php

namespace App\Services\Sso;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SsoPortalClient
{
    protected string $portalUrl;
    protected string $applicationCode;
    protected string $integrationClientId;
    protected string $integrationClientSecret;
    protected string $clientToken;
    protected string $callbackBaseUrl;
    protected string $notificationPushEndpoint;
    protected string $notificationClientId;
    protected string $notificationPushAuthHeader;
    protected int $timeout;
    protected int $retry;

    public function __construct()
    {
        $this->portalUrl = rtrim(config('sso.portal_url', 'https://portal.theprime.id'), '/');
        $this->applicationCode = config('sso.application_code', 'WS1');
        $this->integrationClientId = config('sso.integration_client_id', 'ws1-client');
        $this->integrationClientSecret = config('sso.integration_client_secret', '');
        $this->clientToken = config('sso.client_token', '');
        // Gunakan fallback bila env kosong (bukan bila key tidak ada): config key
        // selalu terdefinisi di config/sso.php, jadi default argumen config()
        // tidak pernah terpakai dan callbackBaseUrl bisa menjadi string kosong —
        // payload link request lalu dikirim dengan callback_url relatif
        // ("/link-callback") dan ditolak validasi portal ("must be a valid URL").
        $this->callbackBaseUrl = rtrim(config('sso.callback_base_url') ?: url('/api/sso/v1'), '/');
        $this->notificationPushEndpoint = '/' . ltrim((string) config('sso.notification_push_endpoint', '/api/integration/v1/notifications'), '/');
        $this->notificationClientId = (string) config('sso.notification_client_id', '');
        $this->notificationPushAuthHeader = (string) config('sso.notification_push_auth_header', 'X-API-Key');
        $this->timeout = config('sso.http_timeout', 10);
        $this->retry = config('sso.http_retry', 3);
    }

    /**
     * Membuat permintaan penautan akun (Link Request) ke Portal SSO.
     */
    public function createLinkRequest(User $user, ?string $returnUrl = null, ?string $nonce = null): array
    {
        $requestId = (string) Str::uuid();
        $idempotencyKey = (string) Str::uuid();
        $nonce = $nonce ?: Str::random(32);
        $returnUrl = $returnUrl ?: url('/admin');
        $callbackUrl = $this->callbackBaseUrl . '/link-callback';

        $unit = $user->defaultOrganization();
        $employee = $user->employee;

        $payload = [
            'application' => [
                'code' => $this->applicationCode,
            ],
            'local_account' => [
                'local_user_id' => (string) $user->id,
                'username' => $user->email,
                'display_name' => $user->name,
                'account_label' => "Akun WS1 {$user->name}",
                'role_codes' => $user->getAvailableRoles(),
                'role_labels' => array_map(fn($r) => User::getRoleLabel($r), $user->getAvailableRoles()),
                'unit_code' => $unit?->nama_organization ?? 'ALL',
                'unit_name' => $unit?->nama_organization ?? 'Semua Unit',
                'employee_id' => $employee?->employee_id ?? null,
            ],
            'callback_url' => $callbackUrl,
            'return_url' => $returnUrl,
            'requested_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes(10)->toIso8601String(),
            'nonce' => $nonce,
        ];

        $bearerToken = $this->getIntegrationToken();

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$bearerToken}",
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Idempotency-Key' => $idempotencyKey,
                'X-Request-ID' => $requestId,
            ])
                ->timeout($this->timeout)
                ->retry($this->retry, 100, null, false)
                ->post("{$this->portalUrl}/api/integration/v1/link-requests", $payload);

            if (!$response->successful()) {
                Log::error("SSO link request failed [HTTP {$response->status()}]", [
                    'request_id' => $requestId,
                    'application' => $this->applicationCode,
                    'user_id' => $user->id,
                    'response' => $response->json(),
                ]);

                return [
                    'success' => false,
                    'message' => $response->json('message') ?? 'Gagal membuat permintaan link ke Portal SSO.',
                    'status' => $response->status(),
                ];
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error("SSO link request exception: {$e->getMessage()}", [
                'request_id' => $requestId,
                'user_id' => $user->id,
            ]);

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan jaringan saat menghubungi Portal SSO.',
            ];
        }
    }

    /**
     * Menukarkan kode launch sekali pakai (Exchange Code) ke Portal SSO.
     */
    public function exchangeCode(string $code): array
    {
        // Portal SSO menuntut X-Client-Token = applications.oidc_client_id (validasi
        // hash_equals ketat). Tanpa token ini permintaan pasti 401 — gagal cepat
        // dengan pesan jelas daripada mengirim token integration yang salah.
        if (empty($this->clientToken)) {
            Log::error('SSO code exchange dibatalkan: SSO_CLIENT_TOKEN belum dikonfigurasi.');

            return [
                'success' => false,
                'message' => 'Konfigurasi SSO_CLIENT_TOKEN belum diisi pada sistem WS1.',
            ];
        }

        try {
            $response = Http::withHeaders([
                'X-Client-Token' => $this->clientToken,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
                ->timeout($this->timeout)
                ->retry($this->retry, 100, null, false)
                ->post("{$this->portalUrl}/api/v1/sso/exchange-code", [
                    'code' => $code,
                ]);

            if (!$response->successful()) {
                Log::warning("SSO code exchange failed [HTTP {$response->status()}]", [
                    'application' => $this->applicationCode,
                    'response' => $response->json(),
                ]);

                return [
                    'success' => false,
                    'message' => $response->json('message') ?? 'Kode SSO tidak valid atau sudah kedaluwarsa.',
                    'status' => $response->status(),
                ];
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error("SSO code exchange exception: {$e->getMessage()}");

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan jaringan saat menukarkan kode SSO.',
            ];
        }
    }

    /**
     * Sinkronisasi data akun ke Portal SSO.
     */
    public function syncAccount(User $user): array
    {
        $unit = $user->defaultOrganization();
        $payload = [
            'id' => (string) $user->id,
            'nama' => $user->name,
            'email' => $user->email,
            'role_codes' => $user->getAvailableRoles(),
            'application_code' => $this->applicationCode,
            'unit_code' => $unit?->nama_organization,
        ];

        $bearerToken = $this->getIntegrationToken();

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$bearerToken}",
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
            ->timeout($this->timeout)
            ->retry($this->retry, 100)
            ->post("{$this->portalUrl}/api/integration/v1/sync-account-linking", $payload);

        return $response->json() ?? [];
    }

    /**
     * Cek kesiapan konfigurasi integrasi Portal SSO.
     *
     * Dipakai UI (halaman Akun SSO) untuk memutuskan apakah tombol
     * "Kaitkan Akun" boleh ditampilkan — bila belum lengkap, tombol
     * disembunyikan agar pengguna tidak menabrak error saat klik.
     */
    public function isConfigured(): bool
    {
        return !empty($this->portalUrl)
            && !empty($this->integrationClientId)
            && !empty($this->integrationClientSecret);
    }

    /**
     * Helper untuk mendapatkan integration token.
     *
     * Format yang diharapkan Portal SSO adalah token mentah "client_id:secret"
     * (diparsing dengan explode(':', $token) lalu diverifikasi via Hash::check).
     * JANGAN di-base64 — token ber-base64 tidak mengandung ':' sehingga
     * selalu gagal autentikasi di sisi Portal.
     */
    protected function getIntegrationToken(): string
    {
        if ($this->integrationClientSecret) {
            return "{$this->integrationClientId}:{$this->integrationClientSecret}";
        }

        return $this->integrationClientId;
    }

    /**
     * Mengirim satu payload notifikasi ke Portal SSO (POST /api/integration/v1/notifications).
     */
    public function pushNotification(array $payload): array
    {
        if ($payload === [] || array_is_list($payload)) {
            throw new \InvalidArgumentException('Payload notifikasi SSO harus berupa 1 objek JSON tunggal (non-batch).');
        }

        $type = strtolower(trim((string) ($payload['notification_type'] ?? '')));
        if (! in_array($type, ['approval', 'task', 'info', 'warning'], true)) {
            throw new \InvalidArgumentException("Nilai notification_type tidak valid: {$type}");
        }

        $recipient = $payload['recipient'] ?? null;
        if (! is_array($recipient) || (
            blank($recipient['sso_subject'] ?? null)
            && blank($recipient['employee_id'] ?? null)
            && blank($recipient['local_user_id'] ?? null)
        )) {
            throw new \InvalidArgumentException('Field recipient wajib diisi minimal salah satu dari sso_subject, employee_id, atau local_user_id.');
        }

        $clientId = $this->notificationClientId ?: $this->clientToken;
        if (empty($clientId)) {
            Log::error('SSO notification push dibatalkan: SSO_CLIENT_TOKEN / SSO_NOTIFICATION_CLIENT_ID belum dikonfigurasi.');

            return [
                'success' => false,
                'status' => 0,
                'message' => 'Konfigurasi SSO_CLIENT_TOKEN / SSO_NOTIFICATION_CLIENT_ID belum diisi pada sistem WS1.',
            ];
        }

        $authHeader = $this->resolveNotificationAuthHeader($clientId);
        $url = "{$this->portalUrl}{$this->notificationPushEndpoint}";

        try {
            $response = Http::withHeaders(array_merge([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ], $authHeader))
                ->timeout($this->timeout)
                ->retry(
                    $this->retry,
                    100,
                    static fn (\Throwable $exception): bool => $exception instanceof \Illuminate\Http\Client\ConnectionException
                        || ($exception instanceof \Illuminate\Http\Client\RequestException
                            && ($exception->response->status() === 429 || $exception->response->status() >= 500)),
                    false
                )
                ->post($url, $payload);

            if (! $response->successful()) {
                Log::warning("SSO notification push failed [HTTP {$response->status()}]", [
                    'external_id' => $payload['external_id'] ?? null,
                    'application' => $this->applicationCode,
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);

                return [
                    'success' => false,
                    'status' => $response->status(),
                    'error_code' => $response->json('error_code') ?? $response->json('code'),
                    'message' => $response->json('message') ?? 'Gagal mengirim notifikasi ke Portal SSO.',
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => true,
                'status' => $response->status(),
                'data' => $response->json() ?? [],
            ];
        } catch (\Throwable $e) {
            Log::error("SSO notification push exception: {$e->getMessage()}", [
                'external_id' => $payload['external_id'] ?? null,
                'application' => $this->applicationCode,
            ]);

            return [
                'success' => false,
                'status' => 0,
                'message' => 'Terjadi kesalahan jaringan saat mengirim notifikasi ke Portal SSO.',
            ];
        }
    }

    /**
     * Membentuk header autentikasi OIDC Client yang didukung Portal SSO
     * (X-API-Key, Authorization: Bearer, atau X-Client-ID).
     *
     * @return array<string, string>
     */
    protected function resolveNotificationAuthHeader(string $clientId): array
    {
        return match (strtolower(trim($this->notificationPushAuthHeader))) {
            'x-api-key', '' => ['X-API-Key' => $clientId],
            'authorization', 'bearer', 'authorization: bearer' => ['Authorization' => "Bearer {$clientId}"],
            'x-client-id' => ['X-Client-ID' => $clientId],
            default => throw new \InvalidArgumentException("Header autentikasi notifikasi SSO tidak didukung: {$this->notificationPushAuthHeader}"),
        };
    }
}
